<?php

namespace App\Http\Controllers;

use App\Actions\ApplicantAcceptedMail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class InternalApplicantProvisioningController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'operation_id' => ['required', 'string', 'max:64'],
            'allow_existing_account' => ['nullable', 'boolean'],
            'db_code' => ['required', 'string', 'max:50'],
            'nip' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'language' => ['nullable', 'string', 'max:16'],
            'outsource' => ['nullable', 'integer', 'between:0,1'],
        ]);
        $dbCode = Str::lower(trim($data['db_code']));
        $email = Str::lower(trim($data['email']));
        $temporaryPassword = Str::password(16, symbols: true);

        try {
            $result = DB::transaction(function () use ($data, $dbCode, $email, $temporaryPassword): array {
                $existing = User::withTrashed()
                    ->where('provisioning_operation_id', $data['operation_id'])
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    if ($existing->trashed()) {
                        throw ValidationException::withMessages([
                            'operation_id' => 'Akun untuk operasi ini sudah dihapus.',
                        ]);
                    }

                    $existing->update(['role' => 1]);
                    $existing->tokens()->delete();

                    return [
                        'user_id' => $existing->id,
                        'email' => $existing->email,
                        'nip' => $existing->nip,
                        'idempotent' => true,
                        'account_created' => $existing->provisioning_operation_id === $data['operation_id'],
                    ];
                }

                $existingNip = User::query()
                    ->where('db_code', $dbCode)
                    ->where('nip', $data['nip'])
                    ->lockForUpdate()
                    ->first();

                if ($existingNip !== null) {
                    if (
                        ($data['allow_existing_account'] ?? false)
                        && Str::lower((string) $existingNip->email) === $email
                        && $existingNip->is_active
                    ) {
                        $existingNip->update(['role' => 1]);
                        $existingNip->tokens()->delete();

                        return [
                            'user_id' => $existingNip->id,
                            'email' => $existingNip->email,
                            'nip' => $existingNip->nip,
                            'idempotent' => true,
                            'account_created' => false,
                        ];
                    }

                    throw ValidationException::withMessages([
                        'nip' => 'NIP applicant sudah digunakan pada db_code ini.',
                    ]);
                }

                $nipConflict = User::onlyTrashed()
                    ->where('db_code', $dbCode)
                    ->where('nip', $data['nip'])
                    ->lockForUpdate()
                    ->exists();

                if ($nipConflict) {
                    throw ValidationException::withMessages([
                        'nip' => 'NIP applicant masih dipakai akun yang menunggu penghapusan.',
                    ]);
                }

                $emailConflict = User::withTrashed()
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->lockForUpdate()
                    ->exists();

                if ($emailConflict) {
                    throw ValidationException::withMessages([
                        'email' => 'Email applicant sudah digunakan oleh akun presensi lain.',
                    ]);
                }

                $user = User::query()->create([
                    'name' => $data['name'],
                    'email' => $email,
                    'email_verified_at' => now(),
                    'password' => $temporaryPassword,
                    'company_name' => $data['company_name'] ?? null,
                    'db_code' => $dbCode,
                    'nip' => $data['nip'],
                    'role' => 1,
                    'language' => $data['language'] ?? 'Id',
                    'outsource' => $data['outsource'] ?? 0,
                    'must_change_password' => true,
                    'is_active' => false,
                    'provisioning_operation_id' => $data['operation_id'],
                ]);

                Mail::to($user->email)->send(new ApplicantAcceptedMail(
                    $user,
                    $temporaryPassword,
                    $dbCode,
                ));

                $user->update(['is_active' => true]);

                return [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'nip' => $user->nip,
                    'idempotent' => false,
                    'account_created' => true,
                ];
            });
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Pembuatan akun Presensi gagal. Seluruh perubahan database dibatalkan.',
                'rolled_back' => true,
            ], 422);
        }

        return response()->json([
            ...$result,
            'email_sent' => true,
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'operation_id' => ['required', 'string', 'max:64'],
            'db_code' => ['required', 'string', 'max:50'],
            'nip' => ['required', 'integer', 'min:1'],
            'user_id' => ['required', 'integer', 'min:1'],
        ]);
        $dbCode = Str::lower(trim($data['db_code']));

        $removed = DB::transaction(function () use ($data, $dbCode): bool {
            $user = User::withTrashed()
                ->whereKey($data['user_id'])
                ->where('db_code', $dbCode)
                ->where('nip', $data['nip'])
                ->lockForUpdate()
                ->first();

            if ($user === null) {
                return false;
            }

            if ($user->provisioning_operation_id !== $data['operation_id']) {
                throw ValidationException::withMessages([
                    'operation_id' => 'Akun tidak berasal dari operasi acceptance yang diminta.',
                ]);
            }

            $this->deleteAuthenticationData($user);
            $user->forceDelete();

            return true;
        });

        return response()->json([
            'message' => $removed
                ? 'Akun applicant dihapus permanen.'
                : 'Akun applicant sudah tidak tersedia.',
            'user_found' => $removed,
        ]);
    }

    private function deleteAuthenticationData(User $user): void
    {
        $user->tokens()->delete();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        if (Schema::hasTable('passkeys')) {
            DB::table('passkeys')->where('user_id', $user->id)->delete();
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InternalEmploymentLifecycleController extends Controller
{
    public function deactivate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'operation_id' => ['required', 'string', 'max:64'],
            'db_code' => ['required', 'string', 'max:50'],
            'nip' => ['required', 'integer', 'min:1'],
            'email' => ['required', 'email', 'max:255'],
            'old_email' => ['nullable', 'email', 'max:255'],
            'status' => ['required', Rule::in(['resigned', 'blacklist'])],
            'date' => ['nullable', 'date'],
        ]);
        $dbCode = Str::lower(trim($data['db_code']));
        $email = Str::lower(trim($data['email']));
        $oldEmail = filled($data['old_email'] ?? null)
            ? Str::lower(trim($data['old_email']))
            : null;

        $result = DB::transaction(function () use ($data, $dbCode, $email, $oldEmail): array {
            $user = $this->findLifecycleUser(
                dbCode: $dbCode,
                nip: (int) $data['nip'],
                emails: array_values(array_filter([$email, $oldEmail])),
            );

            if ($user === null) {
                return ['user_found' => false];
            }

            if (Str::lower((string) $user->email) !== $email) {
                $this->assertEmailAvailable($email, $user->id);
            }

            $this->deleteAuthenticationData($user, $oldEmail);
            $payload = [
                'user_found' => true,
                'user_id' => $user->id,
                'email' => $email,
                'original_email' => $user->email,
                'name' => $user->name,
                'role' => $user->role,
                'language' => $user->language,
                'outsource' => $user->outsource,
                'company_name' => $user->company_name,
                'deleted' => true,
            ];
            $user->forceDelete();

            return $payload;
        });

        return response()->json([
            'message' => $result['user_found']
                ? 'Akun presensi dihapus permanen.'
                : 'Karyawan tidak memiliki akun presensi.',
            ...$result,
        ]);
    }

    public function updateEmail(Request $request): JsonResponse
    {
        $data = $request->validate([
            'operation_id' => ['required', 'string', 'max:64'],
            'db_code' => ['required', 'string', 'max:50'],
            'nip' => ['required', 'integer', 'min:1'],
            'old_email' => ['nullable', 'email', 'max:255'],
            'new_email' => ['required', 'email', 'max:255'],
        ]);
        $dbCode = Str::lower(trim($data['db_code']));
        $oldEmail = filled($data['old_email'] ?? null)
            ? Str::lower(trim($data['old_email']))
            : null;
        $newEmail = Str::lower(trim($data['new_email']));

        $result = DB::transaction(function () use ($data, $dbCode, $oldEmail, $newEmail): array {
            $candidates = User::query()
                ->where('db_code', $dbCode)
                ->where('nip', $data['nip'])
                ->lockForUpdate()
                ->get();

            $user = $oldEmail !== null
                ? $candidates->first(
                    fn (User $candidate): bool => Str::lower((string) $candidate->email) === $oldEmail,
                )
                : ($candidates->count() === 1 ? $candidates->first() : null);

            if ($user === null) {
                if ($candidates->count() === 1) {
                    $user = $candidates->first();
                } elseif ($candidates->count() > 1) {
                    throw ValidationException::withMessages([
                        'nip' => 'Terdapat lebih dari satu akun dengan NIP tersebut. Email lama wajib cocok.',
                    ]);
                }
            }

            if ($user === null) {
                return ['user_found' => false];
            }

            if (Str::lower((string) $user->email) === $newEmail) {
                return [
                    'user_found' => true,
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'unchanged' => true,
                ];
            }

            $this->assertEmailAvailable($newEmail, $user->id);
            $this->deleteAuthenticationData($user, $oldEmail);
            $user->forceFill([
                'email' => $newEmail,
                'email_verified_at' => null,
            ])->save();

            return [
                'user_found' => true,
                'user_id' => $user->id,
                'email' => $user->email,
                'unchanged' => false,
            ];
        });

        return response()->json([
            'message' => $result['user_found']
                ? 'Email akun presensi berhasil disinkronkan.'
                : 'Karyawan tidak memiliki akun presensi.',
            ...$result,
        ]);
    }

    /**
     * @param  list<string|null>  $emails
     */
    private function findLifecycleUser(string $dbCode, int $nip, array $emails): ?User
    {
        $query = User::withTrashed()
            ->where('db_code', $dbCode)
            ->where('nip', $nip)
            ->where(function ($query): void {
                $query->whereNull('role')->orWhere('role', '<', 8);
            });
        $candidates = (clone $query)->lockForUpdate()->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        $matches = $candidates->filter(
            fn (User $user): bool => in_array(Str::lower((string) $user->email), $emails, true),
        );

        if ($matches->count() > 1 || ($matches->isEmpty() && $candidates->count() > 1)) {
            throw ValidationException::withMessages([
                'nip' => 'Terdapat lebih dari satu akun dengan NIP tersebut. Perbaiki duplikat terlebih dahulu.',
            ]);
        }

        return $matches->first() ?? $candidates->first();
    }

    private function assertEmailAvailable(string $email, int $exceptUserId): void
    {
        $conflict = User::withTrashed()
            ->where('id', '!=', $exceptUserId)
            ->whereRaw('LOWER(email) = ?', [$email])
            ->lockForUpdate()
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                'email' => 'Email sudah digunakan oleh akun presensi lain.',
            ]);
        }
    }

    private function deleteAuthenticationData(User $user, ?string $oldEmail): void
    {
        $user->tokens()->delete();
        DB::table('sessions')->where('user_id', $user->id)->delete();

        foreach (array_filter([$oldEmail, $user->email]) as $email) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
        }

        if (Schema::hasTable('passkeys')) {
            DB::table('passkeys')->where('user_id', $user->id)->delete();
        }
    }
}

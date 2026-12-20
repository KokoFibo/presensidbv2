<?php

namespace App\Http\Controllers;

use App\Actions\ReinstateUserMail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class InternalReinstatementController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'operation_id' => ['required', 'string', 'max:64'],
            'db_code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'old_email' => ['nullable', 'email', 'max:255'],
            'new_email' => ['required', 'email', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'nip' => ['required', 'integer', 'min:1'],
            'role' => ['nullable', 'integer', Rule::in(User::ROLES)],
            'language' => ['nullable', 'string', 'max:16'],
            'outsource' => ['nullable', 'integer', 'between:0,1'],
        ]);

        $temporaryPassword = Str::password(16, symbols: true);
        $dbCode = Str::lower(trim($data['db_code']));
        $newEmail = Str::lower(trim($data['new_email']));
        $oldEmail = filled($data['old_email'] ?? null)
            ? Str::lower(trim($data['old_email']))
            : null;

        try {
            $result = DB::transaction(function () use ($data, $dbCode, $newEmail, $oldEmail, $temporaryPassword): array {
                $newEmailOwner = User::withTrashed()
                    ->whereRaw('LOWER(email) = ?', [$newEmail])
                    ->lockForUpdate()
                    ->first();

                $existingUser = $oldEmail !== null
                    ? User::withTrashed()
                        ->where('db_code', $dbCode)
                        ->whereRaw('LOWER(email) = ?', [$oldEmail])
                        ->lockForUpdate()
                        ->first()
                    : null;

                $nipOwner = User::withTrashed()
                    ->where('db_code', $dbCode)
                    ->where('nip', $data['nip'])
                    ->lockForUpdate()
                    ->first();

                if ($newEmailOwner?->db_code === $dbCode) {
                    $existingUser ??= $newEmailOwner;
                }

                if ($newEmailOwner !== null && ! $existingUser?->is($newEmailOwner)) {
                    throw ValidationException::withMessages([
                        'new_email' => 'Email baru sudah digunakan oleh user lain.',
                    ]);
                }

                $resolvedNip = $nipOwner === null || $existingUser?->is($nipOwner)
                    ? (int) $data['nip']
                    : ((int) User::query()->where('db_code', $dbCode)->max('nip')) + 1;

                $attributes = [
                    'name' => $data['name'],
                    'email' => $newEmail,
                    'password' => $temporaryPassword,
                    'email_verified_at' => now(),
                    'company_name' => $data['company_name'] ?? null,
                    'db_code' => $dbCode,
                    'nip' => $resolvedNip,
                    'role' => $data['role'] ?? ($existingUser?->role ?? 1),
                    'language' => $data['language'] ?? ($existingUser?->language ?? 'Id'),
                    'outsource' => $data['outsource'] ?? ($existingUser?->outsource ?? 0),
                    'must_change_password' => true,
                    'is_active' => false,
                    'deletion_operation_id' => null,
                    'purge_after_at' => null,
                ];

                $mode = 'created';

                if ($existingUser === null) {
                    $user = User::query()->create($attributes);
                } elseif (Str::lower((string) $existingUser->email) === $newEmail) {
                    $existingUser->tokens()->delete();
                    $existingUser->restore();
                    $existingUser->update($attributes);
                    $user = $existingUser->refresh();
                    $mode = 'updated';
                } else {
                    $existingUser->tokens()->delete();
                    $existingUser->forceDelete();
                    $user = User::query()->create($attributes);
                    $mode = 'replaced';
                }

                Mail::to($user->email)->send(new ReinstateUserMail(
                    $user,
                    $temporaryPassword,
                    $dbCode,
                ));

                $user->update(['is_active' => true]);

                return [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'resolved_nip' => $resolvedNip,
                    'mode' => $mode,
                ];
            });
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Reinstate user gagal. Seluruh perubahan database telah dibatalkan.',
                'rolled_back' => true,
            ], 422);
        }

        return response()->json([
            ...$result,
            'operation_id' => $data['operation_id'],
            'email_sent' => true,
        ]);
    }
}

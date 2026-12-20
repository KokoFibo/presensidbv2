<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class InternalBlacklistRecoveryController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'operation_id' => ['required', 'string', 'max:64'],
            'db_code' => ['required', 'string', 'max:50'],
            'nip' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', 'integer', Rule::in(User::ROLES)],
            'language' => ['nullable', 'string', 'max:16'],
            'outsource' => ['nullable', 'integer', 'between:0,1'],
        ]);
        $operationId = trim($data['operation_id']);
        $dbCode = Str::lower(trim($data['db_code']));
        $email = Str::lower(trim($data['email']));

        try {
            $result = DB::transaction(function () use ($data, $operationId, $dbCode, $email): array {
                $existing = User::withTrashed()
                    ->where('provisioning_operation_id', $operationId)
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    if (
                        $existing->trashed()
                        || ! $existing->is_active
                        || $existing->db_code !== $dbCode
                        || Str::lower((string) $existing->email) !== $email
                    ) {
                        throw ValidationException::withMessages([
                            'operation_id' => 'Operation ID sudah digunakan oleh akun lain.',
                        ]);
                    }

                    return [
                        'user_id' => $existing->id,
                        'email' => $existing->email,
                        'resolved_nip' => $existing->nip,
                        'idempotent' => true,
                    ];
                }

                $emailOwner = User::withTrashed()
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->lockForUpdate()
                    ->first();

                if ($emailOwner !== null) {
                    throw ValidationException::withMessages([
                        'email' => 'Email sudah digunakan oleh akun presensi lain.',
                    ]);
                }

                $nipOwner = User::withTrashed()
                    ->where('db_code', $dbCode)
                    ->where('nip', $data['nip'])
                    ->lockForUpdate()
                    ->first();
                $resolvedNip = $nipOwner === null
                    ? (int) $data['nip']
                    : ((int) User::withTrashed()->where('db_code', $dbCode)->max('nip')) + 1;
                $user = User::query()->create([
                    'name' => $data['name'],
                    'email' => $email,
                    'email_verified_at' => now(),
                    'password' => Str::password(32, symbols: true),
                    'company_name' => $data['company_name'] ?? null,
                    'db_code' => $dbCode,
                    'nip' => $resolvedNip,
                    'role' => $data['role'] ?? 1,
                    'language' => $data['language'] ?? 'Id',
                    'outsource' => $data['outsource'] ?? 0,
                    'must_change_password' => true,
                    'is_active' => true,
                    'provisioning_operation_id' => $operationId,
                ]);

                return [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'resolved_nip' => $resolvedNip,
                    'idempotent' => false,
                ];
            });
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Pembuatan ulang akun Presensi gagal. Seluruh perubahan database telah dibatalkan.',
                'rolled_back' => true,
            ], 422);
        }

        return response()->json([
            ...$result,
            'operation_id' => $operationId,
            'email_sent' => false,
            'password_reset_required' => true,
        ]);
    }
}

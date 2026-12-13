<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InternalWorkflowRoleController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'db_code' => ['required', 'string', 'max:50'],
            'nip' => ['required', 'integer', 'min:1'],
            'role' => ['required', 'integer', Rule::in([1, 3, 4])],
        ]);
        $user = User::query()
            ->where('db_code', Str::lower(trim($data['db_code'])))
            ->where('nip', $data['nip'])
            ->where('role', '<', 8)
            ->first();

        abort_if($user === null, 404, 'Akun Presensi karyawan tidak ditemukan.');

        $user->update(['role' => $data['role']]);
        $user->tokens()->delete();

        return response()->json([
            'message' => 'Role workflow Presensi diperbarui.',
            'user_id' => $user->id,
            'role' => $user->role,
        ]);
    }

    public function bulk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'db_code' => ['required', 'string', 'max:50'],
            'roles' => ['required', 'array', 'min:1', 'max:1000'],
            'roles.*.nip' => ['required', 'integer', 'min:1', 'distinct'],
            'roles.*.role' => ['required', 'integer', Rule::in([1, 3, 4])],
        ]);
        $dbCode = Str::lower(trim($data['db_code']));
        $roleByNip = collect($data['roles'])
            ->mapWithKeys(fn (array $item): array => [(int) $item['nip'] => (int) $item['role']]);

        $result = DB::transaction(function () use ($dbCode, $roleByNip): array {
            $users = User::query()
                ->where('db_code', $dbCode)
                ->whereIn('nip', $roleByNip->keys())
                ->where('role', '<', 8)
                ->lockForUpdate()
                ->get();
            $foundNips = $users->pluck('nip')->map(fn ($nip): int => (int) $nip);
            $missingNips = $roleByNip->keys()->diff($foundNips)->values();

            if ($missingNips->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'roles' => 'Akun Presensi tidak ditemukan untuk NIP: '.$missingNips->implode(', ').'.',
                ]);
            }

            foreach ($users as $user) {
                $user->update(['role' => $roleByNip->get((int) $user->nip)]);
                $user->tokens()->delete();
            }

            return [
                'updated' => $users->count(),
                'missing' => [],
            ];
        });

        return response()->json([
            'message' => 'Role workflow Presensi berhasil diperbarui secara massal.',
            ...$result,
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'db_code' => ['required', 'string', 'max:50'],
            'nip' => ['required', 'integer', 'min:1'],
            'email' => ['required', 'email'],
        ]);

        $deleted = DB::transaction(function () use ($data): bool {
            $user = User::query()
                ->where('db_code', mb_strtolower(trim($data['db_code'])))
                ->where('nip', $data['nip'])
                ->where('email', $data['email'])
                ->lockForUpdate()
                ->first();

            return $user?->forceDelete() ?? false;
        });

        abort_unless($deleted, 404, 'User tidak ditemukan.');

        return response()->json([
            'success' => true,
            'message' => 'User berhasil dihapus.',
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'db_code' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email'],
            'nip' => ['required', 'integer', 'min:1'],
            'password' => ['required', 'string', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        $user = User::query()
            ->where('db_code', mb_strtolower(trim($data['db_code'])))
            ->where('email', $data['email'])
            ->where('nip', $data['nip'])
            ->first();

        abort_if($user === null, 404, 'Email atau NIP tidak cocok.');

        $user->update(['password' => $data['password']]);
        $user->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil direset.',
        ]);
    }

    public function updateUserData(Request $request): JsonResponse
    {
        $data = $request->validate([
            'db_code' => ['required', 'string', 'max:50'],
            'nip' => ['required', 'integer', 'min:1'],
            'company_name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'outsource' => ['required', 'integer', 'between:0,1'],
        ]);

        $user = User::query()
            ->where('db_code', mb_strtolower(trim($data['db_code'])))
            ->where('nip', $data['nip'])
            ->first();

        abort_if($user === null, 404, 'Karyawan tidak ditemukan.');

        $user->update([
            'company_name' => $data['company_name'],
            'name' => $data['name'],
            'outsource' => $data['outsource'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User data berhasil diupdate.',
            'data' => $user->fresh(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique(User::class, 'email'),
            ],
            'password' => ['required', 'string', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
            'db_code' => ['required', 'string', 'max:50'],
            'nip' => [
                'required',
                'integer',
                'min:1',
                Rule::unique(User::class)->where('db_code', mb_strtolower((string) $request->input('db_code'))),
            ],
            'role' => ['required', 'integer', Rule::in(User::ROLES)],
            'language' => ['required', 'string', 'max:16'],
            'outsource' => ['required', 'integer', 'between:0,1'],
            'company_name' => ['nullable', 'string', 'max:255'],
        ]);

        $data['db_code'] = mb_strtolower(trim($data['db_code']));
        $data['email'] = filled($data['email'] ?? null)
            ? mb_strtolower(trim($data['email']))
            : null;
        $user = User::query()->create($data);

        return response()->json([
            'message' => 'User berhasil dibuat.',
            'data' => $user,
        ], 201);
    }

    public function updateEmail(Request $request): JsonResponse
    {
        $data = $request->validate([
            'db_code' => ['required', 'string', 'max:50'],
            'old_email' => [
                'required',
                'email',
                Rule::exists(User::class, 'email')->where('db_code', mb_strtolower((string) $request->input('db_code'))),
            ],
            'new_email' => [
                'required',
                'email',
                'max:255',
                Rule::unique(User::class, 'email'),
            ],
        ]);

        $user = User::query()
            ->where('db_code', mb_strtolower(trim($data['db_code'])))
            ->where('email', $data['old_email'])
            ->firstOrFail();
        $user->update(['email' => mb_strtolower(trim($data['new_email']))]);

        return response()->json([
            'message' => 'Email berhasil diupdate.',
            'data' => $user->fresh(),
        ]);
    }
}

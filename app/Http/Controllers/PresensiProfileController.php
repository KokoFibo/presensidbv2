<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class PresensiProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json($this->payload($request->user()));
    }

    public function update(Request $request): JsonResponse
    {
        abort_if(
            $request->attributes->get('developer_employee_context') !== null,
            403,
            'Profil karyawan hanya dapat dilihat dalam mode developer.',
        );
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class, 'email')->ignore($user->id),
            ],
        ]);
        $emailChanged = $user->email !== $data['email'];

        $user->update([
            ...$data,
            ...($emailChanged ? ['email_verified_at' => null] : []),
        ]);

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            ...$this->payload($user->refresh()),
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                    if (! Hash::check((string) $value, $request->user()->password)) {
                        $fail('Password saat ini tidak cocok.');
                    }
                },
            ],
            'password' => [
                'required',
                'confirmed',
                Password::min(12)->letters()->mixedCase()->numbers()->symbols(),
            ],
        ]);
        $user = $request->user();
        $currentTokenId = $user->currentAccessToken()?->getKey();

        $user->update([
            'password' => $data['password'],
            'must_change_password' => false,
        ]);

        if ($currentTokenId !== null) {
            $user->tokens()->where('id', '!=', $currentTokenId)->delete();
        }

        return response()->json([
            'message' => 'Password berhasil diperbarui.',
        ]);
    }

    /**
     * @return array{user: array<string, mixed>, employee: array<string, mixed>|null}
     */
    private function payload(User $user): array
    {
        return [
            'user' => [
                ...$user->toArray(),
                'initials' => $user->initials(),
                'role_label' => match (true) {
                    (int) $user->role === User::ROLE_DEVELOPER => 'Developer',
                    (int) $user->role === User::ROLE_MANAGER => 'Manager',
                    (int) $user->role === User::ROLE_SUPERVISOR => 'Supervisor',
                    default => 'Karyawan',
                },
            ],
            'employee' => $user->isDeveloper() || blank($user->nip)
                ? null
                : [
                    'nip' => $user->nip,
                    'company_name' => $user->company_name,
                    'db_code' => $user->db_code,
                ],
        ];
    }
}

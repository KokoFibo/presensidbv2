<?php

namespace App\Http\Controllers;

use App\Actions\AttendanceTokenIssuer;
use App\Actions\PresensiUserPresenter;
use App\Models\DeveloperEmployeeContext;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(
        Request $request,
        AttendanceTokenIssuer $attendanceTokens,
        PresensiUserPresenter $presenter,
    ): JsonResponse {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [Str::lower(trim($data['email']))])
            ->first();

        if (
            $user === null
            || ! $user->is_active
            || ! Hash::check($data['password'], $user->password)
        ) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak valid.',
            ]);
        }

        $abilities = $user->must_change_password ? ['password:change'] : ['api'];
        $token = $user->createToken(
            Str::limit((string) $request->userAgent(), 80, '') ?: 'api-client',
            $abilities,
        )->plainTextToken;

        $requiresEmployeeContext = $user->isDeveloper();

        return response()->json([
            'token' => $token,
            'expires_at' => now()->addMinutes((int) config('sanctum.expiration'))->toIso8601String(),
            'user' => $presenter->user($user),
            'must_change_password' => $user->must_change_password,
            'requires_employee_context' => $requiresEmployeeContext,
            'developer_context' => null,
            'attendance' => $user->must_change_password || $requiresEmployeeContext
                ? null
                : $attendanceTokens->issue($user),
        ]);
    }

    public function me(Request $request, PresensiUserPresenter $presenter): JsonResponse
    {
        $developer = $request->attributes->get('developer_user');
        $context = $request->attributes->get('developer_employee_context');

        return response()->json([
            'user' => $presenter->user(
                $request->user(),
                $context instanceof DeveloperEmployeeContext,
            ),
            'developer_context' => $context instanceof DeveloperEmployeeContext
                ? [
                    'developer' => [
                        'id' => $developer->id,
                        'name' => $developer->name,
                        'email' => $developer->email,
                    ],
                    'employee' => [
                        'id' => $context->employee->id,
                        'name' => $context->employee->name,
                        'company_name' => $context->employee->company_name,
                        'db_code' => $context->employee->db_code,
                        'nip' => $context->employee->nip,
                    ],
                ]
                : null,
            'requires_employee_context' => $developer?->isDeveloper() === true
                && ! $context instanceof DeveloperEmployeeContext,
        ]);
    }

    public function refreshAttendance(Request $request, AttendanceTokenIssuer $attendanceTokens): JsonResponse
    {
        $developerContext = $request->attributes->get('developer_employee_context');
        abort_if(
            $request->user()->must_change_password && $developerContext === null,
            423,
            'Ganti password sementara terlebih dahulu.',
        );

        return response()->json([
            'attendance' => $attendanceTokens->issue($request->user()),
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) use ($user): void {
                    if (! Hash::check((string) $value, $user->password)) {
                        $fail('Password saat ini tidak cocok.');
                    }
                },
            ],
            'password' => ['required', 'confirmed', PasswordRule::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        $user->update([
            'password' => $data['password'],
            'must_change_password' => false,
        ]);
        $user->tokens()->delete();
        $token = $user->createToken('api-client', ['api'])->plainTextToken;

        return response()->json([
            'message' => 'Password berhasil diperbarui.',
            'token' => $token,
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        PasswordBroker::sendResetLink(['email' => Str::lower(trim($data['email']))]);

        return response()->json([
            'message' => 'Jika email terdaftar, tautan reset password akan dikirim.',
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);
        $status = PasswordBroker::reset($data, function (User $user, string $password): void {
            $user->forceFill([
                'password' => $password,
                'must_change_password' => false,
            ])->save();
            $user->tokens()->delete();
        });

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => __($status),
            ]);
        }

        return response()->json(['message' => 'Password berhasil diperbarui.']);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['success' => true]);
    }
}

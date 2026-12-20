<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::authenticateUsing(function (Request $request): ?User {
            $email = Str::lower(trim((string) $request->input('email')));
            $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

            if (
                $user === null
                || ! $user->is_active
                || ! $user->isDeveloper()
                || ! Hash::check((string) $request->input('password'), $user->password)
            ) {
                return null;
            }

            return $user;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => Inertia::render('LoginPage'));
        Fortify::verifyEmailView(fn () => Inertia::render('VerifyEmailPage'));
        Fortify::twoFactorChallengeView(fn () => Inertia::render('TwoFactorChallengePage'));
        Fortify::confirmPasswordView(fn () => Inertia::render('ConfirmPasswordPage'));
        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('ResetPasswordPage', [
            'email' => (string) $request->query('email', ''),
            'token' => (string) $request->route('token'),
        ]));
        Fortify::requestPasswordResetLinkView(fn () => Inertia::render('ForgotPasswordPage'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });
    }
}

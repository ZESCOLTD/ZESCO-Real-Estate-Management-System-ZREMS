<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use App\Services\Auth\WindowsAuthenticationService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use SensitiveParameter;
use Laravel\Fortify\Contracts\RegisterResponse;
use App\Actions\Fortify\CustomRegisterResponse;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */

    public function register()
    {
        $this->app->singleton(RegisterResponse::class, CustomRegisterResponse::class);
    }


    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();

        // Use man_no as the username field
        Fortify::username('man_no');

        // Custom authentication
        Fortify::authenticateUsing(function (Request $request) {
            $request->validate([
                'man_no'   => ['required', 'string'],
                'password' => ['required', 'string'],
            ]);

            // Fortify checks credentials again after the two-factor stage.
            $verified = $request->attributes->get('zrems.windows-login.verified-user');
            if ($verified instanceof User) {
                return $verified;
            }

            // Convert to uppercase
            $manNo = Str::upper($request->man_no);

            $user = User::where('man_no', $manNo)->first();

            if (! $user || ! $this->verifyPassword($user, $request->input('password'))) {
                return null;
            }

            if (config('windows-login.enabled')) {
                $request->attributes->set('zrems.windows-login.verified-user', $user);
            }

            return $user;
        });

        if (config('windows-login.enabled')) {
            Fortify::confirmPasswordsUsing(fn (User $user, #[SensitiveParameter] string $password): bool =>
                $this->verifyPassword($user, $password));
        }

        $this->configureRateLimiting();
    }

    private function verifyPassword(User $user, #[SensitiveParameter] string $password): bool
    {
        return config('windows-login.enabled')
            ? $this->app->make(WindowsAuthenticationService::class)->verifyPassword($user, $password)
            : Hash::check($password, $user->getAuthPassword());
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => view('pages::auth.login'));
        Fortify::verifyEmailView(fn () => view('pages::auth.verify-email'));
        Fortify::twoFactorChallengeView(fn () => view('pages::auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('pages::auth.confirm-password'));
        Fortify::registerView(fn () => view('pages::auth.register'));
        Fortify::resetPasswordView(fn () => view('pages::auth.reset-password'));
        Fortify::requestPasswordResetLinkView(fn () => view('pages::auth.forgot-password'));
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
            $throttleKey = Str::transliterate(
                Str::lower($request->input('man_no')) . '|' . $request->ip()
            );

            return Limit::perMinute(5)->by($throttleKey);
        });
    }
}

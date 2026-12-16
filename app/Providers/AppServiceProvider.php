<?php

namespace App\Providers;

use App\Services\Auth\TwoFactorChallengeService;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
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
        $this->configureDefaults();
        $this->configureRateLimiting();

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(
            fn(): ?Password => app()->isProduction()
                ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
                : null,
        );
    }

    /**
     * Configure rate limiters for authentication and two-factor verification endpoints.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request): array {
            $username = Str::transliterate(Str::lower($request->string('username')->trim()->toString()));
            $ip = (string) $request->ip();

            return [
                Limit::perMinute(10)->by($username . '|' . $ip),
                Limit::perMinute(25)->by('login-ip:' . $ip),
            ];
        });

        RateLimiter::for('two-factor-verify', function (Request $request): array {
            $token = $request->session()->get(TwoFactorChallengeService::SESSION_KEY);
            $tokenKey = is_string($token) && $token !== '' ? hash('sha256', $token) : 'no-token';
            $ip = (string) $request->ip();

            return [
                Limit::perMinute(10)->by($tokenKey . '|' . $ip),
                Limit::perMinute(20)->by('2fa-verify-ip:' . $ip),
            ];
        });

        RateLimiter::for('two-factor-resend', function (Request $request): array {
            $token = $request->session()->get(TwoFactorChallengeService::SESSION_KEY);
            $tokenKey = is_string($token) && $token !== '' ? hash('sha256', $token) : 'no-token';
            $ip = (string) $request->ip();

            return [
                Limit::perMinute(2)->by($tokenKey . '|' . $ip),
                Limit::perHour(6)->by('2fa-resend-ip:' . $ip),
            ];
        });

        RateLimiter::for('password-reset-request', function (Request $request): array {
            $email = Str::transliterate(Str::lower($request->string('email')->trim()->toString()));
            $ip = (string) $request->ip();

            return [
                Limit::perMinute(3)->by('forgot-email:' . $email . '|' . $ip),
                Limit::perMinute(10)->by('forgot-ip:' . $ip),
                Limit::perHour(20)->by('forgot-ip-hour:' . $ip),
            ];
        });

        RateLimiter::for('password-reset-view', function (Request $request): Limit {
            return Limit::perMinute(20)->by('reset-view:' . $request->ip());
        });

        RateLimiter::for('password-reset-submit', function (Request $request): array {
            $ip = (string) $request->ip();

            return [
                Limit::perMinute(5)->by('reset-submit:' . $ip),
                Limit::perHour(15)->by('reset-submit-hour:' . $ip),
            ];
        });

        RateLimiter::for('password-update', function (Request $request): array {
            $userKey = (string) ($request->user()?->getAuthIdentifier() ?? 'guest');
            $ip = (string) $request->ip();

            return [
                Limit::perMinute(5)->by('password-update:' . $userKey . '|' . $ip),
                Limit::perHour(15)->by('password-update-hour:' . $userKey . '|' . $ip),
            ];
        });
    }
}

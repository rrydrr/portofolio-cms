<?php

namespace App\Providers;

use App\Services\Auth\TwoFactorChallengeService;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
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

        Password::defaults(fn (): ?Password => app()->isProduction()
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
                Limit::perMinute(10)->by($username.'|'.$ip),
                Limit::perMinute(25)->by('login-ip:'.$ip),
            ];
        });

        RateLimiter::for('two-factor-verify', function (Request $request): array {
            $token = $request->session()->get(TwoFactorChallengeService::SESSION_KEY);
            $tokenKey = is_string($token) && $token !== '' ? hash('sha256', $token) : 'no-token';
            $ip = (string) $request->ip();

            return [
                Limit::perMinute(10)->by($tokenKey.'|'.$ip),
                Limit::perMinute(20)->by('2fa-verify-ip:'.$ip),
            ];
        });

        RateLimiter::for('two-factor-resend', function (Request $request): array {
            $token = $request->session()->get(TwoFactorChallengeService::SESSION_KEY);
            $tokenKey = is_string($token) && $token !== '' ? hash('sha256', $token) : 'no-token';
            $ip = (string) $request->ip();

            return [
                Limit::perMinute(2)->by($tokenKey.'|'.$ip),
                Limit::perHour(6)->by('2fa-resend-ip:'.$ip),
            ];
        });
    }
}

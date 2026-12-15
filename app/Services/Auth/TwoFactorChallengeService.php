<?php

namespace App\Services\Auth;

use App\Data\Auth\VerifiedTwoFactorChallenge;
use App\Mail\TwoFactorCodeMail;
use App\Models\TwoFactorChallenge;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class TwoFactorChallengeService
{
    public const string SESSION_KEY = 'auth.two_factor_token';

    /**
     * Issue a fresh email verification code for a user who passed credential authentication.
     *
     * @throws ValidationException
     */
    public function issue(User $user, bool $remember, Request $request): TwoFactorChallenge
    {
        $this->ensureEmailSendNotRateLimited($user, 'username');

        $token = bin2hex(random_bytes(32));
        $code = $this->generateCode();
        $now = now();

        /** @var TwoFactorChallenge $challenge */
        $challenge = DB::transaction(function () use ($user, $remember, $token, $code, $now): TwoFactorChallenge {
            TwoFactorChallenge::query()
                ->where('user_id', $user->id)
                ->delete();

            return TwoFactorChallenge::query()->create([
                'user_id' => $user->id,
                'token_hash' => $this->hashToken($token),
                'code_hash' => $this->hashCode($code),
                'remember' => $remember,
                'attempts' => 0,
                'last_sent_at' => $now,
                'expires_at' => $now->addMinutes($this->expiresInMinutes()),
            ]);
        });

        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, $token);

        try {
            Mail::to($user->email)->send(new TwoFactorCodeMail(
                code: $code,
                expiresInMinutes: $this->expiresInMinutes(),
                userName: $user->name,
            ));
        } catch (Throwable $exception) {
            $challenge->delete();
            $request->session()->forget(self::SESSION_KEY);

            throw $exception;
        }

        RateLimiter::hit($this->emailThrottleKey($user), $this->emailWindowSeconds());

        return $challenge;
    }

    /**
     * Resolve the currently active challenge bound to the session, if any.
     */
    public function resolveActiveChallenge(Request $request): ?TwoFactorChallenge
    {
        $token = $this->sessionToken($request);

        if ($token === null) {
            return null;
        }

        $challenge = TwoFactorChallenge::query()
            ->with('user')
            ->where('token_hash', $this->hashToken($token))
            ->first();

        if ($challenge === null || $challenge->isExpired() || $challenge->user === null) {
            $challenge?->delete();
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        return $challenge;
    }

    /**
     * Atomically verify the submitted verification code and consume the challenge on success.
     *
     * @throws ValidationException
     */
    public function verify(Request $request, string $code): VerifiedTwoFactorChallenge
    {
        $token = $this->sessionToken($request);

        if ($token === null) {
            $request->session()->forget(self::SESSION_KEY);

            throw ValidationException::withMessages([
                'code' => 'Your verification session has expired. Please sign in again.',
            ]);
        }

        $tokenHash = $this->hashToken($token);
        $submittedCodeHash = $this->hashCode($code);
        $maxAttempts = $this->maxAttempts();

        /**
         * @var array{
         *     status: 'verified'|'expired'|'invalid'|'max_attempts',
         *     user: ?User,
         *     remember: bool,
         *     clear_session: bool
         * } $outcome
         */
        $outcome = DB::transaction(function () use ($tokenHash, $submittedCodeHash, $maxAttempts): array {
            $challenge = TwoFactorChallenge::query()
                ->with('user')
                ->where('token_hash', $tokenHash)
                ->lockForUpdate()
                ->first();

            if ($challenge === null || $challenge->isExpired() || $challenge->user === null) {
                $challenge?->delete();

                return [
                    'status' => 'expired',
                    'user' => null,
                    'remember' => false,
                    'clear_session' => true,
                ];
            }

            if (! hash_equals($challenge->code_hash, $submittedCodeHash)) {
                $nextAttempts = $challenge->attempts + 1;

                if ($nextAttempts >= $maxAttempts) {
                    $challenge->delete();

                    return [
                        'status' => 'max_attempts',
                        'user' => null,
                        'remember' => false,
                        'clear_session' => true,
                    ];
                }

                $challenge->forceFill(['attempts' => $nextAttempts])->save();

                return [
                    'status' => 'invalid',
                    'user' => null,
                    'remember' => false,
                    'clear_session' => false,
                ];
            }

            $user = $challenge->user;
            $remember = $challenge->remember;
            $challenge->delete();

            return [
                'status' => 'verified',
                'user' => $user,
                'remember' => $remember,
                'clear_session' => true,
            ];
        });

        if ($outcome['clear_session']) {
            $request->session()->forget(self::SESSION_KEY);
        }

        if ($outcome['status'] === 'expired') {
            throw ValidationException::withMessages([
                'code' => 'Your verification code has expired. Please sign in again.',
            ]);
        }

        if ($outcome['status'] === 'max_attempts') {
            throw ValidationException::withMessages([
                'code' => 'Too many invalid verification attempts. Please sign in again.',
            ]);
        }

        if ($outcome['status'] === 'invalid' || $outcome['user'] === null) {
            throw ValidationException::withMessages([
                'code' => 'The verification code is invalid.',
            ]);
        }

        return new VerifiedTwoFactorChallenge(
            user: $outcome['user'],
            remember: $outcome['remember'],
        );
    }

    /**
     * Rotate and resend the verification code for an active pending challenge.
     *
     * @throws ValidationException
     */
    public function resend(Request $request): TwoFactorChallenge
    {
        $token = $this->sessionToken($request);

        if ($token === null) {
            $request->session()->forget(self::SESSION_KEY);

            throw ValidationException::withMessages([
                'code' => 'Your verification session has expired. Please sign in again.',
            ]);
        }

        $tokenHash = $this->hashToken($token);
        $cooldownSeconds = $this->resendCooldownSeconds();
        $code = $this->generateCode();
        $codeHash = $this->hashCode($code);

        /**
         * @var array{
         *     status: 'resent'|'expired'|'cooldown'|'rate_limited',
         *     challenge: ?TwoFactorChallenge,
         *     user: ?User,
         *     retry_after: int
         * } $outcome
         */
        $outcome = DB::transaction(function () use ($tokenHash, $cooldownSeconds, $codeHash): array {
            $challenge = TwoFactorChallenge::query()
                ->with('user')
                ->where('token_hash', $tokenHash)
                ->lockForUpdate()
                ->first();

            if ($challenge === null || $challenge->isExpired() || $challenge->user === null) {
                $challenge?->delete();

                return [
                    'status' => 'expired',
                    'challenge' => null,
                    'user' => null,
                    'retry_after' => 0,
                ];
            }

            if (! $challenge->canResend($cooldownSeconds)) {
                $seconds = max(1, (int) ceil(now()->diffInSeconds($challenge->resendAvailableAt($cooldownSeconds), false)));

                return [
                    'status' => 'cooldown',
                    'challenge' => $challenge,
                    'user' => $challenge->user,
                    'retry_after' => $seconds,
                ];
            }

            $emailKey = $this->emailThrottleKey($challenge->user);

            if (RateLimiter::tooManyAttempts($emailKey, $this->maxEmailsPerWindow())) {
                return [
                    'status' => 'rate_limited',
                    'challenge' => $challenge,
                    'user' => $challenge->user,
                    'retry_after' => max(1, RateLimiter::availableIn($emailKey)),
                ];
            }

            $now = now();
            $challenge->forceFill([
                'code_hash' => $codeHash,
                'attempts' => 0,
                'last_sent_at' => $now,
                'expires_at' => $now->addMinutes($this->expiresInMinutes()),
            ])->save();

            return [
                'status' => 'resent',
                'challenge' => $challenge,
                'user' => $challenge->user,
                'retry_after' => 0,
            ];
        });

        if ($outcome['status'] === 'expired') {
            $request->session()->forget(self::SESSION_KEY);

            throw ValidationException::withMessages([
                'code' => 'Your verification session has expired. Please sign in again.',
            ]);
        }

        if ($outcome['status'] === 'cooldown') {
            throw ValidationException::withMessages([
                'code' => sprintf(
                    'Please wait %d seconds before requesting a new verification code.',
                    $outcome['retry_after'],
                ),
            ]);
        }

        if ($outcome['status'] === 'rate_limited') {
            throw ValidationException::withMessages([
                'code' => sprintf(
                    'Too many verification emails requested. Please try again in %d seconds.',
                    $outcome['retry_after'],
                ),
            ]);
        }

        $challenge = $outcome['challenge'];
        $user = $outcome['user'];

        if ($challenge === null || $user === null) {
            throw ValidationException::withMessages([
                'code' => 'Your verification session has expired. Please sign in again.',
            ]);
        }

        Mail::to($user->email)->send(new TwoFactorCodeMail(
            code: $code,
            expiresInMinutes: $this->expiresInMinutes(),
            userName: $user->name,
        ));

        RateLimiter::hit($this->emailThrottleKey($user), $this->emailWindowSeconds());

        return $challenge;
    }

    /**
     * Cancel and invalidate the active pending challenge for the current session.
     */
    public function cancel(Request $request): void
    {
        $token = $this->sessionToken($request);

        if ($token !== null) {
            TwoFactorChallenge::query()
                ->where('token_hash', $this->hashToken($token))
                ->delete();
        }

        $request->session()->forget(self::SESSION_KEY);
    }

    /**
     * Build the safe frontend payload for the active two-factor challenge.
     *
     * @return array{
     *     maskedEmail: string,
     *     expiresAt: string,
     *     resendAvailableAt: string,
     *     expiresInMinutes: int,
     *     codeLength: int
     * }
     */
    public function toFrontendPayload(TwoFactorChallenge $challenge): array
    {
        $email = $challenge->user !== null ? $challenge->user->email : '';

        return [
            'maskedEmail' => $this->maskEmail($email),
            'expiresAt' => $challenge->expires_at->toIso8601String(),
            'resendAvailableAt' => $challenge->resendAvailableAt($this->resendCooldownSeconds())->toIso8601String(),
            'expiresInMinutes' => $this->expiresInMinutes(),
            'codeLength' => $this->codeLength(),
        ];
    }

    /**
     * Mask an email address for display without exposing the full local part.
     */
    public function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return '***';
        }

        [$local, $domain] = explode('@', $email, 2);
        $length = Str::length($local);

        if ($length <= 1) {
            return $local.'***@'.$domain;
        }

        if ($length <= 3) {
            return Str::substr($local, 0, 1).'***@'.$domain;
        }

        return Str::substr($local, 0, 2).'***'.Str::substr($local, -1).'@'.$domain;
    }

    /**
     * @throws ValidationException
     */
    private function ensureEmailSendNotRateLimited(User $user, string $errorField): void
    {
        $key = $this->emailThrottleKey($user);

        if (! RateLimiter::tooManyAttempts($key, $this->maxEmailsPerWindow())) {
            return;
        }

        $seconds = max(1, RateLimiter::availableIn($key));

        throw ValidationException::withMessages([
            $errorField => sprintf(
                'Too many verification emails requested. Please try again in %d seconds.',
                $seconds,
            ),
        ]);
    }

    private function emailThrottleKey(User $user): string
    {
        return 'two-factor-email:'.$user->id;
    }

    private function sessionToken(Request $request): ?string
    {
        $token = $request->session()->get(self::SESSION_KEY);

        if (! is_string($token) || $token === '') {
            return null;
        }

        return $token;
    }

    private function generateCode(): string
    {
        $length = $this->codeLength();
        $max = (10 ** $length) - 1;

        return str_pad((string) random_int(0, $max), $length, '0', STR_PAD_LEFT);
    }

    private function hashCode(string $code): string
    {
        return hash_hmac('sha256', $code, $this->appKey());
    }

    private function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    private function appKey(): string
    {
        return (string) config('app.key');
    }

    private function codeLength(): int
    {
        return max(4, (int) config('auth.two_factor.code_length', 6));
    }

    private function expiresInMinutes(): int
    {
        return max(1, (int) config('auth.two_factor.expires_in_minutes', 10));
    }

    private function maxAttempts(): int
    {
        return max(1, (int) config('auth.two_factor.max_attempts', 5));
    }

    private function resendCooldownSeconds(): int
    {
        return max(1, (int) config('auth.two_factor.resend_cooldown_seconds', 60));
    }

    private function maxEmailsPerWindow(): int
    {
        return max(1, (int) config('auth.two_factor.max_emails_per_window', 5));
    }

    private function emailWindowSeconds(): int
    {
        return max(60, (int) config('auth.two_factor.email_window_minutes', 10) * 60);
    }
}

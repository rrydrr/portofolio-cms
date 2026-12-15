<?php

namespace App\Services\Auth;

use App\Mail\PasswordResetLinkMail;
use App\Models\TwoFactorChallenge;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordResetService
{
    public const string VAGUE_STATUS_MESSAGE = 'If an account matches that email address, we have sent a password reset link. Please check your inbox.';

    private const int MAX_EMAILS_PER_HOUR = 5;

    public function __construct(
        private TwoFactorChallengeService $twoFactor,
    ) {}

    /**
     * Issue a single-use password reset token and email it if a matching user exists.
     * Always runs inside the queued job so HTTP callers cannot distinguish existing emails by timing.
     */
    public function sendResetLinkIfUserExists(string $email, bool $enforceCooldown = true): bool
    {
        $normalizedEmail = Str::lower(trim($email));

        if ($normalizedEmail === '') {
            return false;
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
            ->first();

        if ($user === null) {
            return false;
        }

        $emailThrottleKey = $this->emailThrottleKey($user);

        if ($enforceCooldown) {
            if ($this->isRecentlyCreatedToken($user->email)) {
                return false;
            }

            if (RateLimiter::tooManyAttempts($emailThrottleKey, self::MAX_EMAILS_PER_HOUR)) {
                return false;
            }
        }

        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = $this->hashToken($plainToken);

        DB::transaction(function () use ($user, $tokenHash): void {
            DB::table($this->tableName())->updateOrInsert(
                ['email' => $user->email],
                [
                    'token' => $tokenHash,
                    'created_at' => now(),
                ],
            );
        });

        $resetUrl = route('password.reset', ['token' => $plainToken]);

        Mail::to($user->email)->send(new PasswordResetLinkMail(
            resetUrl: $resetUrl,
            expiresInMinutes: $this->expireMinutes(),
            userName: $user->name,
        ));

        RateLimiter::hit($emailThrottleKey, 3600);

        return true;
    }

    /**
     * Resolve the user associated with a currently valid, unexpired reset token.
     */
    public function resolveValidTokenUser(string $plainToken): ?User
    {
        if (! $this->isValidTokenFormat($plainToken)) {
            return null;
        }

        $tokenHash = $this->hashToken($plainToken);

        $record = DB::table($this->tableName())
            ->where('token', $tokenHash)
            ->first();

        if ($record === null || ! is_string($record->token) || ! is_string($record->email)) {
            return null;
        }

        if (! hash_equals($record->token, $tokenHash)) {
            return null;
        }

        if ($this->isRecordExpired($record->created_at)) {
            DB::table($this->tableName())
                ->where('email', $record->email)
                ->delete();

            return null;
        }

        return User::query()->where('email', $record->email)->first();
    }

    /**
     * Atomically consume the one-time reset token, update the password, and revoke active sessions & 2FA challenges.
     *
     * @throws ValidationException
     */
    public function resetPassword(string $plainToken, string $newPassword, ?string $ipAddress = null): User
    {
        if (! $this->isValidTokenFormat($plainToken)) {
            throw $this->invalidTokenException();
        }

        $tokenHash = $this->hashToken($plainToken);
        $table = $this->tableName();
        $sessionTable = (string) config('session.table', 'sessions');

        /**
         * @var array{status: 'reset'|'invalid', user: ?User} $outcome
         */
        $outcome = DB::transaction(function () use ($tokenHash, $table, $sessionTable, $newPassword): array {
            $record = DB::table($table)
                ->where('token', $tokenHash)
                ->lockForUpdate()
                ->first();

            if ($record === null || ! is_string($record->token) || ! is_string($record->email)) {
                return ['status' => 'invalid', 'user' => null];
            }

            if (! hash_equals($record->token, $tokenHash) || $this->isRecordExpired($record->created_at)) {
                DB::table($table)
                    ->where('email', $record->email)
                    ->delete();

                return ['status' => 'invalid', 'user' => null];
            }

            $user = User::query()
                ->where('email', $record->email)
                ->lockForUpdate()
                ->first();

            if ($user === null) {
                DB::table($table)
                    ->where('email', $record->email)
                    ->delete();

                return ['status' => 'invalid', 'user' => null];
            }

            $user->forceFill([
                'password' => $newPassword,
                'remember_token' => Str::random(60),
            ])->save();

            DB::table($table)
                ->where('email', $user->email)
                ->delete();

            TwoFactorChallenge::query()
                ->where('user_id', $user->id)
                ->delete();

            DB::table($sessionTable)
                ->where('user_id', $user->id)
                ->delete();

            return ['status' => 'reset', 'user' => $user];
        });

        if ($outcome['status'] !== 'reset' || $outcome['user'] === null) {
            throw $this->invalidTokenException();
        }

        $user = $outcome['user'];

        if ($ipAddress !== null && $ipAddress !== '') {
            RateLimiter::clear(Str::transliterate(Str::lower($user->username).'|'.$ipAddress));
        }

        event(new PasswordReset($user));

        return $user;
    }

    public function maskEmail(string $email): string
    {
        return $this->twoFactor->maskEmail($email);
    }

    public function expireMinutes(): int
    {
        return max(1, (int) config('auth.passwords.users.expire', 60));
    }

    private function isRecentlyCreatedToken(string $email): bool
    {
        $createdAt = DB::table($this->tableName())
            ->where('email', $email)
            ->value('created_at');

        if (! is_string($createdAt) && ! $createdAt instanceof \DateTimeInterface) {
            return false;
        }

        return CarbonImmutable::parse($createdAt)
            ->addSeconds($this->throttleSeconds())
            ->isFuture();
    }

    private function isRecordExpired(mixed $createdAt): bool
    {
        if (! is_string($createdAt) && ! $createdAt instanceof \DateTimeInterface) {
            return true;
        }

        return CarbonImmutable::parse($createdAt)
            ->addMinutes($this->expireMinutes())
            ->isPast();
    }

    private function isValidTokenFormat(string $token): bool
    {
        return preg_match('/^[a-f0-9]{64}$/', $token) === 1;
    }

    private function hashToken(string $plainToken): string
    {
        return hash_hmac('sha256', $plainToken, (string) config('app.key'));
    }

    private function emailThrottleKey(User $user): string
    {
        return 'password-reset-email:'.$user->id;
    }

    private function tableName(): string
    {
        return (string) config('auth.passwords.users.table', 'password_reset_tokens');
    }

    private function throttleSeconds(): int
    {
        return max(1, (int) config('auth.passwords.users.throttle', 60));
    }

    private function invalidTokenException(): ValidationException
    {
        return ValidationException::withMessages([
            'token' => 'This password reset link is invalid or has expired. Please request a new one.',
        ]);
    }
}

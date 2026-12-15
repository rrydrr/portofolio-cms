<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\TwoFactorChallengeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $token_hash
 * @property string $code_hash
 * @property bool $remember
 * @property int $attempts
 * @property CarbonImmutable $last_sent_at
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $user
 */
#[Fillable(['user_id', 'token_hash', 'code_hash', 'remember', 'attempts', 'last_sent_at', 'expires_at'])]
#[Hidden(['token_hash', 'code_hash'])]
class TwoFactorChallenge extends Model
{
    /** @use HasFactory<TwoFactorChallengeFactory> */
    use HasFactory, MassPrunable;

    /**
     * Get the prunable model query.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('expires_at', '<=', now());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'remember' => 'boolean',
            'attempts' => 'integer',
            'last_sent_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function hasReachedMaxAttempts(int $maxAttempts): bool
    {
        return $this->attempts >= $maxAttempts;
    }

    public function resendAvailableAt(int $cooldownSeconds): CarbonImmutable
    {
        return $this->last_sent_at->addSeconds($cooldownSeconds);
    }

    public function canResend(int $cooldownSeconds): bool
    {
        return ! $this->resendAvailableAt($cooldownSeconds)->isFuture();
    }
}

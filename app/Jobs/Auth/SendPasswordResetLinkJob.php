<?php

namespace App\Jobs\Auth;

use App\Services\Auth\PasswordResetService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendPasswordResetLinkJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(
        public readonly string $email,
    ) {}

    /**
     * Get the backoff intervals (in seconds) between retry attempts.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    /**
     * Execute the job.
     */
    public function handle(PasswordResetService $passwordReset): void
    {
        $passwordReset->sendResetLinkIfUserExists(
            email: $this->email,
            enforceCooldown: $this->attempts() === 1,
        );
    }
}

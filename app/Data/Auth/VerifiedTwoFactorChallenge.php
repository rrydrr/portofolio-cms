<?php

namespace App\Data\Auth;

use App\Models\User;

final readonly class VerifiedTwoFactorChallenge
{
    public function __construct(
        public User $user,
        public bool $remember,
    ) {}
}

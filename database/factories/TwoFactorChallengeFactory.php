<?php

namespace Database\Factories;

use App\Models\TwoFactorChallenge;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TwoFactorChallenge>
 */
class TwoFactorChallengeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        return [
            'user_id' => User::factory(),
            'token_hash' => hash('sha256', Str::random(64)),
            'code_hash' => hash_hmac('sha256', $code, (string) config('app.key')),
            'remember' => false,
            'attempts' => 0,
            'last_sent_at' => now(),
            'expires_at' => now()->addMinutes((int) config('auth.two_factor.expires_in_minutes', 10)),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'expires_at' => now()->subMinute(),
        ]);
    }
}

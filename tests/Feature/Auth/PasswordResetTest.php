<?php

use App\Jobs\Auth\SendPasswordResetLinkJob;
use App\Mail\PasswordResetLinkMail;
use App\Models\TwoFactorChallenge;
use App\Models\User;
use App\Services\Auth\PasswordResetService;
use App\Services\TurnstileService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

test('guests can view the forgot password page with no-store headers', function () {
    $response = $this->get(route('password.request'));

    $response->assertOk();
    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store');

    $response->assertInertia(fn (Assert $page) => $page
        ->component('auth/forgot-password'));
});

test('authenticated users are redirected away from forgot password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('password.request'))
        ->assertRedirect(route('home'));
});

test('forgot password always queues the job and returns the same vague response for existing and unknown emails', function (string $submittedEmail, bool $createUser) {
    Queue::fake([SendPasswordResetLinkJob::class]);
    Http::preventStrayRequests();
    Http::fake([
        TurnstileService::SITEVERIFY_URL => Http::response([
            'success' => true,
            'action' => 'forgot-password',
            'hostname' => 'example.test',
        ]),
    ]);

    if ($createUser) {
        User::factory()->create(['email' => 'rrydrr@hotmail.com']);
    }

    $this->from(route('password.request'))
        ->post(route('password.email'), [
            'email' => $submittedEmail,
            'cf-turnstile-response' => 'valid-turnstile-token',
        ])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('status', PasswordResetService::VAGUE_STATUS_MESSAGE);

    Queue::assertPushed(SendPasswordResetLinkJob::class, function (SendPasswordResetLinkJob $job) use ($submittedEmail): bool {
        return $job->email === strtolower(trim($submittedEmail));
    });
})->with([
    'existing email' => ['RRYDRR@hotmail.com', true],
    'unknown email' => ['nobody@example.com', false],
]);

test('forgot password validates email format', function () {
    Queue::fake([SendPasswordResetLinkJob::class]);
    Http::preventStrayRequests();

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => 'not-an-email'])
        ->assertRedirect(route('password.request'))
        ->assertSessionHasErrors(['email', 'cf-turnstile-response']);

    Queue::assertNothingPushed();
    Http::assertNothingSent();
});

test('queued reset job hashes token and sends a one-time URL without exposing email in the URL', function () {
    Mail::fake();

    $user = User::factory()->create([
        'name' => 'Rizqi',
        'email' => 'rrydrr@hotmail.com',
    ]);

    app()->call([new SendPasswordResetLinkJob('RRYDRR@hotmail.com'), 'handle']);

    $capturedUrl = '';
    Mail::assertSent(PasswordResetLinkMail::class, function (PasswordResetLinkMail $mail) use ($user, &$capturedUrl): bool {
        $capturedUrl = $mail->resetUrl;

        return $mail->hasTo($user->email)
            && $mail->userName === 'Rizqi'
            && ! str_contains($mail->resetUrl, $user->email);
    });

    $token = basename((string) parse_url($capturedUrl, PHP_URL_PATH));
    $storedToken = DB::table('password_reset_tokens')
        ->where('email', $user->email)
        ->value('token');

    expect($token)->toMatch('/^[a-f0-9]{64}$/')
        ->and($storedToken)->not->toBeNull()
        ->and($storedToken)->not->toBe($token);
});

test('queued reset job silently skips unknown emails without creating tokens or sending mail', function () {
    Mail::fake();

    app()->call([new SendPasswordResetLinkJob('ghost@example.com'), 'handle']);

    Mail::assertNothingSent();
    expect(DB::table('password_reset_tokens')->count())->toBe(0);
});

test('queued reset job enforces cooldown and rotates the token once cooldown expires', function () {
    Mail::fake();
    $this->freezeTime();

    $user = User::factory()->create(['email' => 'rrydrr@hotmail.com']);

    app()->call([new SendPasswordResetLinkJob($user->email), 'handle']);
    app()->call([new SendPasswordResetLinkJob($user->email), 'handle']);

    Mail::assertSentCount(1);

    $this->travel(61)->seconds();

    app()->call([new SendPasswordResetLinkJob($user->email), 'handle']);

    Mail::assertSentCount(2);

    $sent = Mail::sent(PasswordResetLinkMail::class);
    $firstToken = basename((string) parse_url($sent[0]->resetUrl, PHP_URL_PATH));
    $secondToken = basename((string) parse_url($sent[1]->resetUrl, PHP_URL_PATH));

    expect($firstToken)->not->toBe($secondToken);

    $this->get(route('password.reset', ['token' => $firstToken]))
        ->assertInertia(fn (Assert $page) => $page->where('isValid', false));

    $this->get(route('password.reset', ['token' => $secondToken]))
        ->assertInertia(fn (Assert $page) => $page->where('isValid', true));
});

test('reset password page renders valid state with no-referrer and no-store headers', function () {
    Mail::fake();

    $user = User::factory()->create(['email' => 'rrydrr@hotmail.com']);

    app()->call([new SendPasswordResetLinkJob($user->email), 'handle']);

    $resetUrl = Mail::sent(PasswordResetLinkMail::class)[0]->resetUrl;
    $token = basename((string) parse_url($resetUrl, PHP_URL_PATH));

    $response = $this->get(route('password.reset', ['token' => $token]));

    $response->assertOk();
    $response->assertHeader('Referrer-Policy', 'no-referrer');
    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store');

    $response->assertInertia(fn (Assert $page) => $page
        ->component('auth/reset-password')
        ->where('isValid', true)
        ->where('token', $token)
        ->where('maskedEmail', 'rr***r@hotmail.com'));
});

test('reset password page renders invalid state for unknown or expired tokens', function () {
    Mail::fake();
    $this->freezeTime();

    $this->get(route('password.reset', ['token' => str_repeat('a', 64)]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/reset-password')
            ->where('isValid', false)
            ->where('token', null)
            ->where('maskedEmail', null));

    $user = User::factory()->create(['email' => 'rrydrr@hotmail.com']);
    app()->call([new SendPasswordResetLinkJob($user->email), 'handle']);

    $resetUrl = Mail::sent(PasswordResetLinkMail::class)[0]->resetUrl;
    $token = basename((string) parse_url($resetUrl, PHP_URL_PATH));

    $this->travel(61)->minutes();

    $this->get(route('password.reset', ['token' => $token]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/reset-password')
            ->where('isValid', false));

    expect(DB::table('password_reset_tokens')->where('email', $user->email)->exists())->toBeFalse();
});

test('valid password reset updates password, consumes token once, revokes sessions and 2FA challenges, and redirects to login', function () {
    Mail::fake();

    $user = User::factory()->create([
        'username' => 'rrydrr',
        'email' => 'rrydrr@hotmail.com',
        'password' => 'old-password-123',
    ]);
    $originalRememberToken = $user->remember_token;

    TwoFactorChallenge::factory()->create(['user_id' => $user->id]);
    DB::table('sessions')->insert([
        'id' => 'active-session-id',
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Pest',
        'payload' => 'payload',
        'last_activity' => now()->timestamp,
    ]);

    app()->call([new SendPasswordResetLinkJob($user->email), 'handle']);

    $resetUrl = Mail::sent(PasswordResetLinkMail::class)[0]->resetUrl;
    $token = basename((string) parse_url($resetUrl, PHP_URL_PATH));

    Event::fake([PasswordReset::class]);

    $this->post(route('password.update'), [
        'token' => $token,
        'password' => 'new-strong-password',
        'password_confirmation' => 'new-strong-password',
    ])
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Your password has been reset. Please sign in with your new password.');

    $this->assertGuest();

    $freshUser = $user->fresh();
    expect($freshUser)->not->toBeNull()
        ->and(Hash::check('new-strong-password', $freshUser->password))->toBeTrue()
        ->and(Hash::check('old-password-123', $freshUser->password))->toBeFalse()
        ->and($freshUser->remember_token)->not->toBe($originalRememberToken)
        ->and(DB::table('password_reset_tokens')->where('email', $user->email)->exists())->toBeFalse()
        ->and(TwoFactorChallenge::query()->where('user_id', $user->id)->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $user->id)->exists())->toBeFalse();

    Event::assertDispatched(PasswordReset::class);

    // Replaying the same one-time token must fail.
    $this->from(route('password.reset', ['token' => $token]))
        ->post(route('password.update'), [
            'token' => $token,
            'password' => 'another-password-123',
            'password_confirmation' => 'another-password-123',
        ])
        ->assertSessionHasErrors('token');
});

test('password reset rejects mismatched confirmation or weak password without consuming the token', function () {
    Mail::fake();

    $user = User::factory()->create(['email' => 'rrydrr@hotmail.com']);
    app()->call([new SendPasswordResetLinkJob($user->email), 'handle']);

    $resetUrl = Mail::sent(PasswordResetLinkMail::class)[0]->resetUrl;
    $token = basename((string) parse_url($resetUrl, PHP_URL_PATH));

    $this->from(route('password.reset', ['token' => $token]))
        ->post(route('password.update'), [
            'token' => $token,
            'password' => 'short',
            'password_confirmation' => 'different',
        ])
        ->assertRedirect(route('password.reset', ['token' => $token]))
        ->assertSessionHasErrors('password');

    expect(DB::table('password_reset_tokens')->where('email', $user->email)->exists())->toBeTrue();
});

test('forgot password endpoint enforces rate limiting', function () {
    Queue::fake([SendPasswordResetLinkJob::class]);
    Http::preventStrayRequests();
    Http::fake([
        TurnstileService::SITEVERIFY_URL => Http::response([
            'success' => true,
            'action' => 'forgot-password',
            'hostname' => 'example.test',
        ]),
    ]);

    for ($attempt = 0; $attempt < 3; $attempt++) {
        $this->post(route('password.email'), [
            'email' => 'rrydrr@hotmail.com',
            'cf-turnstile-response' => 'valid-turnstile-token',
        ])
            ->assertRedirect(route('password.request'));
    }

    $this->post(route('password.email'), [
        'email' => 'rrydrr@hotmail.com',
        'cf-turnstile-response' => 'valid-turnstile-token',
    ])
        ->assertTooManyRequests();
});

test('reset password submission enforces rate limiting', function () {
    $fakeToken = str_repeat('b', 64);

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('password.update'), [
            'token' => $fakeToken,
            'password' => 'new-strong-password',
            'password_confirmation' => 'new-strong-password',
        ]);
    }

    $this->post(route('password.update'), [
        'token' => $fakeToken,
        'password' => 'new-strong-password',
        'password_confirmation' => 'new-strong-password',
    ])->assertTooManyRequests();
});

test('password reset mailable renders cross-client compatible HTML and clean plain-text parts', function () {
    $resetUrl = 'https://example.test/reset-password/'.str_repeat('a', 64);

    $mailable = new PasswordResetLinkMail(
        resetUrl: $resetUrl,
        expiresInMinutes: 60,
        userName: 'Jane Doe',
    );

    $mailable->assertSeeInHtml($resetUrl);
    $mailable->assertSeeInHtml('60 minutes');
    $mailable->assertSeeInHtml('Jane Doe');
    $mailable->assertSeeInHtml('role="presentation"', false);
    $mailable->assertSeeInHtml('<!--[if mso]>', false);
    $mailable->assertSeeInHtml('name="color-scheme" content="light dark"', false);
    $mailable->assertDontSeeInHtml('!important', false);
    $mailable->assertDontSeeInHtml('@media', false);
    $mailable->assertDontSeeInHtml('<style', false);
    $mailable->assertDontSeeInHtml('transform', false);

    $mailable->assertSeeInText($resetUrl);
    $mailable->assertSeeInText('60 minutes');
    $mailable->assertSeeInText('Jane Doe');
    $mailable->assertDontSeeInText('<table', false);
    $mailable->assertDontSeeInText('<div', false);

    expect($mailable->headers()->text)
        ->toHaveKey('X-Entity-Ref-ID')
        ->toHaveKey('Auto-Submitted', 'auto-generated');
});

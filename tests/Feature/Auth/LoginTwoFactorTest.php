<?php

use App\Mail\TwoFactorCodeMail;
use App\Models\TwoFactorChallenge;
use App\Models\User;
use App\Services\Auth\TwoFactorChallengeService;
use App\Services\TurnstileService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

test('guests can view the login page in the credentials step with no-store headers', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store');

    $response->assertInertia(fn (Assert $page) => $page
        ->component('auth/login')
        ->where('step', 'credentials')
        ->where('twoFactor', null));
});

test('authenticated users are redirected away from the login page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('login'))
        ->assertRedirect(route('home'));
});

test('valid credentials issue a hashed two-factor challenge without authenticating yet', function () {
    config()->set('inertia.ssr.enabled', false);
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake([
        TurnstileService::SITEVERIFY_URL => Http::response([
            'success' => true,
            'action' => 'login',
            'hostname' => 'example.test',
        ]),
    ]);

    $user = User::factory()->create([
        'username' => 'rrydrr',
        'email' => 'rrydrr@hotmail.com',
        'password' => 'secret-password',
    ]);

    $response = $this->post(route('login.store'), [
        'username' => 'rrydrr',
        'password' => 'secret-password',
        'cf-turnstile-response' => 'valid-turnstile-token',
    ]);

    $response->assertRedirect(route('login'));
    $this->assertGuest();

    $sentCode = null;
    Mail::assertSent(TwoFactorCodeMail::class, function (TwoFactorCodeMail $mail) use ($user, &$sentCode): bool {
        $sentCode = $mail->code;

        return $mail->hasTo($user->email)
            && preg_match('/^\d{6}$/', $mail->code) === 1
            && $mail->expiresInMinutes === 10;
    });

    $challenge = TwoFactorChallenge::query()->where('user_id', $user->id)->first();
    $sessionToken = session(TwoFactorChallengeService::SESSION_KEY);

    expect($challenge)->not->toBeNull()
        ->and($sentCode)->not->toBeNull()
        ->and($challenge->code_hash)->not->toBe($sentCode)
        ->and($challenge->token_hash)->not->toBe($sessionToken)
        ->and($challenge->attempts)->toBe(0);

    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('step', 'two-factor')
            ->where('twoFactor.maskedEmail', 'rr***r@hotmail.com')
            ->where('twoFactor.codeLength', 6)
            ->has('twoFactor.expiresAt')
            ->has('twoFactor.resendAvailableAt'));
});

test('users can complete login with a valid verification code and the challenge is single-use', function () {
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake([
        TurnstileService::SITEVERIFY_URL => Http::response([
            'success' => true,
            'action' => 'login',
            'hostname' => 'example.test',
        ]),
    ]);

    $user = User::factory()->create([
        'username' => 'rrydrr',
        'email' => 'rrydrr@hotmail.com',
        'password' => 'secret-password',
    ]);

    $this->post(route('login.store'), [
        'username' => 'rrydrr',
        'password' => 'secret-password',
        'remember' => true,
        'cf-turnstile-response' => 'valid-turnstile-token',
    ])->assertRedirect(route('login'));

    $sentCode = '';
    Mail::assertSent(TwoFactorCodeMail::class, function (TwoFactorCodeMail $mail) use (&$sentCode): bool {
        $sentCode = $mail->code;

        return true;
    });

    $sessionIdBeforeVerify = session()->getId();
    $formattedCode = substr($sentCode, 0, 3).' '.substr($sentCode, 3);

    $verifyResponse = $this->post(route('login.two-factor.verify'), [
        'code' => $formattedCode,
    ]);

    $verifyResponse->assertRedirect(route('home', absolute: false));
    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($sessionIdBeforeVerify)
        ->and(session(TwoFactorChallengeService::SESSION_KEY))->toBeNull()
        ->and(TwoFactorChallenge::query()->where('user_id', $user->id)->exists())->toBeFalse()
        ->and($user->fresh()?->remember_token)->not->toBeNull();
});

test('invalid credentials fail with a generic error and do not send a verification email', function (string $username, string $password) {
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake([
        TurnstileService::SITEVERIFY_URL => Http::response([
            'success' => true,
            'action' => 'login',
            'hostname' => 'example.test',
        ]),
    ]);

    User::factory()->create([
        'username' => 'rrydrr',
        'password' => 'secret-password',
    ]);

    $this->from(route('login'))
        ->post(route('login.store'), [
            'username' => $username,
            'password' => $password,
            'cf-turnstile-response' => 'valid-turnstile-token',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'username' => __('auth.failed'),
        ]);

    $this->assertGuest();
    Mail::assertNothingSent();
    expect(TwoFactorChallenge::query()->count())->toBe(0);
})->with([
    'wrong password' => ['rrydrr', 'wrong-password'],
    'unknown username' => ['nonexistent', 'secret-password'],
]);

test('login validation rejects missing username and password', function () {
    Http::preventStrayRequests();

    $this->from(route('login'))
        ->post(route('login.store'), [])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['username', 'password', 'cf-turnstile-response']);

    Http::assertNothingSent();
});

test('failed login attempts are rate limited after 5 attempts and dispatch Lockout', function () {
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake([
        TurnstileService::SITEVERIFY_URL => Http::response([
            'success' => true,
            'action' => 'login',
            'hostname' => 'example.test',
        ]),
    ]);

    User::factory()->create([
        'username' => 'rrydrr',
        'password' => 'secret-password',
    ]);

    Event::fake([Lockout::class]);

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->from(route('login'))
            ->post(route('login.store'), [
                'username' => 'rrydrr',
                'password' => 'wrong-password',
                'cf-turnstile-response' => 'valid-turnstile-token',
            ])
            ->assertSessionHasErrors(['username' => __('auth.failed')]);
    }

    $this->from(route('login'))
        ->post(route('login.store'), [
            'username' => 'rrydrr',
            'password' => 'secret-password',
            'cf-turnstile-response' => 'valid-turnstile-token',
        ])
        ->assertSessionHasErrors('username');

    $this->assertGuest();
    Mail::assertNothingSent();
    Event::assertDispatched(Lockout::class);
});

test('excessive login requests hit the route-level rate limiter', function () {
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake([
        TurnstileService::SITEVERIFY_URL => Http::response([
            'success' => true,
            'action' => 'login',
            'hostname' => 'example.test',
        ]),
    ]);

    User::factory()->create([
        'username' => 'rrydrr',
        'password' => 'secret-password',
    ]);

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $this->post(route('login.store'), [
            'username' => 'rrydrr',
            'password' => 'wrong-password',
            'cf-turnstile-response' => 'valid-turnstile-token',
        ]);
    }

    $this->post(route('login.store'), [
        'username' => 'rrydrr',
        'password' => 'wrong-password',
        'cf-turnstile-response' => 'valid-turnstile-token',
    ])->assertTooManyRequests();
});

test('invalid verification codes increment attempts and invalidate the challenge on the fifth failure', function () {
    config()->set('inertia.ssr.enabled', false);
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake([
        TurnstileService::SITEVERIFY_URL => Http::response([
            'success' => true,
            'action' => 'login',
            'hostname' => 'example.test',
        ]),
    ]);

    $user = User::factory()->create([
        'username' => 'rrydrr',
        'password' => 'secret-password',
    ]);

    $this->post(route('login.store'), [
        'username' => 'rrydrr',
        'password' => 'secret-password',
        'cf-turnstile-response' => 'valid-turnstile-token',
    ])->assertRedirect(route('login'));

    $sentCode = '';
    Mail::assertSent(TwoFactorCodeMail::class, function (TwoFactorCodeMail $mail) use (&$sentCode): bool {
        $sentCode = $mail->code;

        return true;
    });

    $wrongCode = $sentCode === '000000' ? '111111' : '000000';

    for ($attempt = 1; $attempt <= 4; $attempt++) {
        $this->from(route('login'))
            ->post(route('login.two-factor.verify'), ['code' => $wrongCode])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['code' => 'The verification code is invalid.']);

        expect(TwoFactorChallenge::query()->where('user_id', $user->id)->value('attempts'))
            ->toBe($attempt);
    }

    $this->from(route('login'))
        ->post(route('login.two-factor.verify'), ['code' => $wrongCode])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['code' => 'Too many invalid verification attempts. Please sign in again.']);

    $this->assertGuest();
    expect(TwoFactorChallenge::query()->where('user_id', $user->id)->exists())->toBeFalse()
        ->and(session(TwoFactorChallengeService::SESSION_KEY))->toBeNull();

    $this->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('step', 'credentials'));
});

test('expired verification codes are rejected and clear the pending challenge', function () {
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake([
        TurnstileService::SITEVERIFY_URL => Http::response([
            'success' => true,
            'action' => 'login',
            'hostname' => 'example.test',
        ]),
    ]);
    $this->freezeTime();

    $user = User::factory()->create([
        'username' => 'rrydrr',
        'password' => 'secret-password',
    ]);

    $this->post(route('login.store'), [
        'username' => 'rrydrr',
        'password' => 'secret-password',
        'cf-turnstile-response' => 'valid-turnstile-token',
    ])->assertRedirect(route('login'));

    $sentCode = '';
    Mail::assertSent(TwoFactorCodeMail::class, function (TwoFactorCodeMail $mail) use (&$sentCode): bool {
        $sentCode = $mail->code;

        return true;
    });

    $this->travel(11)->minutes();

    $this->from(route('login'))
        ->post(route('login.two-factor.verify'), ['code' => $sentCode])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['code' => 'Your verification code has expired. Please sign in again.']);

    $this->assertGuest();
    expect(TwoFactorChallenge::query()->where('user_id', $user->id)->exists())->toBeFalse()
        ->and(session(TwoFactorChallengeService::SESSION_KEY))->toBeNull();
});

test('resending enforces the cooldown, rotates the code, and invalidates the previous code', function () {
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake([
        TurnstileService::SITEVERIFY_URL => Http::response([
            'success' => true,
            'action' => 'login',
            'hostname' => 'example.test',
        ]),
    ]);
    $this->freezeTime();

    $user = User::factory()->create([
        'username' => 'rrydrr',
        'password' => 'secret-password',
    ]);

    $this->post(route('login.store'), [
        'username' => 'rrydrr',
        'password' => 'secret-password',
        'cf-turnstile-response' => 'valid-turnstile-token',
    ])->assertRedirect(route('login'));

    $codes = [];
    Mail::assertSent(TwoFactorCodeMail::class, function (TwoFactorCodeMail $mail) use (&$codes): bool {
        $codes[] = $mail->code;

        return true;
    });

    $this->from(route('login'))
        ->post(route('login.two-factor.resend'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('code');

    Mail::assertSentCount(1);

    $this->travel(61)->seconds();

    $this->from(route('login'))
        ->post(route('login.two-factor.resend'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'A new verification code has been sent to your email.');

    Mail::assertSentCount(2);

    $sentMailables = Mail::sent(TwoFactorCodeMail::class);
    $firstCode = $sentMailables[0]->code;
    $secondCode = $sentMailables[1]->code;

    if ($firstCode !== $secondCode) {
        $this->from(route('login'))
            ->post(route('login.two-factor.verify'), ['code' => $firstCode])
            ->assertSessionHasErrors(['code' => 'The verification code is invalid.']);
    }

    $this->post(route('login.two-factor.verify'), ['code' => $secondCode])
        ->assertRedirect(route('home', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('excessive resend requests hit the route-level rate limiter', function () {
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake([
        TurnstileService::SITEVERIFY_URL => Http::response([
            'success' => true,
            'action' => 'login',
            'hostname' => 'example.test',
        ]),
    ]);

    User::factory()->create([
        'username' => 'rrydrr',
        'password' => 'secret-password',
    ]);

    $this->post(route('login.store'), [
        'username' => 'rrydrr',
        'password' => 'secret-password',
        'cf-turnstile-response' => 'valid-turnstile-token',
    ])->assertRedirect(route('login'));

    $this->post(route('login.two-factor.resend'));
    $this->post(route('login.two-factor.resend'));

    $this->post(route('login.two-factor.resend'))
        ->assertTooManyRequests();
});

test('canceling the two-factor challenge deletes the challenge and returns to credentials', function () {
    config()->set('inertia.ssr.enabled', false);
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake([
        TurnstileService::SITEVERIFY_URL => Http::response([
            'success' => true,
            'action' => 'login',
            'hostname' => 'example.test',
        ]),
    ]);

    $user = User::factory()->create([
        'username' => 'rrydrr',
        'password' => 'secret-password',
    ]);

    $this->post(route('login.store'), [
        'username' => 'rrydrr',
        'password' => 'secret-password',
        'cf-turnstile-response' => 'valid-turnstile-token',
    ])->assertRedirect(route('login'));

    $this->delete(route('login.two-factor.cancel'))
        ->assertRedirect(route('login'));

    expect(TwoFactorChallenge::query()->where('user_id', $user->id)->exists())->toBeFalse()
        ->and(session(TwoFactorChallengeService::SESSION_KEY))->toBeNull();

    $this->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('step', 'credentials'));
});

test('authenticated users can log out', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('two-factor code mailable renders cross-client HTML and clean plain-text parts', function () {
    $mailable = new TwoFactorCodeMail(
        code: '482910',
        expiresInMinutes: 10,
        userName: 'Jane Doe',
    );

    $mailable->assertSeeInHtml('482910');
    $mailable->assertSeeInHtml('10 minutes');
    $mailable->assertSeeInHtml('Jane Doe');
    $mailable->assertSeeInHtml('role="presentation"', false);
    $mailable->assertSeeInHtml('<!--[if mso]>', false);
    $mailable->assertSeeInHtml('name="color-scheme" content="light dark"', false);
    $mailable->assertSeeInHtml('x-apple-disable-message-reformatting', false);
    $mailable->assertDontSeeInHtml('!important', false);
    $mailable->assertDontSeeInHtml('@media', false);
    $mailable->assertDontSeeInHtml('<style', false);
    $mailable->assertDontSeeInHtml('transform', false);

    $mailable->assertSeeInText('482910');
    $mailable->assertSeeInText('10 minutes');
    $mailable->assertSeeInText('Jane Doe');
    $mailable->assertDontSeeInText('<table', false);
    $mailable->assertDontSeeInText('<div', false);

    expect($mailable->headers()->text)
        ->toHaveKey('X-Entity-Ref-ID')
        ->toHaveKey('Auto-Submitted', 'auto-generated');
});

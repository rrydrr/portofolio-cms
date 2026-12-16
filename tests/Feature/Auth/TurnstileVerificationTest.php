<?php

use App\Jobs\Auth\SendPasswordResetLinkJob;
use App\Mail\TwoFactorCodeMail;
use App\Models\TwoFactorChallenge;
use App\Models\User;
use App\Services\Auth\PasswordResetService;
use App\Services\TurnstileService;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

test('login and forgot password pages expose only the public turnstile site key', function () {
    $siteKey = (string) config('services.turnstile.key');
    $secret = (string) config('services.turnstile.secret');

    $loginResponse = $this->get(route('login'));
    $loginResponse->assertOk();
    $loginResponse->assertDontSee($secret);
    $loginResponse->assertInertia(fn (Assert $page) => $page
        ->component('auth/login')
        ->where('turnstileSiteKey', $siteKey));

    $forgotResponse = $this->get(route('password.request'));
    $forgotResponse->assertOk();
    $forgotResponse->assertDontSee($secret);
    $forgotResponse->assertInertia(fn (Assert $page) => $page
        ->component('auth/forgot-password')
        ->where('turnstileSiteKey', $siteKey));
});

test('login posts form-encoded siteverify data with client ip and proceeds on valid verification', function () {
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake([
        TurnstileService::SITEVERIFY_URL => Http::response([
            'success' => true,
            'action' => 'login',
            'hostname' => 'EXAMPLE.TEST',
        ]),
    ]);

    $user = User::factory()->create([
        'username' => 'rrydrr',
        'email' => 'rrydrr@hotmail.com',
        'password' => 'secret-password',
    ]);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
        ->post(route('login.store'), [
            'username' => 'rrydrr',
            'password' => 'secret-password',
            'cf-turnstile-response' => 'fresh-login-token',
        ])
        ->assertRedirect(route('login'));

    Http::assertSent(function (HttpClientRequest $request): bool {
        return $request->url() === TurnstileService::SITEVERIFY_URL
            && $request->method() === 'POST'
            && $request->isForm()
            && $request['secret'] === config('services.turnstile.secret')
            && $request['response'] === 'fresh-login-token'
            && $request['remoteip'] === '203.0.113.10';
    });

    Mail::assertSent(TwoFactorCodeMail::class, fn (TwoFactorCodeMail $mail): bool => $mail->hasTo($user->email));
});

test('login rejects missing or oversized turnstile tokens without calling siteverify', function (mixed $token, string $expectedMessage) {
    Mail::fake();
    Http::preventStrayRequests();

    User::factory()->create([
        'username' => 'rrydrr',
        'password' => 'secret-password',
    ]);

    $payload = [
        'username' => 'rrydrr',
        'password' => 'secret-password',
    ];

    if ($token !== null) {
        $payload['cf-turnstile-response'] = $token;
    }

    $this->from(route('login'))
        ->post(route('login.store'), $payload)
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'cf-turnstile-response' => $expectedMessage,
        ]);

    $this->assertGuest();
    Mail::assertNothingSent();
    Http::assertNothingSent();
    expect(TwoFactorChallenge::query()->count())->toBe(0);
})->with([
    'missing token' => [null, 'Please complete the security verification.'],
    'empty token' => ['', 'Please complete the security verification.'],
    'whitespace token' => ['   ', 'Please complete the security verification.'],
    'oversized token' => [str_repeat('a', TurnstileService::MAX_TOKEN_LENGTH + 1), 'The security verification response is invalid. Please try again.'],
]);

test('login rejects failed, mismatched, or errored siteverify responses before running auth logic', function (Closure $fakeResponse) {
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake([
        TurnstileService::SITEVERIFY_URL => $fakeResponse(),
    ]);

    User::factory()->create([
        'username' => 'rrydrr',
        'password' => 'secret-password',
    ]);

    $this->from(route('login'))
        ->post(route('login.store'), [
            'username' => 'rrydrr',
            'password' => 'secret-password',
            'cf-turnstile-response' => 'suspect-token',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'cf-turnstile-response' => 'Security verification failed. Please try again.',
        ]);

    $this->assertGuest();
    Mail::assertNothingSent();
    expect(TwoFactorChallenge::query()->count())->toBe(0);
})->with([
    'unsuccessful verification' => [fn () => Http::response([
        'success' => false,
        'error-codes' => ['invalid-input-response'],
    ])],
    'cross-form action replay' => [fn () => Http::response([
        'success' => true,
        'action' => 'forgot-password',
        'hostname' => 'example.test',
    ])],
    'missing action' => [fn () => Http::response([
        'success' => true,
        'hostname' => 'example.test',
    ])],
    'untrusted hostname' => [fn () => Http::response([
        'success' => true,
        'action' => 'login',
        'hostname' => 'attacker.example',
    ])],
    'non-2xx status' => [fn () => Http::response([
        'success' => true,
        'action' => 'login',
        'hostname' => 'example.test',
    ], 500)],
    'invalid non-json payload' => [fn () => Http::response('upstream error', 200, [
        'Content-Type' => 'text/plain',
    ])],
    'connection failure' => [fn () => Http::failedConnection()],
]);

test('login accepts a fresh token once and rejects a replayed token', function () {
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake([
        TurnstileService::SITEVERIFY_URL => Http::sequence()
            ->push([
                'success' => true,
                'action' => 'login',
                'hostname' => 'example.test',
            ])
            ->push([
                'success' => false,
                'error-codes' => ['timeout-or-duplicate'],
            ]),
    ]);

    User::factory()->create([
        'username' => 'rrydrr',
        'password' => 'secret-password',
    ]);

    $this->post(route('login.store'), [
        'username' => 'rrydrr',
        'password' => 'secret-password',
        'cf-turnstile-response' => 'single-use-token',
    ])->assertRedirect(route('login'));

    Mail::assertSentCount(1);

    $this->from(route('login'))
        ->post(route('login.store'), [
            'username' => 'rrydrr',
            'password' => 'secret-password',
            'cf-turnstile-response' => 'single-use-token',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'cf-turnstile-response' => 'Security verification failed. Please try again.',
        ]);

    Mail::assertSentCount(1);
});

test('forgot password verifies the forgot-password action and blocks job dispatch on failure', function () {
    Queue::fake([SendPasswordResetLinkJob::class]);
    Http::preventStrayRequests();
    Http::fake([
        TurnstileService::SITEVERIFY_URL => Http::sequence()
            ->push([
                'success' => true,
                'action' => 'login',
                'hostname' => 'example.test',
            ])
            ->push([
                'success' => true,
                'action' => 'forgot-password',
                'hostname' => 'attacker.example',
            ])
            ->push([
                'success' => true,
                'action' => 'forgot-password',
                'hostname' => 'example.test',
            ]),
    ]);

    $this->from(route('password.request'))
        ->post(route('password.email'), [
            'email' => 'rrydrr@hotmail.com',
            'cf-turnstile-response' => 'login-action-token',
        ])
        ->assertRedirect(route('password.request'))
        ->assertSessionHasErrors([
            'cf-turnstile-response' => 'Security verification failed. Please try again.',
        ]);

    $this->from(route('password.request'))
        ->post(route('password.email'), [
            'email' => 'rrydrr@hotmail.com',
            'cf-turnstile-response' => 'wrong-hostname-token',
        ])
        ->assertRedirect(route('password.request'))
        ->assertSessionHasErrors([
            'cf-turnstile-response' => 'Security verification failed. Please try again.',
        ]);

    Queue::assertNothingPushed();

    $this->from(route('password.request'))
        ->post(route('password.email'), [
            'email' => 'rrydrr@hotmail.com',
            'cf-turnstile-response' => 'valid-forgot-password-token',
        ])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('status', PasswordResetService::VAGUE_STATUS_MESSAGE);

    Queue::assertPushed(SendPasswordResetLinkJob::class, 1);
});

test('turnstile fails closed without calling siteverify when secret or hostnames are missing', function (array $configOverrides) {
    Mail::fake();
    Http::preventStrayRequests();

    config($configOverrides);

    User::factory()->create([
        'username' => 'rrydrr',
        'password' => 'secret-password',
    ]);

    $this->from(route('login'))
        ->post(route('login.store'), [
            'username' => 'rrydrr',
            'password' => 'secret-password',
            'cf-turnstile-response' => 'valid-shape-token',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'cf-turnstile-response' => 'Security verification failed. Please try again.',
        ]);

    Http::assertNothingSent();
    Mail::assertNothingSent();
})->with([
    'missing secret' => [['services.turnstile.secret' => '']],
    'empty hostnames' => [['services.turnstile.hostnames' => []]],
]);

test('production environment strips localhost and loopback hostnames from the allowlist', function () {
    Mail::fake();
    Http::preventStrayRequests();
    Http::fake([
        TurnstileService::SITEVERIFY_URL => Http::response([
            'success' => true,
            'action' => 'login',
            'hostname' => 'localhost',
        ]),
    ]);

    User::factory()->create([
        'username' => 'rrydrr',
        'password' => 'secret-password',
    ]);

    $originalEnvironment = app()->environment();
    app()->detectEnvironment(static fn (): string => 'production');

    try {
        config([
            'services.turnstile.hostnames' => ['localhost', '127.0.0.1', '::1', 'cms.rrydrr.my.id'],
        ]);

        $this->withSession(['_token' => 'test-csrf-token'])
            ->from(route('login'))
            ->post(route('login.store'), [
                '_token' => 'test-csrf-token',
                'username' => 'rrydrr',
                'password' => 'secret-password',
                'cf-turnstile-response' => 'localhost-minted-token',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'cf-turnstile-response' => 'Security verification failed. Please try again.',
            ]);

        config([
            'services.turnstile.hostnames' => ['localhost', '127.0.0.1'],
        ]);

        $this->withSession(['_token' => 'test-csrf-token'])
            ->from(route('login'))
            ->post(route('login.store'), [
                '_token' => 'test-csrf-token',
                'username' => 'rrydrr',
                'password' => 'secret-password',
                'cf-turnstile-response' => 'only-localhost-configured-token',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'cf-turnstile-response' => 'Security verification failed. Please try again.',
            ]);
    } finally {
        app()->detectEnvironment(static fn (): string => $originalEnvironment);
    }

    Http::assertSentCount(1);
    Mail::assertNothingSent();
});

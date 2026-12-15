<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to login when accessing or submitting change password', function () {
    $this->get(route('settings.password.edit'))
        ->assertRedirect(route('login'));

    $this->put(route('settings.password.update'), [
        'current_password' => 'password',
        'password' => 'new-secret-password',
        'password_confirmation' => 'new-secret-password',
    ])->assertRedirect(route('login'));
});

test('authenticated users can view the change password page with no-store headers', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('settings.password.edit'));

    $response->assertOk();
    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store');

    $response->assertInertia(fn (Assert $page) => $page
        ->component('settings/password')
        ->where('status', null));
});

test('authenticated users can update their password and revoke other active sessions', function () {
    $user = User::factory()->create([
        'password' => 'current-secret-password',
        'remember_token' => 'initial-remember-token',
    ]);

    DB::table('sessions')->insert([
        'id' => 'other-device-session',
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'OtherBrowser',
        'payload' => base64_encode('payload'),
        'last_activity' => now()->timestamp,
    ]);

    $response = $this->actingAs($user)
        ->from(route('settings.password.edit'))
        ->put(route('settings.password.update'), [
            'current_password' => 'current-secret-password',
            'password' => 'new-secret-password',
            'password_confirmation' => 'new-secret-password',
        ]);

    $response
        ->assertRedirect(route('settings.password.edit'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'Your password has been updated.');

    $this->assertAuthenticatedAs($user);

    $user->refresh();

    expect(Hash::check('new-secret-password', $user->password))->toBeTrue()
        ->and($user->remember_token)->not->toBe('initial-remember-token');

    $this->assertDatabaseMissing('sessions', [
        'id' => 'other-device-session',
        'user_id' => $user->id,
    ]);
});

test('updating password fails when the current password is incorrect', function () {
    $user = User::factory()->create([
        'password' => 'current-secret-password',
    ]);

    $response = $this->actingAs($user)
        ->from(route('settings.password.edit'))
        ->put(route('settings.password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'new-secret-password',
            'password_confirmation' => 'new-secret-password',
        ]);

    $response
        ->assertRedirect(route('settings.password.edit'))
        ->assertSessionHasErrors('current_password');

    expect(Hash::check('current-secret-password', $user->fresh()->password))->toBeTrue();
});

test('updating password fails when the new password matches the current password', function () {
    $user = User::factory()->create([
        'password' => 'current-secret-password',
    ]);

    $response = $this->actingAs($user)
        ->from(route('settings.password.edit'))
        ->put(route('settings.password.update'), [
            'current_password' => 'current-secret-password',
            'password' => 'current-secret-password',
            'password_confirmation' => 'current-secret-password',
        ]);

    $response
        ->assertRedirect(route('settings.password.edit'))
        ->assertSessionHasErrors('password');
});

test('updating password fails when the password confirmation does not match', function () {
    $user = User::factory()->create([
        'password' => 'current-secret-password',
    ]);

    $response = $this->actingAs($user)
        ->from(route('settings.password.edit'))
        ->put(route('settings.password.update'), [
            'current_password' => 'current-secret-password',
            'password' => 'new-secret-password',
            'password_confirmation' => 'different-password',
        ]);

    $response
        ->assertRedirect(route('settings.password.edit'))
        ->assertSessionHasErrors('password');

    expect(Hash::check('current-secret-password', $user->fresh()->password))->toBeTrue();
});

test('password update endpoint is rate limited', function () {
    $user = User::factory()->create([
        'password' => 'current-secret-password',
    ]);

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->actingAs($user)
            ->from(route('settings.password.edit'))
            ->put(route('settings.password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'new-secret-password',
                'password_confirmation' => 'new-secret-password',
            ])
            ->assertRedirect(route('settings.password.edit'));
    }

    $this->actingAs($user)
        ->from(route('settings.password.edit'))
        ->put(route('settings.password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'new-secret-password',
            'password_confirmation' => 'new-secret-password',
        ])
        ->assertTooManyRequests();
});

<?php

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;

test('users can authenticate using username while keeping email', function () {
    $user = User::factory()->create([
        'username' => 'johndoe',
        'email' => 'john@example.com',
        'password' => 'secret-password',
    ]);

    expect(Auth::attempt([
        'username' => 'johndoe',
        'password' => 'secret-password',
    ]))->toBeTrue();

    expect(Auth::user())
        ->not->toBeNull()
        ->id->toBe($user->id)
        ->username->toBe('johndoe')
        ->email->toBe('john@example.com');
});

test('users cannot authenticate with an invalid password for a username', function () {
    User::factory()->create([
        'username' => 'johndoe',
        'password' => 'secret-password',
    ]);

    expect(Auth::attempt([
        'username' => 'johndoe',
        'password' => 'wrong-password',
    ]))->toBeFalse();

    expect(Auth::check())->toBeFalse();
});

test('username must be unique', function () {
    User::factory()->create(['username' => 'johndoe']);

    expect(fn () => User::factory()->create(['username' => 'johndoe']))
        ->toThrow(QueryException::class);
});

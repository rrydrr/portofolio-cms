<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('home page shares sidebarOpen as true by default', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('home'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('welcome')
        ->where('sidebarOpen', true));
});

test('home page shares sidebarOpen as false when unencrypted sidebar_state cookie is false', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->withUnencryptedCookie('sidebar_state', 'false')
        ->get(route('home'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('welcome')
        ->where('sidebarOpen', false));
});

test('home page shares sidebarOpen as true when unencrypted sidebar_state cookie is true', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->withUnencryptedCookie('sidebar_state', 'true')
        ->get(route('home'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('welcome')
        ->where('sidebarOpen', true));
});

<?php

use App\Enums\SidebarGroup;
use App\Enums\SidebarItem;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('sidebar group enum builds all cms navigation groups and items', function () {
    $navigation = SidebarGroup::navigation();

    expect($navigation)->toHaveCount(4);
    expect(array_column($navigation, 'id'))->toBe([
        'overview',
        'portfolio',
        'communication',
        'settings',
    ]);

    $itemsById = [];
    foreach ($navigation as $group) {
        foreach ($group['items'] as $item) {
            $itemsById[$item['id']] = $item;
        }
    }

    expect(array_keys($itemsById))->toBe(
        array_map(fn (SidebarItem $item): string => $item->value, SidebarItem::cases()),
    );

    expect($itemsById['dashboard'])->toMatchArray([
        'id' => 'dashboard',
        'label' => 'Dashboard',
        'href' => '/',
        'icon' => 'squares-four',
        'exact' => true,
        'badge' => null,
        'disabled' => false,
    ]);

    expect($itemsById['projects'])->toMatchArray([
        'id' => 'projects',
        'label' => 'Projects',
        'href' => '/projects',
        'icon' => 'folders',
        'exact' => false,
        'badge' => null,
        'disabled' => false,
    ]);

    foreach (['experience', 'skills', 'profile', 'messages', 'social-links', 'site-settings'] as $pendingId) {
        expect($itemsById[$pendingId])->toMatchArray([
            'id' => $pendingId,
            'href' => '#',
            'badge' => 'Soon',
            'disabled' => true,
        ]);
    }
});

test('authenticated inertia responses share enum-driven sidebar navigation', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('home'));

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('welcome')
            ->has('navigation', 4)
            ->where('navigation.0.id', 'overview')
            ->where('navigation.0.items.0.id', 'dashboard')
            ->where('navigation.0.items.0.href', '/')
            ->where('navigation.0.items.0.disabled', false)
            ->where('navigation.1.id', 'portfolio')
            ->has('navigation.1.items', 4)
            ->where('navigation.2.id', 'communication')
            ->has('navigation.2.items', 2)
            ->where('navigation.3.id', 'settings')
            ->has('navigation.3.items', 1));
});

test('guest inertia responses receive an empty navigation list', function () {
    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('navigation', []));
});

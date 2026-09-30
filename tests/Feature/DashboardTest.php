<?php

declare(strict_types=1);

use App\Models\Business;
use App\Models\User;

test('guests are redirected to the login page', function (): void {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('members of a business can visit the dashboard', function (): void {
    $user = User::factory()->create();
    Business::factory()->create()->members()->attach($user);
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

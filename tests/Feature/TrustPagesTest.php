<?php

declare(strict_types=1);

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the help, privacy, terms and refund pages are open to everyone', function (string $route, string $component, string $title): void {
    $this->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->component($component))
        ->assertSee('<meta property="og:title" content="'.e($title).' - '.config('app.name').'">', false);
})->with([
    'help' => ['help', 'legal/help', 'Help & contact'],
    'privacy' => ['privacy', 'legal/privacy', 'Privacy policy'],
    'terms' => ['terms', 'legal/terms', 'Terms of service'],
    'refunds' => ['refunds', 'legal/refunds', 'Refunds & disputes'],
]);

test('every page knows where to send people for support', function (): void {
    config(['app.support_email' => 'help@stallohub.test']);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page): Assert => $page->where('support.email', 'help@stallohub.test'));

    $this->actingAs(User::factory()->create())
        ->get(route('privacy'))
        ->assertInertia(fn (Assert $page): Assert => $page->where('support.email', 'help@stallohub.test'));
});

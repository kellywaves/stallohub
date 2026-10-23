<?php

declare(strict_types=1);

use App\Models\Business;
use App\Models\Order;
use App\Models\User;

test('public pages get a description, canonical link and sharing tags, but no second title', function (): void {
    $response = $this->get(route('shops.index'))->assertOk();

    $response
        ->assertSee('<meta name="description" content="Find shops near you on the map and order straight from their Stallohub store.">', false)
        ->assertSee('<link rel="canonical" href="'.route('shops.index').'">', false)
        ->assertSee('<meta property="og:title" content="Shops near you - '.config('app.name').'">', false)
        ->assertSee('<meta property="og:site_name" content="Stallohub">', false)
        ->assertSee('<meta name="twitter:card" content="summary">', false);

    expect(mb_substr_count($response->getContent(), '<title'))->toBe(1);
});

test('a business store is shared with its own name and description', function (): void {
    $business = Business::factory()->create(['name' => 'Kofi Threads', 'description' => 'Handmade shirts from Kumasi.']);

    $this->get(route('storefront.show', $business))
        ->assertOk()
        ->assertSee('<meta property="og:title" content="Kofi Threads - '.config('app.name').'">', false)
        ->assertSee('<meta name="description" content="Handmade shirts from Kumasi.">', false);
});

test('a business store without a description still gets one', function (): void {
    $business = Business::factory()->create(['name' => 'Kofi Threads', 'description' => null]);

    $this->get(route('storefront.show', $business))
        ->assertSee('<meta name="description" content="Shop from Kofi Threads on Stallohub and pay with mobile money or card.">', false);
});

test('order links are kept out of search results', function (): void {
    $order = Order::factory()->create();

    $this->get(route('public-orders.show', $order))
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});

test('pages behind a login get no sharing tags', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertDontSee('og:title', false);
});

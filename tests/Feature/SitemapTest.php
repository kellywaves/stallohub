<?php

declare(strict_types=1);

use App\Models\Business;

test('the sitemap lists the public pages and only active stores', function (): void {
    $active = Business::factory()->create();
    $pending = Business::factory()->pending()->create();
    $suspended = Business::factory()->suspended()->create();

    $this->get(route('sitemap'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>'.route('home').'</loc>', false)
        ->assertSee('<loc>'.route('shops.index').'</loc>', false)
        ->assertSee('<loc>'.route('privacy').'</loc>', false)
        ->assertSee('<loc>'.route('storefront.show', $active).'</loc>', false)
        ->assertDontSee(route('storefront.show', $pending), false)
        ->assertDontSee(route('storefront.show', $suspended), false);
});

test('robots.txt points crawlers to the sitemap in production', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Disallow: /dashboard')
        ->assertSee('Sitemap: '.route('sitemap'));
});

test('robots.txt blocks all crawling outside production', function (): void {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Disallow: /')
        ->assertDontSee('Sitemap:');
});

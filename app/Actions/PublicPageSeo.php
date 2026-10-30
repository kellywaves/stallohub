<?php

declare(strict_types=1);

namespace App\Actions;

use RalphJSmit\Laravel\SEO\Support\SEOData;

/**
 * Search and sharing details for the public pages that aren't about one
 * business. A business's store passes its own details instead. Order links
 * and invitations are only for the person they were sent to, so they are
 * kept out of search results.
 */
final readonly class PublicPageSeo
{
    /**
     * @var array<string, array{title: string, description: string}>
     */
    private const array PAGES = [
        'home' => [
            'title' => 'Sell online from WhatsApp & Instagram',
            'description' => 'Get your own store link, take mobile money and card payments, and manage every order from one dashboard. No website needed.',
        ],
        'register' => [
            'title' => 'Open your online shop',
            'description' => 'Sign up with your phone number, add your products and get a store link to share on WhatsApp, Instagram and Facebook. Customers pay with mobile money or card.',
        ],
        'help' => [
            'title' => 'Help & contact',
            'description' => 'Questions about an order, a payment or selling on Stallohub? Find answers or contact our support team.',
        ],
        'privacy' => [
            'title' => 'Privacy policy',
            'description' => 'What personal information Stallohub collects, why, who we share it with, and the choices you have.',
        ],
        'terms' => [
            'title' => 'Terms of service',
            'description' => 'The rules for shopping and selling on Stallohub.',
        ],
        'refunds' => [
            'title' => 'Refunds & disputes',
            'description' => 'How refunds, returns and order problems are handled between shoppers, shops and Stallohub.',
        ],
        'shops.index' => [
            'title' => 'Shops near you',
            'description' => 'Find shops near you on the map and order straight from their Stallohub store.',
        ],
        'order-tracking.show' => [
            'title' => 'Track your order',
            'description' => 'Check on an order from a Stallohub shop with its tracking code.',
        ],
    ];

    /**
     * Pages only the person they were sent to needs.
     *
     * @var list<string>
     */
    private const array UNLISTED = [
        'public-orders.show',
        'public-orders.payments.callback',
        'invitations.show',
    ];

    public function handle(?string $routeName): ?SEOData
    {
        if (isset(self::PAGES[$routeName])) {
            return new SEOData(...self::PAGES[$routeName]);
        }

        if (in_array($routeName, self::UNLISTED, true)) {
            return new SEOData()->markAsNoindex();
        }

        return null;
    }
}

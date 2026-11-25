<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * Served from a route rather than public/robots.txt so the sitemap link
 * always uses the current APP_URL, and so non-production environments
 * (staging, previews) are kept out of search results entirely.
 */
final class RobotsController extends Controller
{
    /**
     * Private or per-person areas crawlers have no reason to visit.
     *
     * @var list<string>
     */
    private const array DISALLOWED = ['/dashboard', '/admin', '/settings', '/onboarding', '/o/', '/track', '/invitations/'];

    public function __invoke(): Response
    {
        $lines = app()->isProduction()
            ? ['User-agent: *', ...array_map(fn (string $path): string => "Disallow: {$path}", self::DISALLOWED), '', 'Sitemap: '.route('sitemap')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}

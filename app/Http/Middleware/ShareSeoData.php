<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Actions\PublicPageSeo;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives the root view the search and sharing tags for public pages (see
 * PublicPageSeo). A business's store passes its own with withViewData().
 */
final readonly class ShareSeoData
{
    public function __construct(private PublicPageSeo $seo)
    {
        //
    }

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        View::share('seo', $request->isMethod('GET') ? $this->seo->handle($request->route()?->getName()) : null);

        return $next($request);
    }
}

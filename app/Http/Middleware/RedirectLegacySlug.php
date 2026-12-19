<?php

namespace App\Http\Middleware;

use App\Services\SlugHistoryService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RedirectLegacySlug
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if ($response->getStatusCode() !== 404 || ! in_array($request->method(), ['GET', 'HEAD'], true)
            || ! in_array($request->route()?->getName(), ['product.show', 'category.show', 'page.show'], true)) {
            return $response;
        }
        $kind = explode('.', $request->route()->getName())[0];

        return app(SlugHistoryService::class)->redirect($kind, (string) $request->route('slug')) ?? $response;
    }
}

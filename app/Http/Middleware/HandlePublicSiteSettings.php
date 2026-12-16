<?php

namespace App\Http\Middleware;

use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HandlePublicSiteSettings
{
    public function __construct(private GeneralSettings $generalSettings, private SeoSettings $seoSettings) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->generalSettings->maintenance_mode) {
            return response('Sitemiz bakım nedeniyle geçici olarak hizmet veremiyor. Lütfen daha sonra tekrar deneyin.', 503)
                ->header('Retry-After', '3600')
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $response = $next($request);

        if (! $this->seoSettings->indexing_enabled) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}

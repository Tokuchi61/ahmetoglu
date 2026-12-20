<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response as LaravelResponse;
use Shetabit\Visitor\Agent;
use Shetabit\Visitor\Visitor;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class RecordVisit
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $start = hrtime(true);
        $response = $next($request);
        if (! config('visitor.enabled') || ! $request->isMethod('GET') || ! $response->isSuccessful()
            || ! $response instanceof LaravelResponse || ! $response->getOriginalContent() instanceof View
            || $request->user() !== null || ! $request->hasSession() || $request->ajax()
            || $request->header('DNT') === '1' || $request->header('Sec-GPC') === '1'
            || str_contains(strtolower($request->header('Sec-Purpose', '').' '.$request->header('Purpose', '')), 'prefetch')
            || blank($request->userAgent())) {
            return $response;
        }

        try {
            $agent = new Agent;
            $agent->setUserAgent($request->userAgent());
            if ($agent->isRobot()) {
                return $response;
            }
            $data = $response->getOriginalContent()->getData();
            $model = match ($request->route()?->getName()) {
                'product.show' => $data['product'] ?? null,
                'category.show' => $data['category'] ?? null,
                'page.show' => $data['page'] ?? null,
                default => null,
            };

            $visitor = new Visitor($request, config('visitor'));
            $visitor->setVisitor(null)->visit($model, [
                'visitor_hash' => hash_hmac('sha256', $request->session()->getId(), (string) config('app.key')),
                'device_type' => $agent->deviceType(),
                'response_ms' => min(4294967295, (int) round((hrtime(true) - $start) / 1e6)),
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }

        return $response;
    }
}

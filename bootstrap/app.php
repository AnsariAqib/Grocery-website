<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RecordPageView;
use App\Http\Middleware\SecurityHeaders;
use App\Models\SeoRedirect;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');

        $middleware->validateCsrfTokens(except: [
            'webhooks/delhivery/*',
        ]);

        $middleware->web(append: [
            SecurityHeaders::class,
            HandleInertiaRequests::class,
            // Counts storefront page views for the panel's Visitor Insights.
            // Appended last so it sees the finished response and can skip
            // anything that did not actually render a page.
            RecordPageView::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // SEO -> Redirects. Looked up only once a URL has already missed every
        // route, so a working page never pays for the check — and a redirect
        // can never shadow a real page.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
                return null;
            }

            try {
                return SeoRedirect::responseFor($request);
            } catch (\Throwable) {
                // Before the migration has run, or with the database down,
                // a missing page is still just a 404.
                return null;
            }
        });
    })->create();

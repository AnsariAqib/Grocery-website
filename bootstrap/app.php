<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RecordPageView;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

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
            HandleInertiaRequests::class,
            // Counts storefront page views for the panel's Visitor Insights.
            // Appended last so it sees the finished response and can skip
            // anything that did not actually render a page.
            RecordPageView::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

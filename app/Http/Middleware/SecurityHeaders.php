<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline browser hardening on every web response.
 *
 * Deliberately no Content-Security-Policy: the storefront loads Razorpay,
 * Google Fonts, Font Awesome, YouTube embeds and whatever tracking snippets
 * the admin pastes into SEO & Analytics, and a strict policy would silently
 * break one of those. These headers cost nothing and break nothing.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = $response->headers;

        // Stops the browser from guessing a type, so an uploaded file that
        // claims to be an image is never run as HTML or script.
        $headers->set('X-Content-Type-Options', 'nosniff');

        // The site may frame itself (Filament does), nobody else may — no
        // clickjacking of the checkout or the admin panel.
        $headers->set('X-Frame-Options', 'SAMEORIGIN');

        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // The store locator asks for location; nothing asks for the camera or
        // microphone, so no embedded script gets to either.
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self), interest-cohort=()');

        $headers->set('X-Permitted-Cross-Domain-Policies', 'none');

        // Only over HTTPS, and only in production: sending it from a local
        // http:// server would pin the browser to https for localhost.
        if ($request->isSecure() && app()->isProduction()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // PHP adds this itself rather than through the response object, so it
        // has to come off at the PHP level. Announcing the exact PHP version
        // only helps someone matching it against known exploits.
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }
        $headers->remove('X-Powered-By');

        return $response;
    }
}

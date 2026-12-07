<?php

namespace App\Http\Controllers\Admin;

use Filament\Auth\Http\Controllers\LogoutController as BaseLogoutController;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Filament\Facades\Filament;

class LogoutController extends BaseLogoutController
{
    public function __invoke(): LogoutResponse
    {
        Filament::auth()->logout();

        // Regenerate instead of invalidate() so logging out of /admin does
        // not wipe the separate storefront `web` guard session.
        session()->regenerate();
        session()->regenerateToken();

        return app(LogoutResponse::class);
    }
}


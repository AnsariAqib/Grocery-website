<?php

namespace App\Providers;

use App\Http\Controllers\Admin\LogoutController as AdminLogoutController;
use App\Support\MailConfig;
use Filament\Auth\Http\Controllers\LogoutController as FilamentLogoutController;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FilamentLogoutController::class, AdminLogoutController::class);
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
            config(['session.secure' => true]);
        }

        MailConfig::apply();
    }
}


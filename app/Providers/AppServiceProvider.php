<?php

namespace App\Providers;

use App\Events\OrderStatusChanged;
use App\Http\Controllers\Admin\LogoutController as AdminLogoutController;
use App\Listeners\SendOrderStatusEmailListener;
use App\Support\MailConfig;
use Filament\Auth\Http\Controllers\LogoutController as FilamentLogoutController;
use Illuminate\Support\Facades\Event;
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

        Event::listen(OrderStatusChanged::class, SendOrderStatusEmailListener::class);
    }
}


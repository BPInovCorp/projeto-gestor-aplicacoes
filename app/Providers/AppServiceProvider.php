<?php

namespace App\Providers;

use App\Models\User;
use App\Services\DeviceDetectorService;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        URL::forceScheme('https');

        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                activity('Autenticação')
                    ->causedBy($event->user)
                    ->event('login')
                    ->withProperties([
                        'ip' => request()->ip() ?? '127.0.0.1',
                        'device' => app(DeviceDetectorService::class)->detectar(request()->userAgent()),
                    ])
                    ->log('Login');
            }
        });
    }
}

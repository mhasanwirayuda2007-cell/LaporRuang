<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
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

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        if (! app()->runningInConsole()) {
            $request = request();
            $host = $request->getHost();
            $forwardedProto = strtolower((string) $request->header('X-Forwarded-Proto'));

            $isTunnelHost = str_ends_with($host, '.trycloudflare.com')
                || str_ends_with($host, '.ngrok-free.app')
                || str_ends_with($host, '.ngrok-free.dev')
                || str_ends_with($host, '.ngrok.io')
                || str_ends_with($host, '.lhr.life')
                || str_ends_with($host, '.localhost.run')
                || str_ends_with($host, '.devtunnels.ms')
                || str_ends_with($host, '.loca.lt');

            if ($forwardedProto === 'https' || $request->isSecure() || $isTunnelHost) {
                URL::forceScheme('https');
            }
        }
    }
}

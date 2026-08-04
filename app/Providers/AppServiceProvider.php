<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\RateLimiter;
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

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            /** @var Request $request */
            $request = $this->app->make('request');
            $configuredPath = trim((string) parse_url((string) config('app.url'), PHP_URL_PATH), '/');

            $esAccesoSubdirectorioIp = $configuredPath !== ''
                && str_starts_with($request->getRequestUri(), '/'.$configuredPath);

            if ($esAccesoSubdirectorioIp) {
                $origin = $request->getSchemeAndHttpHost().'/'.$configuredPath;
                URL::forceRootUrl($origin);
                URL::useAssetOrigin($origin.'/public');
                Config::set('session.path', '/'.$configuredPath);
            }
        }

        RateLimiter::for('boletas-api', function (Request $request): Limit {
            $clientId = (string) $request->attributes->get('api_client_id', 'anon');
            $ip = (string) $request->ip();
            $key = $clientId . '|' . $ip;

            return Limit::perMinute((int) env('BOLETAS_API_RATE_LIMIT_PER_MIN', 30))->by($key);
        });
    }
}

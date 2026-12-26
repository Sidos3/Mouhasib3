<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Par compte et par adresse IP : des collègues sur le même réseau ne se bloquent pas entre eux.
        RateLimiter::for('auth', function (Request $request) {
            $identifiant = $request->input('username') ?: $request->input('email');
            $compte = is_string($identifiant) ? Str::lower($identifiant) : '';
            $refus = fn (Request $request, array $headers) => back()
                ->withInput($request->only('username', 'email'))
                ->with('error', __('auth.throttle', ['seconds' => $headers['Retry-After'] ?? 60]));

            return [
                Limit::perMinute(10)->by('compte:'.$compte.'|'.$request->ip())->response($refus),
                Limit::perMinute(100)->by('ip:'.$request->ip())->response($refus),
            ];
        });

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}

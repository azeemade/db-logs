<?php

namespace Azeemade\DbLogs\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Azeemade\DbLogs\Console\Commands\PruneLogsCommand;
use Azeemade\DbLogs\Http\Middleware\CaptureInboundTraffic;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\Facades\Event;
use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Http\Client\Events\ResponseReceived;
use Illuminate\Http\Client\Events\ConnectionFailed;
use Azeemade\DbLogs\Listeners\LogHttpClientEvents;
use Illuminate\Support\Facades\Route;
use Azeemade\DbLogs\Http\Middleware\Authorize;

class DbLogsServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/db-logs.php', 'db-logs');

        $this->app->singleton('db-logs.encryptor', function ($app) {
            return new \Azeemade\DbLogs\Services\LogEncryptor();
        });
    }

    public function boot()
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../../config/db-logs.php' => config_path('db-logs.php'),
            ], 'db-logs-config');

            $this->publishes([
                __DIR__ . '/../../database/migrations' => database_path('migrations'),
            ], 'db-logs-migrations');

            $this->commands([
                PruneLogsCommand::class,
                \Azeemade\DbLogs\Console\Commands\InstallCommand::class,
            ]);

            // Scheduling
            $this->app->booted(function () {
                $schedule = $this->app->make(Schedule::class);
                $schedule->command('db-logs:prune')->daily();
            });
        }

        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');
        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'db-logs');

        // Register Middleware
        $kernel = $this->app->make(Kernel::class);
        //$kernel->pushMiddleware(CaptureInboundTraffic::class); // User might prefer manual registering, but let's push it globally if enabled. 
        // Better to not push globally automatically to avoid surprises, documentation should say how to add it. 
        // However, for a "package that captures all requests", usually it is auto-registered. 
        // Let's prepend it to the global middleware stack so it catches everything.
        if (config('db-logs.enabled', true)) {
            $kernel->prependMiddlewareToGroup('web', CaptureInboundTraffic::class);
            $kernel->prependMiddlewareToGroup('api', CaptureInboundTraffic::class);
        }

        // Register Event Listeners for HTTP Client
        if (config('db-logs.outbound.enabled', true)) {
            Event::listen(RequestSending::class, [LogHttpClientEvents::class, 'handleRequestSending']);
            Event::listen(ResponseReceived::class, [LogHttpClientEvents::class, 'handleResponseReceived']);
            Event::listen(ConnectionFailed::class, [LogHttpClientEvents::class, 'handleConnectionFailed']);
        }

        // Dashboard Routes
        $this->registerRoutes();
    }

    protected function registerRoutes()
    {
        Route::group([
            'prefix' => config('db-logs.dashboard.path'),
            'namespace' => 'Azeemade\DbLogs\Http\Controllers',
            'middleware' => array_merge((array) config('db-logs.dashboard.middleware'), [Authorize::class]),
        ], function () {
            $this->loadRoutesFrom(__DIR__ . '/../../routes/web.php');
        });

        Route::group([
            'prefix' => config('db-logs.dashboard.path') . '/api',
            'namespace' => 'Azeemade\DbLogs\Http\Controllers',
            'middleware' => ['api'],
        ], function () {
            $this->loadRoutesFrom(__DIR__ . '/../../routes/api.php');
        });
    }
}

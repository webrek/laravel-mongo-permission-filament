<?php

namespace Webrek\MongoPermissionFilament;

use Illuminate\Support\ServiceProvider;

class MongoPermissionFilamentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/mongo-permission-filament.php', 'mongo-permission-filament');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/mongo-permission-filament.php' => config_path('mongo-permission-filament.php'),
            ], 'mongo-permission-filament-config');
        }
    }
}

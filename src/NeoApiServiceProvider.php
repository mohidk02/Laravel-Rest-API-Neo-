<?php

namespace NeoApi;

use Illuminate\Support\ServiceProvider;
use NeoApi\Console\Commands\MakeNeoAction;
use NeoApi\Console\Commands\MakeNeoController;
use NeoApi\Console\Commands\MakeNeoTest;

class NeoApiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/neo-api.php', 'neo-api');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'neo');

        if ($this->app->runningInConsole()) {
            $this->commands([
                MakeNeoController::class,
                MakeNeoAction::class,
                MakeNeoTest::class,
            ]);

            $this->publishes([
                __DIR__ . '/../config/neo-api.php' => config_path('neo-api.php'),
            ], 'neo-api-config');

            $this->publishes([
                __DIR__ . '/../stubs' => base_path('stubs'),
            ], 'neo-api-stubs');

            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/neo'),
            ], 'neo-api-views');

            $this->publishes([
                __DIR__ . '/Http/Controllers/NeoController.php' => app_path('Http/Controllers/NeoController.php'),
                __DIR__ . '/Http/Controllers/NeoDocumentationController.php' => app_path('Http/Controllers/NeoDocumentationController.php'),
                __DIR__ . '/Http/Services/NeoService.php' => app_path('Http/Services/NeoService.php'),
                __DIR__ . '/Http/Validators/NeoValidator.php' => app_path('Http/Validators/NeoValidator.php'),
                __DIR__ . '/Http/Actions/NeoAction.php' => app_path('Http/Actions/NeoAction.php'),
                __DIR__ . '/Http/NeoRoutes.php' => app_path('Http/NeoRoutes.php'),
                __DIR__ . '/Http/Pipes/SearchContext.php' => app_path('Http/Pipes/SearchContext.php'),
                __DIR__ . '/Http/Pipes/Select.php' => app_path('Http/Pipes/Select.php'),
                __DIR__ . '/Http/Pipes/Includes.php' => app_path('Http/Pipes/Includes.php'),
                __DIR__ . '/Http/Pipes/Filter.php' => app_path('Http/Pipes/Filter.php'),
                __DIR__ . '/Http/Pipes/Sort.php' => app_path('Http/Pipes/Sort.php'),
                __DIR__ . '/Http/Pipes/Scope.php' => app_path('Http/Pipes/Scope.php'),
            ], 'neo-api-core');
        }
    }
}

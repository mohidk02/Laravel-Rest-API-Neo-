<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Documentation Route
    |--------------------------------------------------------------------------
    |
    | Enable or disable the documentation route. When enabled, the documentation
    | will be available at /documentation by default.
    |
    */
    'documentation' => [
        'enabled' => true,
        'route' => '/documentation',
        'middleware' => ['web'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Default API Version
    |--------------------------------------------------------------------------
    |
    | The default API version to use when scaffolding new controllers.
    |
    */
    'default_version' => 1,

    /*
    |--------------------------------------------------------------------------
    | Route Middleware
    |--------------------------------------------------------------------------
    |
    | The middleware to apply to versioned API routes.
    |
    */
    'route_middleware' => ['api', 'auth:sanctum'],
];

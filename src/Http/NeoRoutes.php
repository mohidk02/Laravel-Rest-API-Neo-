<?php

namespace NeoApi\Http;

use Illuminate\Support\Facades\Route;

class NeoRoutes
{
    public static function resource(string $name, string $controller, ?string $as = null): void
    {
        $version = null;

        if (preg_match('/\\\\(V\d+)\\\\/', $controller, $matches)) {
            $version = strtolower($matches[1]);
        }

        $route_name = $as ?? ($version ? "{$version}.{$name}" : $name);

        Route::post("{$name}/search", [$controller, 'search'])->name("{$route_name}.search");
        Route::post("{$name}/actions/{action}", [$controller, 'action'])->name("{$route_name}.action");
        Route::apiResource($name, $controller)->names($route_name);
    }
}

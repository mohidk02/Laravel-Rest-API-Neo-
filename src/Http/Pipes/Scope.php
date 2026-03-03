<?php

namespace NeoApi\Http\Pipes;

use Closure;

class Scope
{
    public function handle(SearchContext $context, Closure $next): mixed
    {
        $scopes = $context->payload['scopes'] ?? [];

        if (empty($scopes) || empty($context->allowed_scopes)) {
            return $next($context);
        }

        foreach ((array) $scopes as $scope) {
            $scope_name = is_array($scope) ? ($scope['name'] ?? null) : $scope;
            $scope_params = is_array($scope) ? ($scope['params'] ?? []) : [];

            if (! $scope_name) {
                continue;
            }

            if (! in_array($scope_name, $context->allowed_scopes)) {
                $context->addError('scopes', "Scope '{$scope_name}' is not allowed. Allowed: " . implode(', ', $context->allowed_scopes));

                continue;
            }

            $scope_method = 'scope' . str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $scope_name)));

            if (! method_exists($context->query->getModel(), $scope_method)) {
                $context->addError('scopes', "Scope '{$scope_name}' does not exist on model.");

                continue;
            }

            if (! empty($scope_params)) {
                $context->query->$scope_name(...(array) $scope_params);
            } else {
                $context->query->$scope_name();
            }
        }

        return $next($context);
    }
}

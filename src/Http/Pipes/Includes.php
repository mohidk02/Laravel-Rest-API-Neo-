<?php

namespace NeoApi\Http\Pipes;

use Closure;
use Illuminate\Database\Eloquent\Relations\Relation;

class Includes
{
    public function handle(SearchContext $context, Closure $next): mixed
    {
        $includes = $context->payload['include'] ?? [];

        if (empty($includes)) {
            return $next($context);
        }

        $includes = (array) $includes;
        $validated_includes = [];
        $model = $context->query->getModel();

        $allows_all = in_array('*', $context->allowed_includes);

        foreach ($includes as $include) {
            $base_relation = explode('.', $include)[0];

            if (! $this->isValidRelation($model, $base_relation)) {
                $context->addError('include', "'{$base_relation}' is not a valid relation.");

                continue;
            }

            if ($allows_all) {
                $validated_includes[] = $include;
            } else {
                if (! in_array($base_relation, $context->allowed_includes) && ! in_array($include, $context->allowed_includes)) {
                    $context->addError('include', "Include '{$include}' is not allowed. Allowed: " . implode(', ', $context->allowed_includes));

                    continue;
                }

                $validated_includes[] = $include;
            }
        }

        if (! empty($validated_includes)) {
            $context->query->with($validated_includes);
        }

        return $next($context);
    }

    protected function isValidRelation($model, string $relation): bool
    {
        if (! method_exists($model, $relation)) {
            return false;
        }

        try {
            $relation_instance = $model->$relation();

            return $relation_instance instanceof Relation;
        } catch (\Throwable) {
            return false;
        }
    }
}

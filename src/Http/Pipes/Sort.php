<?php

namespace NeoApi\Http\Pipes;

use Closure;

class Sort
{
    public function handle(SearchContext $context, Closure $next): mixed
    {
        $sorts = $context->payload['sort'] ?? [];

        if (empty($sorts)) {
            return $next($context);
        }

        $allows_all = in_array('*', $context->allowed_sorts);

        foreach ((array) $sorts as $sort) {
            $field = $sort['field'] ?? null;
            $direction = strtolower($sort['direction'] ?? 'asc');

            if (! $field) {
                continue;
            }

            if (! in_array($direction, ['asc', 'desc'])) {
                $context->addError('sort', "Invalid sort direction '{$direction}'. Use 'asc' or 'desc'.");

                continue;
            }

            if (! in_array($field, $context->table_columns)) {
                $context->addError('sort', "Field '{$field}' does not exist in table.");

                continue;
            }

            if (! $allows_all && ! in_array($field, $context->allowed_sorts)) {
                $context->addError('sort', "Sorting by '{$field}' is not allowed. Allowed: " . implode(', ', $context->allowed_sorts));

                continue;
            }

            $context->query->orderBy($field, $direction);
        }

        return $next($context);
    }
}

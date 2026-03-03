<?php

namespace NeoApi\Http\Pipes;

use Closure;

class Select
{
    public function handle(SearchContext $context, Closure $next): mixed
    {
        $select = $context->payload['select'] ?? [];

        if (empty($select)) {
            return $next($context);
        }

        $context->select_fields = array_map(fn ($field) => trim($field), (array) $select);
        $db_fields = array_filter($context->select_fields, fn ($field) => in_array($field, $context->table_columns));

        if (! empty($db_fields)) {
            $context->query->select(array_values($db_fields));
        }

        return $next($context);
    }
}

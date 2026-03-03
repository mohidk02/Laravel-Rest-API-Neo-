<?php

namespace NeoApi\Http\Pipes;

use Closure;
use Illuminate\Database\Eloquent\Relations\Relation;

class Filter
{
    protected array $operators = ['=', '!=', '<', '>', '<=', '>=', 'like', 'not like', 'ilike', 'in', 'not in', 'between', 'is null', 'is not null'];

    protected bool $allows_all = false;

    public function handle(SearchContext $context, Closure $next): mixed
    {
        $filters = $context->payload['filters'] ?? [];

        if (empty($filters)) {
            return $next($context);
        }

        $this->allows_all = in_array('*', $context->allowed_filters);

        foreach ($filters as $filter) {
            $this->applyFilter($context, $filter);
        }

        return $next($context);
    }

    protected function applyFilter(SearchContext $context, array $filter): void
    {
        $field = $filter['field'] ?? null;
        $operator = strtolower($filter['operator'] ?? '=');
        $value = $filter['value'] ?? null;
        $relation = $filter['relation'] ?? null;

        if (! $field) {
            return;
        }

        if (! in_array($operator, $this->operators)) {
            $context->addError('filters', "Invalid operator '{$operator}'. Allowed: " . implode(', ', $this->operators));

            return;
        }

        if (! $this->validateOperatorValue($context, $operator, $value)) {
            return;
        }

        if ($relation) {
            if (! $this->isValidRelation($context->query->getModel(), $relation)) {
                $context->addError('filters', "'{$relation}' is not a valid relation.");

                return;
            }

            $context->query->whereHas($relation, fn ($q) => $this->applyCondition($q, $field, $operator, $value));

            return;
        }

        if (! in_array($field, $context->table_columns)) {
            $context->addError('filters', "Field '{$field}' does not exist in table.");

            return;
        }

        if (! $this->allows_all && ! in_array($field, $context->allowed_filters)) {
            $context->addError('filters', "Filtering by '{$field}' is not allowed. Allowed: " . implode(', ', $context->allowed_filters));

            return;
        }

        $this->applyCondition($context->query, $field, $operator, $value);
    }

    protected function validateOperatorValue(SearchContext $context, string $operator, mixed $value): bool
    {
        if (in_array($operator, ['is null', 'is not null'])) {
            return true;
        }

        if (in_array($operator, ['in', 'not in'])) {
            if (! is_array($value)) {
                $context->addError('filters', "Operator '{$operator}' requires an array value.");

                return false;
            }

            return true;
        }

        if ($operator === 'between') {
            if (! is_array($value) || count($value) !== 2) {
                $context->addError('filters', "Operator 'between' requires an array with exactly 2 values.");

                return false;
            }

            return true;
        }

        return true;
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

    protected function applyCondition($query, string $field, string $operator, mixed $value): void
    {
        match ($operator) {
            'in' => $query->whereIn($field, $value),
            'not in' => $query->whereNotIn($field, $value),
            'between' => $query->whereBetween($field, $value),
            'is null' => $query->whereNull($field),
            'is not null' => $query->whereNotNull($field),
            'like', 'not like', 'ilike' => $query->where($field, $operator, "%{$value}%"),
            default => $query->where($field, $operator, $value),
        };
    }
}

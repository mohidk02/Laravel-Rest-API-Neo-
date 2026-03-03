<?php

namespace NeoApi\Http\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

abstract class NeoService
{
    protected ?string $model = null;

    public function find(int $id): Model
    {
        return $this->model::findOrFail($id);
    }

    public function create(array $attributes, array $relations = []): Model
    {
        return DB::transaction(function () use ($attributes, $relations) {
            $model = $this->model::create($attributes);

            $this->handleRelations($model, $relations);

            return $model->fresh();
        });
    }

    public function update(int $id, array $attributes, array $relations = []): Model
    {
        return DB::transaction(function () use ($id, $attributes, $relations) {
            $model = $this->model::findOrFail($id);
            $model->update($attributes);

            $this->handleRelations($model, $relations);

            return $model->fresh();
        });
    }

    public function delete(int $id): bool
    {
        $model = $this->model::findOrFail($id);

        return $model->delete();
    }

    public function handleRelations(Model $model, array $relations, ?Model $parent = null): void
    {
        foreach ($relations as $relation) {
            $relation_name = $relation['name'];
            $operation = $relation['operation'] ?? 'attach';
            $ids = $relation['ids'] ?? [];
            $pivot = $relation['pivot'] ?? [];
            $attributes = $relation['attributes'] ?? [];
            $nested_relations = $relation['relations'] ?? [];

            if ($parent && ! empty($pivot)) {
                $pivot = $this->injectParentId($pivot, $parent, $ids);
            }

            match ($operation) {
                'attach' => $this->attachRelation($model, $relation_name, $ids, $pivot, $parent),
                'detach' => $this->detachRelation($model, $relation_name, $ids),
                'sync' => $this->syncRelation($model, $relation_name, $ids, $pivot),
                'toggle' => $this->toggleRelation($model, $relation_name, $ids, $pivot),
                'create' => $this->createRelation($model, $relation_name, $attributes, $nested_relations, $pivot),
                'update' => $this->updateRelation($model, $relation_name, $ids, $attributes),
                default => throw new InvalidArgumentException("Unsupported relation operation: {$operation}"),
            };
        }
    }

    protected function injectParentId(array $pivot, Model $parent, array $ids): array
    {
        $foreign_key = $parent->getForeignKey();

        if ($this->isArrayOfObjects($pivot)) {
            foreach ($pivot as $index => $pivot_data) {
                $pivot[$index][$foreign_key] = $parent->id;
            }

            return $pivot;
        }

        $first_key = array_key_first($pivot);
        $is_individual = is_int($first_key) || (is_string($first_key) && ctype_digit($first_key));

        if ($is_individual) {
            foreach ($pivot as $id => $pivot_data) {
                $pivot[$id][$foreign_key] = $parent->id;
            }
        } else {
            $pivot[$foreign_key] = $parent->id;
        }

        return $pivot;
    }

    protected function attachRelation(Model $model, string $relation, array $ids, array $pivot = [], ?Model $parent = null): void
    {
        $relation_instance = $model->$relation();

        if ($relation_instance instanceof \Illuminate\Database\Eloquent\Relations\HasMany) {
            $records = $this->isArrayOfObjects($pivot) ? $pivot : [$pivot];

            if ($parent) {
                $foreign_key = $parent->getForeignKey();
                $records = array_map(fn ($record) => array_merge($record, [$foreign_key => $parent->id]), $records);
            }

            $relation_instance->createMany($records);

            return;
        }

        if (empty($pivot)) {
            $relation_instance->attach($ids);

            return;
        }

        if ($this->isArrayOfObjects($pivot)) {
            foreach ($pivot as $pivot_data) {
                $relation_instance->attach($ids, $pivot_data);
            }

            return;
        }

        $sync_data = $this->buildPivotData($ids, $pivot);
        $relation_instance->attach($sync_data);
    }

    protected function isArrayOfObjects(array $array): bool
    {
        if (empty($array)) {
            return false;
        }

        $first = reset($array);

        return is_array($first);
    }

    protected function detachRelation(Model $model, string $relation, array $ids): void
    {
        if (empty($ids)) {
            $model->$relation()->detach();
        } else {
            $model->$relation()->detach($ids);
        }
    }

    protected function syncRelation(Model $model, string $relation, array $ids, array $pivot = []): void
    {
        if (empty($pivot)) {
            $model->$relation()->sync($ids);
        } else {
            $sync_data = $this->buildPivotData($ids, $pivot);
            $model->$relation()->sync($sync_data);
        }
    }

    protected function toggleRelation(Model $model, string $relation, array $ids, array $pivot = []): void
    {
        if (empty($pivot)) {
            $model->$relation()->toggle($ids);
        } else {
            $sync_data = $this->buildPivotData($ids, $pivot);
            $model->$relation()->toggle($sync_data);
        }
    }

    protected function createRelation(Model $model, string $relation, array $attributes, array $nested_relations = [], array $pivot = []): Model
    {
        $relation_instance = $model->$relation();

        if ($relation_instance instanceof \Illuminate\Database\Eloquent\Relations\BelongsToMany && ! empty($pivot)) {
            $related_model_class = get_class($relation_instance->getRelated());
            $related_model = $related_model_class::create($attributes);

            if ($this->isArrayOfObjects($pivot)) {
                foreach ($pivot as $pivot_data) {
                    $relation_instance->attach($related_model->id, $pivot_data);
                }
            } else {
                $relation_instance->attach($related_model->id, $pivot);
            }

            if (! empty($nested_relations)) {
                $this->handleRelations($related_model, $nested_relations, $model);
            }

            return $related_model;
        }

        $related_model = $relation_instance->create($attributes);

        if (! empty($nested_relations)) {
            $this->handleRelations($related_model, $nested_relations, $model);
        }

        return $related_model;
    }

    protected function updateRelation(Model $model, string $relation, array $ids, array $attributes): void
    {
        $model->$relation()->whereIn('id', $ids)->update($attributes);
    }

    protected function buildPivotData(array $ids, array $pivot): array
    {
        $first_key = array_key_first($pivot);
        $has_individual_pivot = is_int($first_key) || (is_string($first_key) && ctype_digit($first_key));

        if ($has_individual_pivot && isset($pivot[$ids[0]])) {
            return $pivot;
        }

        $sync_data = [];
        foreach ($ids as $id) {
            $sync_data[$id] = $pivot;
        }

        return $sync_data;
    }
}

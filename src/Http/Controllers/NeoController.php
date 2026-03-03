<?php

namespace NeoApi\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Pipeline;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use NeoApi\Http\Pipes\Filter;
use NeoApi\Http\Pipes\Includes;
use NeoApi\Http\Pipes\Scope;
use NeoApi\Http\Pipes\SearchContext;
use NeoApi\Http\Pipes\Select;
use NeoApi\Http\Pipes\Sort;
use NeoApi\Http\Services\NeoService;
use NeoApi\Http\Validators\NeoValidator;

abstract class NeoController extends Controller
{
    use AuthorizesRequests, ValidatesRequests;

    protected ?string $model = null;

    protected ?string $resource = null;

    protected ?string $validator = null;

    protected NeoService $service;

    public function __construct(NeoService $service)
    {
        $this->service = $service;
    }

    protected function includes(): array
    {
        return [];
    }

    protected function allowedIncludes(): array
    {
        return ['*'];
    }

    protected function allowedSorts(): array
    {
        return ['*'];
    }

    protected function allowedFilters(): array
    {
        return ['*'];
    }

    protected function allowedScopes(): array
    {
        return [];
    }

    protected function actions(): array
    {
        return [];
    }

    protected function validator(): NeoValidator
    {
        return app($this->validator);
    }

    public function index(Request $request)
    {
        $query = $this->model::query();

        $select_fields = $this->parseSelect($request);

        if (! empty($select_fields)) {
            $table_columns = $this->getTableColumns();
            $db_fields = array_filter($select_fields, fn ($field) => in_array($field, $table_columns));

            if (! empty($db_fields)) {
                $query->select(array_values($db_fields));
            }
        }

        $query->with($this->includes());

        $results = $query->paginate($request->query('per_page', 15));

        if (! empty($select_fields)) {
            return $this->filteredCollection($results, $select_fields);
        }

        return $this->resource::collection($results);
    }

    public function search(Request $request): JsonResponse
    {
        $payload = $request->all();
        $table_columns = $this->getTableColumns();

        $context = new SearchContext(
            query: $this->model::query(),
            payload: $payload,
            resource: $this->resource,
            table_columns: $table_columns,
            allowed_includes: $this->allowedIncludes(),
            allowed_sorts: $this->allowedSorts(),
            allowed_filters: $this->allowedFilters(),
            allowed_scopes: $this->allowedScopes(),
        );

        $context = Pipeline::send($context)
            ->through($this->searchPipes())
            ->thenReturn();

        if ($context->hasErrors()) {
            return response()->json([
                'message' => 'Invalid search parameters.',
                'errors' => $context->errors,
            ], 422);
        }

        $per_page = $payload['per_page'] ?? 15;
        $results = $context->query->paginate($per_page);

        if (! empty($context->select_fields)) {
            return $this->filteredCollection($results, $context->select_fields);
        }

        return $this->resource::collection($results)->response();
    }

    protected function searchPipes(): array
    {
        return [
            Select::class,
            Includes::class,
            Filter::class,
            Sort::class,
            Scope::class,
        ];
    }

    protected function getTableColumns(): array
    {
        $model = new $this->model;

        return Schema::getColumnListing($model->getTable());
    }

    protected function parseSelect(Request $request): array
    {
        $select = $request->query('select');

        if (empty($select)) {
            return [];
        }

        return Str::of($select)->explode(',')->map(fn ($field) => Str::trim($field))->all();
    }

    protected function filteredCollection($results, array $fields)
    {
        $resource_class = $this->resource;

        $filtered = $results->map(function ($model) use ($resource_class, $fields) {
            $resource = new $resource_class($model);

            return array_intersect_key($resource->resolve(), array_flip($fields));
        });

        if ($results instanceof \Illuminate\Pagination\LengthAwarePaginator) {
            return response()->json([
                'data' => $filtered->values(),
                'meta' => [
                    'current_page' => $results->currentPage(),
                    'last_page' => $results->lastPage(),
                    'per_page' => $results->perPage(),
                    'total' => $results->total(),
                ],
            ]);
        }

        return response()->json(['data' => $filtered->values()]);
    }

    public function store(Request $request)
    {
        $validated = $this->validate($request, $this->validator()->storeRules(), $this->validator()->storeMessages());
        $relations = $request->input('relations', []);

        $this->authorize('create', $this->model);

        $this->beforeStore($request, $validated, $relations);

        $model = $this->service->create($validated, $relations);

        $this->afterStore($request, $model, $relations);

        $relation_names = array_column($relations, 'name');
        $load_relations = array_unique(array_merge($this->includes(), $relation_names));

        return (new $this->resource($model->load($load_relations)))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): JsonResource
    {
        $model = $this->service->find($id);

        $this->authorize('view', $model);

        $this->beforeShow($model);

        $this->afterShow($model);

        return new $this->resource($model->load($this->includes()));
    }

    public function update(Request $request, int $id): JsonResource
    {
        $validated = $this->validate($request, $this->validator()->updateRules(), $this->validator()->updateMessages());
        $relations = $request->input('relations', []);

        $model = $this->service->find($id);

        $this->authorize('update', $model);

        $this->beforeUpdate($request, $model, $validated, $relations);

        $model = $this->service->update($id, $validated, $relations);

        $this->afterUpdate($request, $model, $relations);

        $relation_names = array_column($relations, 'name');
        $load_relations = array_unique(array_merge($this->includes(), $relation_names));

        return new $this->resource($model->load($load_relations));
    }

    public function destroy(int $id): JsonResponse
    {
        $model = $this->service->find($id);

        $this->authorize('delete', $model);

        $this->beforeDestroy($model);

        $this->service->delete($id);

        $this->afterDestroy($model);

        return response()->json([
            'message' => class_basename($this->model) . ' deleted successfully.',
        ]);
    }

    public function action(Request $request, string $action): JsonResponse
    {
        $actions = $this->actions();

        if (! isset($actions[$action])) {
            return response()->json([
                'response' => 'error',
                'message' => "Action '{$action}' not found.",
                'available_actions' => array_keys($actions),
            ], 404);
        }

        $action_class = $actions[$action];
        $action_instance = app($action_class);

        if (! empty($action_instance->rules())) {
            $this->validate($request, $action_instance->rules(), $action_instance->messages());
        }

        return $action_instance->handle($request);
    }

    protected function beforeStore(Request $request, array &$validated, array &$relations): void {}

    protected function afterStore(Request $request, $model, array $relations): void {}

    protected function beforeShow($model): void {}

    protected function afterShow($model): void {}

    protected function beforeUpdate(Request $request, $model, array &$validated, array &$relations): void {}

    protected function afterUpdate(Request $request, $model, array $relations): void {}

    protected function beforeDestroy($model): void {}

    protected function afterDestroy($model): void {}
}

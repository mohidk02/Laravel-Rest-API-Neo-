<?php

namespace NeoApi\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;
use ReflectionClass;

class NeoDocumentationController extends Controller
{
    public function index(Request $request): View
    {
        $versions = $this->discoverVersionedControllers();
        $available_versions = array_keys($versions);

        $selected_version = $request->query('version', $available_versions[0] ?? 'v1');
        $controllers = $versions[$selected_version] ?? [];

        $selected_model = $request->query('model', $controllers[0]['model'] ?? null);

        $documentation = null;
        $selected_controller = null;

        if ($selected_model) {
            $selected_controller = collect($controllers)->firstWhere('model', $selected_model);

            if ($selected_controller) {
                $documentation = $this->getDocumentationData($selected_controller['class'], $selected_version);
            }
        }

        return view('neo::documentation-hub', [
            'versions' => $available_versions,
            'selected_version' => $selected_version,
            'controllers' => $controllers,
            'selected_model' => $selected_model,
            'documentation' => $documentation,
        ]);
    }

    protected function discoverVersionedControllers(): array
    {
        $versions = [];
        $controller_path = app_path('Http/Controllers');

        $files = File::allFiles($controller_path);

        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $class_name = $this->getClassNameFromFile($file->getPathname());

            if (! $class_name || ! class_exists($class_name)) {
                continue;
            }

            try {
                $reflection = new ReflectionClass($class_name);

                if ($reflection->isAbstract()) {
                    continue;
                }

                $base_controller = 'App\\Http\\Controllers\\NeoController';
                if (! $reflection->isSubclassOf($base_controller)) {
                    continue;
                }

                $instance = app($class_name);

                if (! property_exists($instance, 'model') || ! $this->getProtectedProperty($instance, 'model')) {
                    continue;
                }

                $model_class = $this->getProtectedProperty($instance, 'model');
                $model_name = class_basename($model_class);

                $version = $this->extractVersionFromNamespace($class_name);

                if (! isset($versions[$version])) {
                    $versions[$version] = [];
                }

                $versions[$version][] = [
                    'class' => $class_name,
                    'name' => class_basename($class_name),
                    'model' => $model_name,
                    'table' => Str::snake(Str::plural($model_name)),
                    'version' => $version,
                ];
            } catch (\Throwable $e) {
                continue;
            }
        }

        uksort($versions, fn ($a, $b) => version_compare($a, $b));

        foreach ($versions as $version => $controllers) {
            usort($controllers, fn ($a, $b) => strcmp($a['model'], $b['model']));
            $versions[$version] = $controllers;
        }

        return $versions;
    }

    protected function extractVersionFromNamespace(string $class_name): string
    {
        if (preg_match('/\\\\(V\d+)\\\\/', $class_name, $matches)) {
            return Str::lower($matches[1]);
        }

        return 'v1';
    }

    protected function getClassNameFromFile(string $path): ?string
    {
        $contents = file_get_contents($path);
        $namespace = null;
        $class = null;

        if (preg_match('/namespace\s+([^;]+);/', $contents, $matches)) {
            $namespace = $matches[1];
        }

        if (preg_match('/class\s+(\w+)/', $contents, $matches)) {
            $class = $matches[1];
        }

        if ($namespace && $class) {
            return $namespace . '\\' . $class;
        }

        return null;
    }

    protected function getProtectedProperty(object $instance, string $property): mixed
    {
        $reflection = new ReflectionClass($instance);
        $prop = $reflection->getProperty($property);
        $prop->setAccessible(true);

        return $prop->getValue($instance);
    }

    protected function getDocumentationData(string $controller_class, string $version = 'v1'): array
    {
        $instance = app($controller_class);

        $model_class = $this->getProtectedProperty($instance, 'model');
        $model_name = class_basename($model_class);
        $table_name = Str::snake(Str::plural($model_name));
        $base_url = rtrim(config('app.url'), '/') . "/api/{$version}/{$table_name}";

        $validator = $this->getProtectedProperty($instance, 'validator');
        $validator_instance = app($validator);

        $store_rules = $validator_instance->storeRules();
        $update_rules = $validator_instance->updateRules();

        $endpoints = [
            ['method' => 'GET', 'uri' => "/{$table_name}", 'description' => "List all {$table_name}"],
            ['method' => 'GET', 'uri' => "/{$table_name}?select=field1,field2", 'description' => 'List with specific fields only'],
            ['method' => 'POST', 'uri' => "/{$table_name}/search", 'description' => "Search {$table_name} with filters, sorting, and includes"],
            ['method' => 'POST', 'uri' => "/{$table_name}", 'description' => "Create a new {$model_name}"],
            ['method' => 'GET', 'uri' => "/{$table_name}/{id}", 'description' => "Get a specific {$model_name}"],
            ['method' => 'PUT', 'uri' => "/{$table_name}/{id}", 'description' => "Update a {$model_name}"],
            ['method' => 'DELETE', 'uri' => "/{$table_name}/{id}", 'description' => "Delete a {$model_name}"],
            ['method' => 'POST', 'uri' => "/{$table_name}/actions/{action}", 'description' => 'Execute an action'],
        ];

        $query_parameters = [
            [
                'name' => 'select',
                'type' => 'string',
                'description' => 'Comma-separated list of fields to return',
                'example' => '?select=id,name,email',
            ],
        ];

        $example_store = $this->generateExamplePayload($store_rules);
        $example_update = $this->generateExamplePayload($update_rules, true);

        $example_create_with_relations = array_merge($example_store, [
            'relations' => [
                [
                    'name' => 'relation_name',
                    'operation' => 'attach',
                    'ids' => [1, 2],
                    'pivot' => ['key' => 'value'],
                ],
            ],
        ]);

        $example_update_with_relations = array_merge($example_update, [
            'relations' => [
                [
                    'name' => 'relation_name',
                    'operation' => 'sync',
                    'ids' => [1, 2, 3],
                    'pivot' => ['status' => 'active'],
                ],
            ],
        ]);

        $relation_examples = [
            'attach_without_pivot' => [
                'relations' => [
                    ['name' => 'relation_name', 'operation' => 'attach', 'ids' => [1, 2, 3]],
                ],
            ],
            'attach_with_shared_pivot' => [
                'relations' => [
                    ['name' => 'relation_name', 'operation' => 'attach', 'ids' => [1, 2, 3], 'pivot' => ['role' => 'member', 'is_active' => true]],
                ],
            ],
            'attach_with_individual_pivots' => [
                'relations' => [
                    ['name' => 'relation_name', 'operation' => 'attach', 'ids' => [1, 2], 'pivot' => [
                        ['id' => 1, 'role' => 'admin', 'is_primary' => true],
                        ['id' => 2, 'role' => 'member', 'is_primary' => false],
                    ]],
                ],
            ],
            'create_without_pivot' => [
                'relations' => [
                    [
                        'name' => 'relation_name',
                        'operation' => 'create',
                        'attributes' => ['name' => 'New Item', 'email' => 'item@example.com'],
                    ],
                ],
            ],
            'create_with_pivot' => [
                'relations' => [
                    [
                        'name' => 'relation_name',
                        'operation' => 'create',
                        'attributes' => ['name' => 'New Item', 'email' => 'item@example.com'],
                        'pivot' => [
                            ['platform_id' => 1, 'role' => 'admin', 'is_primary' => true],
                            ['platform_id' => 2, 'role' => 'member', 'is_primary' => false],
                        ],
                    ],
                ],
            ],
            'create_with_nested_relations' => [
                'relations' => [
                    [
                        'name' => 'relation_name',
                        'operation' => 'create',
                        'attributes' => ['name' => 'New Item'],
                        'relations' => [
                            ['name' => 'nested_relation', 'operation' => 'attach', 'ids' => [1, 2]],
                        ],
                    ],
                ],
            ],
        ];

        $search_examples = [
            'basic' => [
                'select' => ['id', 'name', 'created_at'],
                'per_page' => 15,
            ],
            'with_filters' => [
                'select' => ['id', 'name'],
                'filters' => [
                    ['field' => 'status', 'operator' => '=', 'value' => 'active'],
                    ['field' => 'created_at', 'operator' => '>=', 'value' => '2024-01-01'],
                ],
            ],
            'with_includes' => [
                'select' => ['id', 'name'],
                'include' => ['relation1', 'relation2'],
            ],
            'with_relation_filter' => [
                'filters' => [
                    ['field' => 'name', 'operator' => 'like', 'value' => 'John', 'relation' => 'contacts'],
                ],
            ],
            'with_sorting' => [
                'sort' => [
                    ['field' => 'created_at', 'direction' => 'desc'],
                    ['field' => 'name', 'direction' => 'asc'],
                ],
            ],
            'with_scopes' => [
                'scopes' => ['active', 'verified'],
            ],
            'with_scopes_and_params' => [
                'scopes' => [
                    ['name' => 'status', 'params' => ['active']],
                    ['name' => 'createdAfter', 'params' => ['2024-01-01']],
                ],
            ],
            'full_example' => [
                'select' => ['id', 'name', 'status', 'created_at'],
                'include' => ['contacts', 'projects'],
                'filters' => [
                    ['field' => 'status', 'operator' => 'in', 'value' => ['active', 'pending']],
                    ['field' => 'created_at', 'operator' => 'between', 'value' => ['2024-01-01', '2024-12-31']],
                ],
                'scopes' => ['active'],
                'sort' => [['field' => 'created_at', 'direction' => 'desc']],
                'per_page' => 25,
            ],
        ];

        $search_operators = [
            ['operator' => '=', 'description' => 'Equals', 'example' => "['field' => 'status', 'operator' => '=', 'value' => 'active']", 'note' => ''],
            ['operator' => '!=', 'description' => 'Not equals', 'example' => "['field' => 'status', 'operator' => '!=', 'value' => 'deleted']", 'note' => ''],
            ['operator' => '<', 'description' => 'Less than', 'example' => "['field' => 'age', 'operator' => '<', 'value' => 30]", 'note' => ''],
            ['operator' => '>', 'description' => 'Greater than', 'example' => "['field' => 'price', 'operator' => '>', 'value' => 100]", 'note' => ''],
            ['operator' => '<=', 'description' => 'Less than or equal', 'example' => "['field' => 'quantity', 'operator' => '<=', 'value' => 10]", 'note' => ''],
            ['operator' => '>=', 'description' => 'Greater than or equal', 'example' => "['field' => 'rating', 'operator' => '>=', 'value' => 4]", 'note' => ''],
            ['operator' => 'like', 'description' => 'Contains (auto-wrapped with %)', 'example' => "['field' => 'name', 'operator' => 'like', 'value' => 'John']", 'note' => ''],
            ['operator' => 'ilike', 'description' => 'Case-insensitive contains (auto-wrapped with %)', 'example' => "['field' => 'name', 'operator' => 'ilike', 'value' => 'john']", 'note' => 'PostgreSQL only'],
            ['operator' => 'in', 'description' => 'In array of values', 'example' => "['field' => 'status', 'operator' => 'in', 'value' => ['a', 'b']]", 'note' => 'Value must be an array'],
            ['operator' => 'not in', 'description' => 'Not in array', 'example' => "['field' => 'type', 'operator' => 'not in', 'value' => ['x', 'y']]", 'note' => 'Value must be an array'],
            ['operator' => 'between', 'description' => 'Between two values', 'example' => "['field' => 'date', 'operator' => 'between', 'value' => ['2024-01-01', '2024-12-31']]", 'note' => 'Value must be array with 2 elements'],
            ['operator' => 'is null', 'description' => 'Is null', 'example' => "['field' => 'deleted_at', 'operator' => 'is null']", 'note' => 'No value required'],
            ['operator' => 'is not null', 'description' => 'Is not null', 'example' => "['field' => 'verified_at', 'operator' => 'is not null']", 'note' => 'No value required'],
        ];

        $actions = $this->getActionsDocumentation($instance, $table_name, $version);

        $postman_collection = $this->generatePostmanCollection(
            $model_name,
            $table_name,
            $base_url,
            $example_store,
            $example_update,
            $example_create_with_relations,
            $search_examples,
            $relation_examples,
            $actions,
            $version
        );

        return [
            'title' => $model_name,
            'version' => $version,
            'base_url' => $base_url,
            'table_name' => $table_name,
            'endpoints' => $endpoints,
            'query_parameters' => $query_parameters,
            'store_rules' => $this->humanizeRules($store_rules),
            'update_rules' => $this->humanizeRules($update_rules),
            'example_store' => $example_store,
            'example_update' => $example_update,
            'example_create_with_relations' => $example_create_with_relations,
            'example_update_with_relations' => $example_update_with_relations,
            'relation_examples' => $relation_examples,
            'search_examples' => $search_examples,
            'search_operators' => $search_operators,
            'actions' => $actions,
            'postman_collection' => $postman_collection,
        ];
    }

    protected function getActionsDocumentation(object $controller, string $table_name, string $version): array
    {
        $reflection = new ReflectionClass($controller);
        $method = $reflection->getMethod('actions');
        $method->setAccessible(true);
        $actions = $method->invoke($controller);

        if (empty($actions)) {
            return [];
        }

        $actions_docs = [];
        foreach ($actions as $action_name => $action_class) {
            if (! class_exists($action_class)) {
                continue;
            }

            $action_instance = app($action_class);
            $rules = $action_instance->rules();

            $actions_docs[] = [
                'name' => $action_name,
                'class' => class_basename($action_class),
                'endpoint' => "POST /{$table_name}/actions/{$action_name}",
                'rules' => $this->humanizeRules($rules),
                'example_payload' => $this->generateExamplePayload($rules, true),
            ];
        }

        return $actions_docs;
    }

    protected function generatePostmanCollection(
        string $model_name,
        string $table_name,
        string $base_url,
        array $example_store,
        array $example_update,
        array $example_relations,
        array $search_examples,
        array $relation_examples,
        array $actions,
        string $version = 'v1'
    ): array {
        $json_headers = [
            ['key' => 'Accept', 'value' => 'application/json'],
            ['key' => 'Content-Type', 'value' => 'application/json'],
        ];

        $auth_headers = [
            ['key' => 'Accept', 'value' => 'application/json'],
        ];

        $version_upper = Str::upper($version);

        return [
            'info' => [
                '_postman_id' => Str::uuid()->toString(),
                'name' => "{$model_name} API ({$version_upper})",
                'schema' => 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
            ],
            'item' => [
                [
                    'name' => "List {$table_name}",
                    'request' => [
                        'method' => 'GET',
                        'header' => $auth_headers,
                        'url' => ['raw' => $base_url, 'host' => ['{{base_url}}'], 'path' => ['api', $version, $table_name]],
                    ],
                ],
                [
                    'name' => "Search {$table_name}",
                    'request' => [
                        'method' => 'POST',
                        'header' => $json_headers,
                        'body' => ['mode' => 'raw', 'raw' => json_encode($search_examples['full_example'] ?? [], JSON_PRETTY_PRINT)],
                        'url' => ['raw' => "{$base_url}/search", 'host' => ['{{base_url}}'], 'path' => ['api', $version, $table_name, 'search']],
                    ],
                ],
                [
                    'name' => "Get {$model_name}",
                    'request' => [
                        'method' => 'GET',
                        'header' => $auth_headers,
                        'url' => ['raw' => "{$base_url}/1", 'host' => ['{{base_url}}'], 'path' => ['api', $version, $table_name, '1']],
                    ],
                ],
                [
                    'name' => "Create {$model_name}",
                    'request' => [
                        'method' => 'POST',
                        'header' => $json_headers,
                        'body' => ['mode' => 'raw', 'raw' => json_encode($example_store, JSON_PRETTY_PRINT)],
                        'url' => ['raw' => $base_url, 'host' => ['{{base_url}}'], 'path' => ['api', $version, $table_name]],
                    ],
                ],
                [
                    'name' => "Update {$model_name}",
                    'request' => [
                        'method' => 'PUT',
                        'header' => $json_headers,
                        'body' => ['mode' => 'raw', 'raw' => json_encode($example_update, JSON_PRETTY_PRINT)],
                        'url' => ['raw' => "{$base_url}/1", 'host' => ['{{base_url}}'], 'path' => ['api', $version, $table_name, '1']],
                    ],
                ],
                [
                    'name' => "Delete {$model_name}",
                    'request' => [
                        'method' => 'DELETE',
                        'header' => $auth_headers,
                        'url' => ['raw' => "{$base_url}/1", 'host' => ['{{base_url}}'], 'path' => ['api', $version, $table_name, '1']],
                    ],
                ],
                ...$this->generateActionPostmanItems($table_name, $base_url, $actions, $json_headers, $version),
            ],
            'variable' => [
                ['key' => 'base_url', 'value' => rtrim(config('app.url'), '/')],
            ],
        ];
    }

    protected function generateActionPostmanItems(string $table_name, string $base_url, array $actions, array $headers, string $version): array
    {
        $items = [];

        foreach ($actions as $action) {
            $action_name = $action['name'];
            $class_name = $action['class'];

            $items[] = [
                'name' => "Action: {$class_name}",
                'request' => [
                    'method' => 'POST',
                    'header' => $headers,
                    'body' => ['mode' => 'raw', 'raw' => json_encode($action['example_payload'] ?: new \stdClass, JSON_PRETTY_PRINT)],
                    'url' => [
                        'raw' => "{$base_url}/actions/{$action_name}",
                        'host' => ['{{base_url}}'],
                        'path' => ['api', $version, $table_name, 'actions', $action_name],
                    ],
                ],
            ];
        }

        return $items;
    }

    protected function generateExamplePayload(array $rules, bool $include_optional = false): array
    {
        $payload = [];

        foreach ($rules as $field => $rule_set) {
            $rules_array = is_array($rule_set) ? $rule_set : explode('|', $rule_set);
            $value = $this->getExampleValue($field, $rules_array, $include_optional);

            if ($value !== null) {
                $payload[$field] = $value;
            }
        }

        return $payload;
    }

    protected function getExampleValue(string $field, array $rules, bool $include_optional = false): mixed
    {
        $is_required = in_array('required', $rules);
        $is_nullable = in_array('nullable', $rules);

        if ($is_nullable && ! $is_required && ! $include_optional) {
            return null;
        }

        foreach ($rules as $rule) {
            if ($rule === 'string') {
                return "example_{$field}";
            }
            if ($rule === 'integer') {
                return 1;
            }
            if ($rule === 'numeric') {
                return 1.0;
            }
            if ($rule === 'boolean') {
                return true;
            }
            if ($rule === 'array') {
                return [];
            }
            if ($rule === 'date') {
                return now()->toDateString();
            }
            if (str_starts_with($rule, 'in:')) {
                $values = explode(',', str_replace('in:', '', $rule));

                return $values[0] ?? null;
            }
        }

        return 'value';
    }

    protected function humanizeRules(array $rules): array
    {
        $humanized = [];

        foreach ($rules as $field => $rule_set) {
            $rules_array = is_array($rule_set) ? $rule_set : explode('|', $rule_set);
            $humanized[$field] = array_map(fn ($rule) => $this->humanizeRule($rule), $rules_array);
        }

        return $humanized;
    }

    protected function humanizeRule(string $rule): string
    {
        if (str_contains($rule, ':')) {
            [$name, $params] = explode(':', $rule, 2);

            return match ($name) {
                'max' => "Maximum {$params} characters",
                'min' => "Minimum {$params} characters",
                'in' => 'Must be one of: ' . str_replace(',', ', ', $params),
                'exists' => 'Must exist in database',
                'unique' => 'Must be unique',
                default => ucfirst(str_replace('_', ' ', $name)) . ": {$params}",
            };
        }

        return match ($rule) {
            'required' => 'Required',
            'nullable' => 'Optional',
            'string' => 'Text',
            'integer' => 'Whole number',
            'numeric' => 'Number',
            'boolean' => 'True or false',
            'array' => 'Array/List',
            'date' => 'Date',
            'email' => 'Valid email address',
            default => ucfirst(str_replace('_', ' ', $rule)),
        };
    }
}

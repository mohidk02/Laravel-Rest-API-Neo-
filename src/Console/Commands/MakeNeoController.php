<?php

namespace NeoApi\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class MakeNeoController extends Command
{
    protected $signature = 'make:neo-controller {--model= : The model name (e.g., Task)} {--api-version=1 : API version (e.g., 1, 2)}';

    protected $description = 'Create a new controller, service, and validator extending Neo base classes';

    public function __construct(
        protected string $model = '',
        protected string $table_name = '',
        protected string $version = '',
        protected string $version_namespace = '',
        protected string $version_path = '',
    ) {
        parent::__construct();
    }

    public function handle()
    {
        $this->model = $this->option('model');

        if (! $this->model) {
            $this->error('Please provide a model name using --model=ModelName');

            return 1;
        }

        $this->table_name = $this->toSnakeCase($this->pluralize($this->model));
        $this->version = $this->option('api-version');
        $this->version_namespace = 'V' . $this->version;
        $this->version_path = 'V' . $this->version;

        $this->ensureBaseFilesPublished();
        $this->createService();
        $this->createValidator();
        $this->createResource();
        $this->createController();
        $this->addRoute();
        $this->addDocumentationRoute();

        $this->call('make:neo-test', ['--model' => $this->model, '--api-version' => $this->version]);

        $this->newLine();
        $this->info('All files created successfully!');

        return 0;
    }

    protected function ensureBaseFilesPublished(): void
    {
        $files_to_check = [
            app_path('Http/Controllers/NeoController.php'),
            app_path('Http/Services/NeoService.php'),
            app_path('Http/Validators/NeoValidator.php'),
        ];

        foreach ($files_to_check as $file) {
            if (! file_exists($file)) {
                $this->call('vendor:publish', ['--tag' => 'neo-api-core', '--force' => true]);
                $this->info('Base Neo API files published.');
                break;
            }
        }
    }

    protected function createService(): void
    {
        $service = "{$this->model}Service";
        $service_dir = app_path("Http/Services/{$this->version_path}");
        $service_path = "{$service_dir}/{$service}.php";

        if (file_exists($service_path)) {
            $this->warn("Service {$this->version_path}/{$service} already exists, skipping.");

            return;
        }

        $stub = $this->getStub('neo-service.stub', [
            'version_namespace' => $this->version_namespace,
            'model' => $this->model,
            'service' => $service,
        ]);

        if (! is_dir($service_dir)) {
            mkdir($service_dir, 0755, true);
        }

        file_put_contents($service_path, $stub);
        $this->info("Service [{$this->version_path}/{$service}] created.");
    }

    protected function createValidator(): void
    {
        $validator = "{$this->model}Validator";
        $validator_dir = app_path("Http/Validators/{$this->version_path}");
        $validator_path = "{$validator_dir}/{$validator}.php";

        if (file_exists($validator_path)) {
            $this->warn("Validator {$this->version_path}/{$validator} already exists, skipping.");

            return;
        }

        $store_rules = $this->generateValidationRules(true);
        $update_rules = $this->generateValidationRules(false);

        $stub = $this->getStub('neo-validator.stub', [
            'version_namespace' => $this->version_namespace,
            'validator' => $validator,
            'store_rules' => $store_rules,
            'update_rules' => $update_rules,
        ]);

        if (! is_dir($validator_dir)) {
            mkdir($validator_dir, 0755, true);
        }

        file_put_contents($validator_path, $stub);
        $this->info("Validator [{$this->version_path}/{$validator}] created.");
    }

    protected function generateValidationRules(bool $is_store): string
    {
        if (! Schema::hasTable($this->table_name)) {
            $this->warn("Table {$this->table_name} not found, using basic validation rules.");

            return "            '*' => ['nullable'],";
        }

        $columns = Schema::getColumns($this->table_name);
        $rules = [];

        foreach ($columns as $column) {
            $name = $column['name'];

            if (in_array($name, ['id', 'created_at', 'updated_at', 'deleted_at'])) {
                continue;
            }

            $column_rules = [];

            if ($is_store && ! $column['nullable'] && $column['default'] === null) {
                $column_rules[] = "'required'";
            } else {
                $column_rules[] = "'nullable'";
            }

            $type = $column['type_name'];

            switch ($type) {
                case 'varchar':
                case 'char':
                case 'text':
                case 'mediumtext':
                case 'longtext':
                    $column_rules[] = "'string'";
                    if (preg_match('/\((\d+)\)/', $column['type'], $matches)) {
                        $column_rules[] = "'max:{$matches[1]}'";
                    }
                    break;

                case 'int':
                case 'bigint':
                case 'smallint':
                case 'tinyint':
                case 'mediumint':
                    $column_rules[] = "'integer'";
                    break;

                case 'decimal':
                case 'float':
                case 'double':
                    $column_rules[] = "'numeric'";
                    break;

                case 'boolean':
                case 'bool':
                    $column_rules[] = "'boolean'";
                    break;

                case 'date':
                    $column_rules[] = "'date'";
                    break;

                case 'datetime':
                case 'timestamp':
                    $column_rules[] = "'date'";
                    break;

                case 'json':
                    $column_rules[] = "'array'";
                    break;

                case 'enum':
                    if (preg_match("/enum\('(.+)'\)/", $column['type'], $matches)) {
                        $values = implode(',', explode("','", $matches[1]));
                        $column_rules[] = "'in:{$values}'";
                    }
                    break;
            }

            $rules_string = implode(', ', $column_rules);
            $rules[] = "            '{$name}' => [{$rules_string}],";
        }

        return implode("\n", $rules);
    }

    protected function createResource(): void
    {
        $resource = "{$this->model}Resource";
        $resource_dir = app_path("Http/Resources/{$this->version_path}");
        $resource_path = "{$resource_dir}/{$resource}.php";

        if (file_exists($resource_path)) {
            $this->warn("Resource {$this->version_path}/{$resource} already exists, skipping.");

            return;
        }

        $stub = $this->getStub('neo-resource.stub', [
            'version_namespace' => $this->version_namespace,
            'resource' => $resource,
        ]);

        if (! is_dir($resource_dir)) {
            mkdir($resource_dir, 0755, true);
        }

        file_put_contents($resource_path, $stub);
        $this->info("Resource [{$this->version_path}/{$resource}] created.");
    }

    protected function createController(): void
    {
        $controller = $this->pluralize($this->model) . 'Controller';
        $resource = "{$this->model}Resource";
        $service = "{$this->model}Service";
        $validator = "{$this->model}Validator";
        $controller_dir = app_path("Http/Controllers/{$this->version_path}");
        $controller_path = "{$controller_dir}/{$controller}.php";

        if (file_exists($controller_path)) {
            $this->error("Controller {$this->version_path}/{$controller} already exists!");

            return;
        }

        $stub = $this->getStub('neo-controller.stub', [
            'version_namespace' => $this->version_namespace,
            'controller' => $controller,
            'resource' => $resource,
            'service' => $service,
            'validator' => $validator,
            'model' => $this->model,
        ]);

        if (! is_dir($controller_dir)) {
            mkdir($controller_dir, 0755, true);
        }

        file_put_contents($controller_path, $stub);
        $this->info("Controller [{$this->version_path}/{$controller}] created.");
    }

    protected function addRoute(): void
    {
        $controller = $this->pluralize($this->model) . 'Controller';
        $version_folder = "v{$this->version}";
        $routes_dir = base_path("routes/{$version_folder}");
        $routes_path = "{$routes_dir}/api.php";

        $use_statement = "use App\\Http\\Controllers\\{$this->version_namespace}\\{$controller};";
        $neo_routes_use = 'use App\\Http\\NeoRoutes;';
        $route_line = "    NeoRoutes::resource('{$this->table_name}', {$controller}::class);";

        if (! is_dir($routes_dir)) {
            mkdir($routes_dir, 0755, true);
        }

        if (! file_exists($routes_path)) {
            $this->createVersionedRouteFile($routes_path, $version_folder);
            $this->registerRouteFile($version_folder);
        }

        $routes_content = file_get_contents($routes_path);

        if (str_contains($routes_content, "'{$this->table_name}'")) {
            $this->warn("Route {$this->table_name} already exists in routes/{$version_folder}/api.php");

            return;
        }

        $use_statements_to_add = [];

        if (! str_contains($routes_content, $use_statement)) {
            $use_statements_to_add[] = $use_statement;
        }

        if (! str_contains($routes_content, $neo_routes_use)) {
            $use_statements_to_add[] = $neo_routes_use;
        }

        if (! empty($use_statements_to_add)) {
            $pattern = '/(use [^;]+;)\n/';
            preg_match_all($pattern, $routes_content, $matches, PREG_OFFSET_CAPTURE);

            if (! empty($matches[0])) {
                $last_match = end($matches[0]);
                $insert_position = $last_match[1] + strlen($last_match[0]);
                $routes_content = substr_replace($routes_content, implode("\n", $use_statements_to_add) . "\n", $insert_position, 0);
            }
        }

        $group_close = strrpos($routes_content, '});');

        if ($group_close !== false) {
            $routes_content = substr_replace($routes_content, $route_line . "\n", $group_close, 0);
        }

        file_put_contents($routes_path, $routes_content);
        $this->info("Route [v{$this->version}/{$this->table_name}] added to routes/{$version_folder}/api.php");
        $this->info("Documentation available at: /documentation?model={$this->model}");
    }

    protected function createVersionedRouteFile(string $routes_path, string $version_folder): void
    {
        $stub = $this->getStub('neo-routes-api.stub', [
            'version_folder' => $version_folder,
        ]);

        file_put_contents($routes_path, $stub);
        $this->info("Route file [routes/{$version_folder}/api.php] created.");
    }

    protected function registerRouteFile(string $version_folder): void
    {
        $provider_path = app_path('Providers/RouteServiceProvider.php');

        if (! file_exists($provider_path)) {
            $this->warn('RouteServiceProvider not found. Please manually register versioned routes.');

            return;
        }

        $content = file_get_contents($provider_path);

        if (str_contains($content, 'loadVersionedRoutes')) {
            $this->info('Route file will be auto-loaded by RouteServiceProvider.');

            return;
        }

        $method_definition = $this->getStub('neo-route-service-provider-method.stub');

        $api_group_pattern = "/->group\(base_path\('routes\/api\.php'\)\);/";

        if (preg_match($api_group_pattern, $content)) {
            $content = preg_replace(
                $api_group_pattern,
                "->group(base_path('routes/api.php'));\n\n            // Load versioned API route files (v1, v2, etc.)\n            \$this->loadVersionedRoutes();",
                $content
            );
        }

        if (str_contains($content, 'protected function configureRateLimiting')) {
            $content = str_replace(
                'protected function configureRateLimiting',
                $method_definition . "\n\n    protected function configureRateLimiting",
                $content
            );
        } else {
            $last_brace = strrpos($content, '}');
            if ($last_brace !== false) {
                $content = substr_replace($content, $method_definition . "\n}", $last_brace);
            }
        }

        file_put_contents($provider_path, $content);
        $this->info('RouteServiceProvider updated to auto-load versioned routes.');
    }

    protected function addDocumentationRoute(): void
    {
        $web_routes_path = base_path('routes/web.php');

        if (! file_exists($web_routes_path)) {
            $this->warn('routes/web.php not found. Please manually add documentation route.');

            return;
        }

        $content = file_get_contents($web_routes_path);

        if (str_contains($content, 'neo.documentation') || str_contains($content, 'NeoDocumentationController')) {
            return;
        }

        $use_statement = 'use App\Http\Controllers\NeoDocumentationController;';

        if (! str_contains($content, $use_statement)) {
            $pattern = '/(use [^;]+;)\n/';
            preg_match_all($pattern, $content, $matches, PREG_OFFSET_CAPTURE);

            if (! empty($matches[0])) {
                $last_match = end($matches[0]);
                $insert_position = $last_match[1] + strlen($last_match[0]);
                $content = substr_replace($content, $use_statement . "\n", $insert_position, 0);
            }
        }

        $route_stub = $this->getStub('neo-web-documentation-route.stub');
        $content = rtrim($content) . "\n" . $route_stub;

        file_put_contents($web_routes_path, $content);
        $this->info('Documentation route added to routes/web.php');
    }

    protected function getStub(string $name, array $replace = []): string
    {
        $custom_path = base_path("stubs/neo-controller/{$name}");
        $package_path = __DIR__ . "/../../../stubs/neo-controller/{$name}";

        $path = file_exists($custom_path) ? $custom_path : $package_path;

        if (! file_exists($path)) {
            throw new \RuntimeException("Stub not found: {$name}");
        }

        $stub = file_get_contents($path);

        foreach ($replace as $key => $value) {
            $stub = str_replace('{{' . $key . '}}', $value, $stub);
        }

        return $stub;
    }

    protected function pluralize(string $value): string
    {
        $irregular = [
            'person' => 'people',
            'child' => 'children',
            'man' => 'men',
            'woman' => 'women',
            'tooth' => 'teeth',
            'foot' => 'feet',
            'mouse' => 'mice',
            'goose' => 'geese',
        ];

        $lower = strtolower($value);
        if (isset($irregular[$lower])) {
            return ucfirst($irregular[$lower]);
        }

        if (preg_match('/(s|x|z|ch|sh)$/i', $value)) {
            return $value . 'es';
        }
        if (preg_match('/[^aeiou]y$/i', $value)) {
            return substr($value, 0, -1) . 'ies';
        }
        if (preg_match('/f$/i', $value)) {
            return substr($value, 0, -1) . 'ves';
        }
        if (preg_match('/fe$/i', $value)) {
            return substr($value, 0, -2) . 'ves';
        }

        return $value . 's';
    }

    protected function toSnakeCase(string $value): string
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $value));
    }
}

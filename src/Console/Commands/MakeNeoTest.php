<?php

namespace NeoApi\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

class MakeNeoTest extends Command
{
    protected $signature = 'make:neo-test {--model= : The model name (e.g., Task)} {--api-version=1 : API version (e.g., 1, 2)}';

    protected $description = 'Create feature tests for a NeoController-based API';

    protected string $model;

    protected string $table_name;

    protected string $version;

    protected string $version_path;

    public function handle()
    {
        $this->model = $this->option('model');

        if (! $this->model) {
            $this->error('Please provide a model name using --model=ModelName');

            return 1;
        }

        $this->table_name = Str::snake(Str::plural($this->model));
        $this->version = $this->option('api-version');
        $this->version_path = 'V' . $this->version;

        $this->createTest();

        $this->newLine();
        $this->info('Test file created successfully!');

        return 0;
    }

    protected function createTest(): void
    {
        $test_name = Str::plural($this->model) . 'ControllerTest';
        $test_dir = base_path("tests/Feature/{$this->version_path}");
        $test_path = "{$test_dir}/{$test_name}.php";

        if (file_exists($test_path)) {
            $this->warn("Test {$this->version_path}/{$test_name} already exists, skipping.");

            return;
        }

        $model_variable = Str::camel($this->model);
        $model_plural = Str::camel(Str::plural($this->model));
        $route_prefix = "v{$this->version}/{$this->table_name}";

        $stub = $this->getStub([
            'model' => $this->model,
            'model_plural' => $model_plural,
            'model_variable' => $model_variable,
            'route_prefix' => $route_prefix,
            'table_name' => $this->table_name,
        ]);

        if (! is_dir($test_dir)) {
            mkdir($test_dir, 0755, true);
        }

        file_put_contents($test_path, $stub);
        $this->info("Test [{$this->version_path}/{$test_name}] created at tests/Feature/{$this->version_path}/{$test_name}.php");
    }

    protected function getStub(array $replace): string
    {
        $custom_path = base_path('stubs/neo-test/controller-test.stub');
        $package_path = __DIR__ . '/../../../stubs/neo-test/controller-test.stub';

        $path = file_exists($custom_path) ? $custom_path : $package_path;

        if (! file_exists($path)) {
            throw new \RuntimeException('Stub not found: controller-test.stub');
        }

        $stub = file_get_contents($path);

        foreach ($replace as $key => $value) {
            $stub = str_replace('{{' . $key . '}}', $value, $stub);
        }

        return $stub;
    }
}

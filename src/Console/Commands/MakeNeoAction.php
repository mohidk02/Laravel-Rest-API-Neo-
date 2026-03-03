<?php

namespace NeoApi\Console\Commands;

use Illuminate\Console\Command;

class MakeNeoAction extends Command
{
    protected $signature = 'make:neo-action {name : The action name (e.g., SendNotification)} {--api-version=1 : API version (e.g., 1, 2)}';

    protected $description = 'Create a new Neo action class';

    protected string $action_name;

    protected string $version;

    protected string $version_path;

    public function handle()
    {
        $this->action_name = $this->argument('name');
        $this->version = $this->option('api-version');
        $this->version_path = 'V' . $this->version;

        $this->createAction();

        $this->newLine();
        $this->info('Action created successfully!');
        $this->newLine();
        $this->info('Register the action in your controller:');
        $this->line('    protected function actions(): array');
        $this->line('    {');
        $this->line('        return [');
        $this->line("            '{$this->toKebabCase($this->action_name)}' => \\App\\Actions\\{$this->version_path}\\{$this->action_name}::class,");
        $this->line('        ];');
        $this->line('    }');

        return 0;
    }

    protected function createAction(): void
    {
        $action_dir = app_path("Actions/{$this->version_path}");
        $action_path = "{$action_dir}/{$this->action_name}.php";

        if (file_exists($action_path)) {
            $this->warn("Action {$this->version_path}/{$this->action_name} already exists.");

            return;
        }

        $stub = $this->getStub('neo-action.stub', [
            'version_namespace' => $this->version_path,
            'name' => $this->action_name,
        ]);

        if (! is_dir($action_dir)) {
            mkdir($action_dir, 0755, true);
        }

        file_put_contents($action_path, $stub);
        $this->info("Action [{$this->version_path}/{$this->action_name}] created.");
    }

    protected function getStub(string $name, array $replace = []): string
    {
        $custom_path = base_path("stubs/neo-action/{$name}");
        $package_path = __DIR__ . "/../../../stubs/neo-action/{$name}";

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

    protected function toKebabCase(string $value): string
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $value));
    }
}

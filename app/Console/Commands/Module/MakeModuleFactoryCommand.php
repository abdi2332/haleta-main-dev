<?php

namespace App\Console\Commands\Module;

use Illuminate\Support\Str;

class MakeModuleFactoryCommand extends ModuleCommand {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:module-factory {module} {name} {--model= : The name of the model}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new model factory in a module';

    /**
     * Execute the console command.
     */
    public function handle() {
        $module = $this->argument('module');
        $name = $this->argument('name');

        $this->validateModule($module);

        $this->createFactory($module, $name);
    }

    /**
     * Create the factory file
     *
     * @param string $module
     * @param string $name
     * @return void
     */
    protected function createFactory(string $module, string $name): void {
        $factoryPath = $this->getModulePath($module) . "/Database/Factories/{$name}.php";

        if (file_exists($factoryPath)) {
            $this->components->error("Factory [{$name}] already exists in module [{$module}]!");
            return;
        }

        $stub = $this->getFactoryStub();
        $namespace = $this->getModuleNamespace($module, 'Database\\Factories');
        $className = Str::studly($name);
        $modelName = $this->getModelName($name);
        $modelNamespace = $this->getModuleNamespace($module, 'App\\Models\\' . $modelName);

        $replacements = [
            'namespace' => $namespace,
            'class' => $className,
            'model' => $modelName,
            'modelNamespace' => $modelNamespace,
        ];

        $content = $this->replaceStubPlaceholders($stub, $replacements);
        $this->writeFile($factoryPath, $content);

        $this->components->info("Factory [{$name}] created successfully in module [{$module}].");
    }

    /**
     * Get the model name from factory name or option
     *
     * @param string $factoryName
     * @return string
     */
    protected function getModelName(string $factoryName): string {
        if ($this->option('model')) {
            return $this->option('model');
        }

        // Remove 'Factory' suffix and return model name
        return str_replace('Factory', '', $factoryName);
    }

    /**
     * Get the factory stub content
     *
     * @return string
     */
    protected function getFactoryStub(): string {
        return '<?php

namespace {{ namespace }};

use {{ modelNamespace }};
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\{{ modelNamespace }}>
 */
class {{ class }} extends Factory
{
    /**
     * The name of the factory\'s corresponding model.
     *
     * @var class-string<\Illuminate\Database\Eloquent\Model>
     */
    protected $model = {{ model }}::class;

    /**
     * Define the model\'s default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            //
        ];
    }
}';
    }
}
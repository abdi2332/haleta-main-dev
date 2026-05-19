<?php

namespace App\Console\Commands\Module;

use Illuminate\Support\Str;

class MakeModuleModelCommand extends ModuleCommand {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:module-model {module} {name} 
                            {--m|migration : Create a new migration file for the model}
                            {--c|controller : Create a new controller for the model}
                            {--r|resource : Indicates if the generated controller should be a resource controller}
                            {--api : Indicates if the generated controller should be an API controller}
                            {--f|factory : Create a new factory for the model}
                            {--s|seed : Create a new seeder for the model}
                            {--pivot : Indicates if the generated model should be a custom intermediate table model}
                            {--morph-pivot : Indicates if the generated model should be a custom polymorphic intermediate table model}
                            {--policy : Create a new policy for the model}
                            {--all : Generate a migration, seeder, factory, policy, resource controller, and form requests for the model}
                            {--force : Create the class even if the model already exists}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new Eloquent model class in a module';

    /**
     * Execute the console command.
     */
    public function handle() {
        $module = $this->argument('module');
        $name = $this->argument('name');

        $namespace = explode('/', $name);
        $className = array_pop($namespace);
        $namespace = implode('/', $namespace);

        $this->validateModule($module);

        // Create the model
        $this->createModel($module, $className, $namespace);

        // Handle options
        if ($this->option('migration') || $this->option('all')) {
            $this->call('make:module-migration', [
                'module' => $module,
                'name' => 'create_' . Str::snake(Str::pluralStudly($className)) . '_table',
                '--create' => $name,
            ]);
        }

        if ($this->option('controller') || $this->option('all')) {
            $controllerOptions = [
                'module' => $module,
                'name' => $name,
            ];

            if ($this->option('resource') || $this->option('all')) {
                $controllerOptions['--resource'] = true;
            }

            if ($this->option('api')) {
                $controllerOptions['--api'] = true;
            }

            $this->call('make:module-controller', $controllerOptions);
        }

        if ($this->option('factory') || $this->option('all')) {
            $this->call('make:module-factory', [
                'module' => $module,
                'name' => $name . 'Factory',
            ]);
        }

        if ($this->option('seed') || $this->option('all')) {
            $this->call('make:module-seeder', [
                'module' => $module,
                'name' => $name . 'Seeder',
            ]);
        }
    }

    /**
     * Create the model file
     *
     * @param string $module
     * @param string $className
     * @param string $namespace
     * @return void
     */
    protected function createModel(string $module, string $className, string $namespace): void {
        $modelPath = $this->getModulePath($module) . "/App/Models/$namespace/{$className}.php";

        if (file_exists($modelPath) && !$this->option('force')) {
            $this->components->error("Model [{$className}] already exists in module [{$module}]!");
            return;
        }

        $stub = $this->getModelStub();
        $namespace = str_replace('/', '\\', $namespace);
        $namespace = $namespace != ''
            ? "\\$namespace"
            : '';

        $newNamespace = $this->getModuleNamespace($module, "App\\Models$namespace");

        $replacements = [
            'class' => $className,
            'namespace' => $newNamespace,
            'model' => $module . 'Module',
            'table' => Str::snake(Str::pluralStudly($className)),
            'moduleNamespace' => $this->getModuleNamespace($module, 'App\\Models'),
        ];

        $content = $this->replaceStubPlaceholders($stub, $replacements);
        $this->writeFile($modelPath, $content);

        $this->components->info("Model [{$className}] created successfully in module [{$module}].");
    }

    /**
     * Get the model stub content
     *
     * @return string
     */
    protected function getModelStub(): string {
        $stubName = 'model';

        if ($this->option('pivot')) {
            $stubName = 'model.pivot';
        } elseif ($this->option('morph-pivot')) {
            $stubName = 'model.morph-pivot';
        }

        try {
            return $this->getStub($stubName);
        } catch (\Exception $e) {
            // Fallback to basic model stub
            return '<?php

namespace {{ namespace }};

use Illuminate\Database\Eloquent\Factories\HasFactory;
use {{ moduleNamespace }}\{{ model }};

class {{ class }} extends {{ model }} {
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        //
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        //
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array {
        return [
            //
        ];
    }
}';
        }
    }
}
<?php

namespace App\Console\Commands\Module;

use Illuminate\Support\Str;

class MakeModuleSeederCommand extends ModuleCommand {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:module-seeder {module} {name}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new seeder class in a module';

    /**
     * Execute the console command.
     */
    public function handle() {
        $module = $this->argument('module');
        $name = $this->argument('name');

        $this->validateModule($module);

        $this->createSeeder($module, $name);
    }

    /**
     * Create the seeder file
     *
     * @param string $module
     * @param string $name
     * @return void
     */
    protected function createSeeder(string $module, string $name): void {
        $seederPath = $this->getModulePath($module) . "/Database/Seeders/{$name}.php";

        if (file_exists($seederPath)) {
            $this->components->error("Seeder [{$name}] already exists in module [{$module}]!");
            return;
        }

        $stub = $this->getSeederStub();
        $namespace = $this->getModuleNamespace($module, 'Database\\Seeders');
        $className = Str::studly($name);

        $replacements = [
            'namespace' => $namespace,
            'class' => $className,
        ];

        $content = $this->replaceStubPlaceholders($stub, $replacements);
        $this->writeFile($seederPath, $content);

        $this->components->info("Seeder [{$name}] created successfully in module [{$module}].");
    }

    /**
     * Get the seeder stub content
     *
     * @return string
     */
    protected function getSeederStub(): string {
        return '<?php

namespace {{ namespace }};

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class {{ class }} extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
    }
}';
    }
}
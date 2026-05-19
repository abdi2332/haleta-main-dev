<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MakeModuleResourceCommand extends Command {
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'make:module-resource 
                            {module : The module name}
                            {name : The resource name}
                            {--force : Overwrite existing resource}';

    /**
     * The console command description.
     */
    protected $description = 'Create a new resource class for a module';

    /**
     * Execute the console command.
     */
    public function handle() {
        $module = $this->argument('module');
        $name = $this->argument('name');
        $force = $this->option('force');

        $modulePath = base_path("modules/{$module}");
        if (!File::exists($modulePath)) {
            $this->error("Module '{$module}' does not exist at: {$modulePath}");
            return 1;
        }

        $resourceName = Str::studly($name);
        $fileName = $resourceName . 'Resource.php';

        $resourceDir = $modulePath . '/App/Http/Resources';
        if (!File::exists($resourceDir)) {
            File::makeDirectory($resourceDir, 0755, true);
            $this->info("Created directory: {$resourceDir}");
        }

        $filePath = $resourceDir . '/' . $fileName;

        if (File::exists($filePath) && !$force) {
            $this->error("Resource already exists: {$filePath}");
            $this->info("Use --force to overwrite");
            return 1;
        }

        $content = $this->generateResourceContent($module, $resourceName);

        File::put($filePath, $content);

        $this->info("Resource created successfully:");
        $this->line("  Module: {$module}");
        $this->line("  File: {$filePath}");
        return 0;
    }

    /**
     * Generate resource content
     */
    private function generateResourceContent(string $module, string $resourceName): string {
        $namespace = "Module\\{$module}\\App\\Http\\Resources";

        return "<?php

namespace {$namespace};

use Illuminate\\Http\\Request;
use Illuminate\\Http\\Resources\\Json\\JsonResource;

class {$resourceName}Resource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request \$request): array
    {
        return [

        ];
    }
}";
    }

    /**
     * Get singular variable name from resource name
     */
    private function getSingularVariableName(string $resourceName): string {
        return Str::camel(Str::singular($resourceName));
    }
}
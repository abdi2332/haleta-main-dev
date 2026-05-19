<?php

namespace App\Console\Commands\Module;

use Illuminate\Support\Str;

class MakeModuleMigrationCommand extends ModuleCommand {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make:module-migration {module} {name} 
                            {--create= : Create a new table}
                            {--table= : The table to migrate}
                            {--path= : The location where the migration file should be created}
                            {--realpath : Indicate any provided migration file paths are pre-resolved absolute paths}
                            {--fullpath : Output the full path of the migration}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new migration file in a module';

    /**
     * Execute the console command.
     */
    public function handle() {
        $module = $this->argument('module');
        $name = $this->argument('name');

        $this->validateModule($module);

        $this->createMigration($module, $name);
    }

    /**
     * Create the migration file
     *
     * @param string $module
     * @param string $name
     * @return void
     */
    protected function createMigration(string $module, string $name): void {
        $migrationPath = $this->getModulePath($module) . '/Database/migrations';
        $this->ensureDirectoryExists($migrationPath);

        $timestamp = date('Y_m_d_His');
        $filename = "{$timestamp}_{$name}.php";
        $fullPath = "{$migrationPath}/{$filename}";

        $namespace = explode('/', $name);
        $className = array_pop($namespace);
        $namespace = implode('/', $namespace);

        $stub = $this->getMigrationStub();
        $className = Str::studly($className);

        $namespace = str_replace('/', '\\', $namespace);
        $namespace = $namespace != ''
            ? "\\$namespace"
            : '';

        $modelPath = $this->getModuleNamespace($module, "App\\Models$namespace");

        $replacements = [
            'class' => $className,
            'modelPath' => $modelPath,
            'table' => $this->getTableName($name),
        ];

        $content = $this->replaceStubPlaceholders($stub, $replacements);
        $this->writeFile($fullPath, $content);

        if ($this->option('fullpath')) {
            $this->line($fullPath);
        } else {
            $this->components->info("Migration [{$filename}] created successfully in module [{$module}].");
        }
    }

    /**
     * Get the migration stub content
     *
     * @return string
     */
    protected function getMigrationStub(): string {
        if ($this->option('create')) {
            return $this->getCreateMigrationStub();
        } elseif ($this->option('table')) {
            return $this->getUpdateMigrationStub();
        }

        // Default migration stub
        return '<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        //
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};';
    }

    /**
     * Get the create migration stub
     *
     * @return string
     */
    protected function getCreateMigrationStub(): string {
        $tableName = $this->option('create');
        $namespace = explode('/', $tableName);
        $className = array_pop($namespace);
        $namespace = implode('/', $namespace);

        if ($namespace != '') {
            $namespace = str_replace('/', '\\', "\\$namespace");
        }

        $name = Str::singular(Str::studly($className));
        $modifiedTableName = "$name::getTableName()";
        $module = $this->argument('module');
        $connection = $module.'Constant::'. strtoupper($module) .'_MODULE_DATABASE_CONNECTION';
        $import = 'Module\\'.$module.'\Constants\\' . $module .'Constant;';
        return '<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use {{ modelPath }}' . $namespace . '\\' . $name . ';
use '.$import.'

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::connection('. $connection .')
            ->create(' . $modifiedTableName . ', function (Blueprint $table) {
                $table->id();
                $table->timestamps();
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::connection('. $connection .')
            ->dropIfExists(' . $modifiedTableName . ');
    }
};';
    }

    /**
     * Get the update migration stub
     *
     * @return string
     */
    protected function getUpdateMigrationStub(): string {
        $tableName = $this->option('table');

        $modifiedTableName = "$tableName::getTableName()";
        return '<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table(\'' . $modifiedTableName . '\', function (Blueprint $table) {
            //
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table(\'' . $modifiedTableName . '\', function (Blueprint $table) {
            //
        });
    }
};';
    }

    /**
     * Get the table name from migration name
     *
     * @param string $name
     * @return string
     */
    protected function getTableName(string $name): string {
        if ($this->option('create')) {
            return $this->option('create');
        }

        if ($this->option('table')) {
            return $this->option('table');
        }

        // Try to extract table name from migration name
        if (str_contains($name, 'create_')) {
            return str_replace(['create_', '_table'], '', $name);
        }

        return Str::snake($name);
    }
}
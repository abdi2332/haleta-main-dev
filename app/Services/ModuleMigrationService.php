<?php

namespace App\Services;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ModuleMigrationService {
    protected ModuleDiscoveryService $moduleDiscovery;
    protected string $migrationTable = MODULE_MIGRATION_TRACKING_TABLE;

    public function __construct(ModuleDiscoveryService $moduleDiscovery) {
        $this->moduleDiscovery = $moduleDiscovery;
    }

    /**
     * Add module migration paths to Laravel's default migrate command
     *
     * @return void
     */
    public static function registerModuleMigrationPaths(): void {
        $modules = self::getAvailableModules();

        foreach ($modules as $module) {
            $migrationPath = base_path("modules/{$module}/Database/migrations");

            if (File::exists($migrationPath) && !empty(File::files($migrationPath))) {
                // Add module migration path to Laravel's migration paths
                app('migrator')->path($migrationPath);
            }
        }
    }

    /**
     * Get all available modules
     *
     * @return array
     */
    protected static function getAvailableModules(): array {
        $modulesPath = base_path('modules');

        if (!File::exists($modulesPath)) {
            return [];
        }

        $modules = [];
        $directories = File::directories($modulesPath);

        foreach ($directories as $directory) {
            $moduleName = basename($directory);
            $moduleConfigPath = $directory . '/module.json';

            if (File::exists($moduleConfigPath)) {
                $config = json_decode(File::get($moduleConfigPath), true);
                if ($config && ($config['enabled'] ?? true)) {
                    $modules[] = $moduleName;
                }
            }
        }

        return $modules;
    }

    /**
     * Get modules in dependency order
     *
     * @return array
     */
    public static function getModulesInDependencyOrder(): array {
        $modules = self::getAvailableModules();
        $moduleConfigs = [];

        // Load module configurations
        foreach ($modules as $module) {
            $configPath = base_path("modules/{$module}/module.json");
            if (File::exists($configPath)) {
                $config = json_decode(File::get($configPath), true);
                $moduleConfigs[$module] = $config;
            }
        }

        // Sort by dependencies using topological sort
        $sorted = [];
        $visited = [];
        $visiting = [];

        $visit = function ($moduleName) use (&$visit, $moduleConfigs, &$sorted, &$visited, &$visiting) {
            if (in_array($moduleName, $visited)) {
                return;
            }

            if (in_array($moduleName, $visiting)) {
                throw new \Exception("Circular dependency detected involving module: {$moduleName}");
            }

            $visiting[] = $moduleName;

            if (isset($moduleConfigs[$moduleName])) {
                $dependencies = $moduleConfigs[$moduleName]['dependencies'] ?? [];

                foreach ($dependencies as $dependency) {
                    if (isset($moduleConfigs[$dependency])) {
                        $visit($dependency);
                    } else {
                        throw new \Exception("Module '{$moduleName}' depends on '{$dependency}' but it's not available");
                    }
                }

                $visited[] = $moduleName;
                $visiting = array_diff($visiting, [$moduleName]);

                if (!in_array($moduleName, $sorted)) {
                    $sorted[] = $moduleName;
                }
            }
        };

        try {
            foreach (array_keys($moduleConfigs) as $moduleName) {
                $visit($moduleName);
            }
        } catch (\Exception $e) {
            // If there are dependency issues, return modules in alphabetical order
            return array_keys($moduleConfigs);
        }

        return $sorted;
    }

    /**
     * Run module migrations in dependency order
     *
     * @param array $options
     * @return void
     */
    public static function runAllModuleMigrations(array $options = []): void {
        $modules = self::getModulesInDependencyOrder();

        foreach ($modules as $module) {
            $migrationPath = base_path("modules/{$module}/Database/migrations");

            if (File::exists($migrationPath) && !empty(File::files($migrationPath))) {
                Artisan::call('module:migrate', array_merge(['module' => $module], $options));
            }
        }
    }

    /**
     * Get all migrations for a specific module
     *
     * @param string $moduleName
     * @return array
     */
    public function getModuleMigrations(string $moduleName): array {
        $modulePath = $this->moduleDiscovery->getModulePath($moduleName);
        if (!$modulePath) {
            return [];
        }

        $migrationPath = $modulePath . '/Database/migrations';
        if (!File::exists($migrationPath)) {
            return [];
        }

        $migrations = [];
        $files = File::files($migrationPath);

        foreach ($files as $file) {
            if ($file->getExtension() === 'php') {
                $migrations[] = [
                    'file' => $file->getBasename('.php'),
                    'path' => $file->getPathname(),
                    'module' => $moduleName,
                    'executed' => $this->isMigrationExecuted($moduleName, $file->getBasename('.php')),
                ];
            }
        }

        // Sort migrations by filename (which includes timestamp)
        usort($migrations, function ($a, $b) {
            return strcmp($a['file'], $b['file']);
        });

        return $migrations;
    }

    /**
     * Run migrations for a specific module
     *
     * @param string $moduleName
     * @param bool $dryRun
     * @return array
     */
    public function migrateModule(string $moduleName, bool $dryRun = false): array {
        if (!$this->moduleDiscovery->checkModuleEnabled($moduleName)) {
            throw new \InvalidArgumentException("Module [{$moduleName}] is not enabled.");
        }

        $migrations = $this->getModuleMigrations($moduleName);
        $pendingMigrations = array_filter($migrations, fn ($migration) => !$migration['executed']);

        if (empty($pendingMigrations)) {
            return [];
        }

        $results = [];
        $batchNumber = !$dryRun ? $this->getNextBatch() : null;

        foreach ($pendingMigrations as $migration) {
            if (!$dryRun) {
                $result = $this->executeMigration($migration);
                $results[] = $result;

                if ($result['success']) {
                    $this->recordMigrationExecution($moduleName, $migration['file'], $batchNumber);
                }
            } else {
                $results[] = [
                    'migration' => $migration['file'],
                    'module' => $moduleName,
                    'action' => 'would_execute',
                    'success' => true,
                ];
            }
        }

        return $results;
    }

    /**
     * Run migrations for all enabled modules in dependency order
     *
     * @param bool $dryRun
     * @return array
     */
    public function migrateAllModules(bool $dryRun = false): array {
        $enabledModules = $this->moduleDiscovery->getEnabledModulesInOrder();
        $allResults = [];

        foreach ($enabledModules as $module) {
            $moduleResults = $this->migrateModule($module['name'], $dryRun);
            $allResults[$module['name']] = $moduleResults;
        }

        return $allResults;
    }

    /**
     * Get migration status for a module or all modules
     *
     * @param string|null $moduleName
     * @return array
     */
    public function getMigrationStatus(?string $moduleName = null): array {
        if ($moduleName) {
            return $this->getModuleMigrations($moduleName);
        }

        $status = [];
        $enabledModules = $this->moduleDiscovery->getEnabledModulesInOrder();

        foreach ($enabledModules as $module) {
            $migrations = $this->getModuleMigrations($module['name']);
            if (!empty($migrations)) {
                $status[$module['name']] = [
                    'total' => count($migrations),
                    'executed' => count(array_filter($migrations, fn ($m) => $m['executed'])),
                    'pending' => count(array_filter($migrations, fn ($m) => !$m['executed'])),
                    'migrations' => $migrations,
                ];
            }
        }

        return $status;
    }

    /**
     * Rollback migrations for a specific module
     *
     * @param string $moduleName
     * @param int $steps
     * @param bool $dryRun
     * @return array
     */
    public function rollbackModule(string $moduleName, int $steps = 1, bool $dryRun = false): array {
        $migrations = $this->getModuleMigrations($moduleName);
        $executedMigrations = array_filter($migrations, fn ($migration) => $migration['executed']);

        // Sort in reverse order for rollback
        $executedMigrations = array_reverse($executedMigrations);
        $migrationsToRollback = array_slice($executedMigrations, 0, $steps);

        $results = [];

        foreach ($migrationsToRollback as $migration) {
            if (!$dryRun) {
                $result = $this->rollbackMigration($migration);
                $results[] = $result;

                if ($result['success']) {
                    $this->removeMigrationRecord($moduleName, $migration['file']);
                }
            } else {
                $results[] = [
                    'migration' => $migration['file'],
                    'module' => $moduleName,
                    'action' => 'would_rollback',
                    'success' => true,
                ];
            }
        }

        return $results;
    }

    /**
     * Execute a single migration
     *
     * @param array $migration
     * @return array
     */
    protected function executeMigration(array $migration): array {
        try {
            // Include the migration file and get the returned instance
            $migrationInstance = require $migration['path'];

            if (!$migrationInstance instanceof Migration) {
                throw new \Exception("Migration file must return an instance of Migration");
            }

            // Execute the up method
            $migrationInstance->up();

            return [
                'migration' => $migration['file'],
                'module' => $migration['module'],
                'action' => 'executed',
                'success' => true,
                'message' => 'Migration executed successfully',
            ];

        } catch (\Exception $e) {
            return [
                'migration' => $migration['file'],
                'module' => $migration['module'],
                'action' => 'failed',
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Rollback a single migration
     *
     * @param array $migration
     * @return array
     */
    protected function rollbackMigration(array $migration): array {
        try {
            // Include the migration file and get the returned instance
            $migrationInstance = require $migration['path'];

            if (!$migrationInstance instanceof Migration) {
                throw new \Exception("Migration file must return an instance of Migration");
            }

            // Execute the down method
            $migrationInstance->down();

            return [
                'migration' => $migration['file'],
                'module' => $migration['module'],
                'action' => 'rolled_back',
                'success' => true,
                'message' => 'Migration rolled back successfully',
            ];

        } catch (\Exception $e) {
            return [
                'migration' => $migration['file'],
                'module' => $migration['module'],
                'action' => 'rollback_failed',
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Extract migration class name from filename
     *
     * @param string $filename
     * @return string
     */
    protected function getMigrationClassName(string $filename): string {
        // Remove timestamp prefix and convert to PascalCase
        $name = preg_replace('/^\d{4}_\d{2}_\d{2}_\d{6}_/', '', $filename);
        return str_replace('_', '', ucwords($name, '_'));
    }

    /**
     * Check if a migration has been executed
     *
     * @param string $moduleName
     * @param string $migrationFile
     * @return bool
     */
    protected function isMigrationExecuted(string $moduleName, string $migrationFile): bool {
        return DB::table($this->migrationTable)
            ->where('module', $moduleName)
            ->where('migration', $migrationFile)
            ->exists();
    }

    /**
     * Record migration execution
     *
     * @param string $moduleName
     * @param string $migrationFile
     * @param int|null $batchNumber
     * @return void
     */
    protected function recordMigrationExecution(string $moduleName, string $migrationFile, ?int $batchNumber = null): void {
        DB::table($this->migrationTable)->insert([
            'module' => $moduleName,
            'migration' => $migrationFile,
            'batch' => $batchNumber ?? $this->getNextBatch(),
            'executed_at' => now(),
        ]);
    }

    /**
     * Remove migration record
     *
     * @param string $moduleName
     * @param string $migrationFile
     * @return void
     */
    protected function removeMigrationRecord(string $moduleName, string $migrationFile): void {
        DB::table($this->migrationTable)
            ->where('module', $moduleName)
            ->where('migration', $migrationFile)
            ->delete();
    }

    /**
     * Get the next batch number
     *
     * @return int
     */
    protected function getNextBatch(): int {
        $lastBatch = DB::table($this->migrationTable)->max('batch');
        return $lastBatch ? $lastBatch + 1 : 1;
    }
}

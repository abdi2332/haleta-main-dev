<?php

namespace App\Console\Commands;

use App\Services\ModuleDiscoveryService;
use App\Services\ModuleMigrationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ModuleMigrateBatchRollbackCommand extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'module:migrate:rollback-batch 
                            {module : The name of the module to rollback}
                            {--batch= : The specific batch number to rollback}
                            {--last-batch : Rollback the last batch}
                            {--force : Force the operation to run without confirmation}
                            {--dry-run : Show which migrations would be rolled back without actually rolling them back}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Rollback migrations for a specific module by batch number';

    /**
     * The module migration service.
     *
     * @var \App\Services\ModuleMigrationService
     */
    protected $migrationService;

    /**
     * The module discovery service.
     *
     * @var \App\Services\ModuleDiscoveryService
     */
    protected $moduleDiscovery;

    /**
     * Create a new command instance.
     *
     * @param  \App\Services\ModuleMigrationService  $migrationService
     * @param  \App\Services\ModuleDiscoveryService  $moduleDiscovery
     * @return void
     */
    public function __construct(
        ModuleMigrationService $migrationService,
        ModuleDiscoveryService $moduleDiscovery
    ) {
        parent::__construct();
        $this->migrationService = $migrationService;
        $this->moduleDiscovery = $moduleDiscovery;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle() {
        $moduleName = $this->argument('module');
        $batchNumber = $this->option('batch');
        $lastBatch = $this->option('last-batch');
        $dryRun = $this->option('dry-run');

        // Verify module exists and is enabled
        if (!$this->moduleDiscovery->moduleExists($moduleName)) {
            $this->error("Module [{$moduleName}] does not exist.");
            return 1;
        }

        if (!$this->moduleDiscovery->checkModuleEnabled($moduleName)) {
            $this->error("Module [{$moduleName}] is not enabled.");
            return 1;
        }

        // Determine batch number to rollback
        if ($lastBatch) {
            $batchNumber = $this->getLastBatchNumber($moduleName);
            if (!$batchNumber) {
                $this->info("No batches found for module [{$moduleName}].");
                return 0;
            }
        } elseif (!$batchNumber) {
            $this->error("You must specify either --batch or --last-batch option.");
            return 1;
        }

        // Get migrations in the specified batch
        $migrationsInBatch = $this->getMigrationsInBatch($moduleName, $batchNumber);

        if (empty($migrationsInBatch)) {
            $this->info("No migrations found in batch {$batchNumber} for module [{$moduleName}].");
            return 0;
        }

        // Show migrations to rollback
        $this->info("Migrations to rollback for module [{$moduleName}] in batch {$batchNumber}:");
        foreach ($migrationsInBatch as $migration) {
            $this->line("  - " . $migration->migration);
        }

        // Confirm rollback or use force option
        if (!$dryRun && !$this->option('force')) {
            if (!$this->confirm("Do you want to rollback " . count($migrationsInBatch) . " migrations from batch {$batchNumber}?")) {
                $this->info('Rollback cancelled.');
                return 0;
            }
        }

        // Run rollback
        $results = $this->rollbackBatch($moduleName, $migrationsInBatch, $dryRun);

        // Show results
        if ($dryRun) {
            $this->info("Dry run completed. " . count($results) . " migrations would be rolled back.");
        } else {
            $success = count(array_filter($results, fn ($r) => $r['success']));
            $failed = count(array_filter($results, fn ($r) => !$r['success']));

            $this->info("Rollback completed: {$success} succeeded, {$failed} failed.");

            if ($failed > 0) {
                $this->warn("Failed rollbacks:");
                foreach ($results as $result) {
                    if (!$result['success']) {
                        $this->error("  - {$result['migration']}: {$result['message']}");
                    }
                }
                return 1;
            }
        }

        return 0;
    }

    /**
     * Get the last batch number for a module
     *
     * @param string $moduleName
     * @return int|null
     */
    protected function getLastBatchNumber(string $moduleName): ?int {
        return DB::table('module_migrations')
            ->where('module', $moduleName)
            ->max('batch');
    }

    /**
     * Get migrations in a specific batch
     *
     * @param string $moduleName
     * @param int $batchNumber
     * @return array
     */
    protected function getMigrationsInBatch(string $moduleName, int $batchNumber): array {
        return DB::table('module_migrations')
            ->where('module', $moduleName)
            ->where('batch', $batchNumber)
            ->orderBy('migration', 'desc') // Reverse order for rollback
            ->get()
            ->toArray();
    }

    /**
     * Rollback migrations in a batch
     *
     * @param string $moduleName
     * @param array $migrations
     * @param bool $dryRun
     * @return array
     */
    protected function rollbackBatch(string $moduleName, array $migrations, bool $dryRun = false): array {
        $results = [];

        foreach ($migrations as $migrationRecord) {
            $migrationFile = $migrationRecord->migration;

            // Get the full migration info
            $allMigrations = $this->migrationService->getModuleMigrations($moduleName);
            $migrationInfo = collect($allMigrations)->firstWhere('file', $migrationFile);

            if (!$migrationInfo) {
                $results[] = [
                    'migration' => $migrationFile,
                    'module' => $moduleName,
                    'action' => 'migration_file_not_found',
                    'success' => false,
                    'message' => 'Migration file not found',
                ];
                continue;
            }

            if (!$dryRun) {
                // Execute rollback
                try {
                    $migrationInstance = require $migrationInfo['path'];
                    if (!$migrationInstance instanceof \Illuminate\Database\Migrations\Migration) {
                        throw new \Exception("Migration file must return an instance of Migration");
                    }

                    // Execute the down method
                    $migrationInstance->down();

                    // Remove from tracking table
                    DB::table('module_migrations')
                        ->where('module', $moduleName)
                        ->where('migration', $migrationFile)
                        ->delete();

                    $results[] = [
                        'migration' => $migrationFile,
                        'module' => $moduleName,
                        'action' => 'rolled_back',
                        'success' => true,
                        'message' => 'Migration rolled back successfully',
                    ];

                } catch (\Exception $e) {
                    $results[] = [
                        'migration' => $migrationFile,
                        'module' => $moduleName,
                        'action' => 'rollback_failed',
                        'success' => false,
                        'message' => $e->getMessage(),
                    ];
                }
            } else {
                $results[] = [
                    'migration' => $migrationFile,
                    'module' => $moduleName,
                    'action' => 'would_rollback',
                    'success' => true,
                    'message' => 'Would be rolled back',
                ];
            }
        }

        return $results;
    }
}
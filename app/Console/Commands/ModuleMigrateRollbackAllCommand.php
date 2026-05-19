<?php

namespace App\Console\Commands;

use App\Services\ModuleDiscoveryService;
use App\Services\ModuleMigrationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ModuleMigrateRollbackAllCommand extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'module:migrate:rollback-all 
                            {--step=0 : Number of migrations to rollback per module (0 = all)}
                            {--batch=0 : Number of batches to rollback per module (0 = all)}
                            {--force : Force the operation to run without confirmation}
                            {--dry-run : Show which migrations would be rolled back without actually rolling them back}
                            {--reverse-order : Rollback modules in reverse dependency order}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Rollback migrations for all enabled modules';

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
        $stepCount = max(0, (int) $this->option('step'));
        $batchCount = max(0, (int) $this->option('batch'));
        $dryRun = $this->option('dry-run');
        $reverseOrder = $this->option('reverse-order');

        // Get enabled modules
        $modules = $this->moduleDiscovery->getEnabledModulesInOrder();

        if (empty($modules)) {
            $this->info('No enabled modules found.');
            return 0;
        }

        // Reverse order if requested (useful for rolling back dependencies first)
        if ($reverseOrder) {
            $modules = array_reverse($modules);
            $this->info('Rolling back modules in reverse dependency order.');
        }

        // Collect all migrations to rollback
        $rollbackPlan = $this->buildRollbackPlan($modules, $stepCount, $batchCount);

        if (empty($rollbackPlan['modules'])) {
            $this->info('No executed migrations found to rollback.');
            return 0;
        }

        // Show rollback plan
        $this->displayRollbackPlan($rollbackPlan, $dryRun);

        // Confirm rollback or use force option
        if (!$dryRun && !$this->option('force')) {
            $totalMigrations = $rollbackPlan['total_migrations'];
            if (!$this->confirm("Do you want to rollback {$totalMigrations} migrations across " . count($rollbackPlan['modules']) . " modules?")) {
                $this->info('Rollback cancelled.');
                return 0;
            }
        }

        // Execute rollback
        if (!$dryRun) {
            $results = $this->executeRollbackPlan($rollbackPlan['modules']);
            $this->displayResults($results);

            // Return error code if any failures
            $totalFailed = array_sum(array_column($results, 'failed'));
            return $totalFailed > 0 ? 1 : 0;
        } else {
            $this->info("Dry run completed. {$rollbackPlan['total_migrations']} migrations would be rolled back.");
            return 0;
        }
    }

    /**
     * Build rollback plan for all modules
     *
     * @param array $modules
     * @param int $stepCount
     * @param int $batchCount
     * @return array
     */
    protected function buildRollbackPlan(array $modules, int $stepCount, int $batchCount): array {
        $plan = [
            'modules' => [],
            'total_migrations' => 0,
            'rollback_type' => $this->determineRollbackType($stepCount, $batchCount),
        ];

        foreach ($modules as $module) {
            $moduleName = $module['name'];
            $migrations = $this->migrationService->getModuleMigrations($moduleName);
            $executedMigrations = array_filter($migrations, fn ($migration) => $migration['executed']);

            if (empty($executedMigrations)) {
                continue; // Skip modules with no executed migrations
            }

            $migrationsToRollback = $this->selectMigrationsToRollback(
                $executedMigrations,
                $stepCount,
                $batchCount,
                $moduleName
            );

            if (!empty($migrationsToRollback)) {
                $plan['modules'][$moduleName] = [
                    'migrations' => $migrationsToRollback,
                    'count' => count($migrationsToRollback),
                ];
                $plan['total_migrations'] += count($migrationsToRollback);
            }
        }

        return $plan;
    }

    /**
     * Select migrations to rollback based on criteria
     *
     * @param array $executedMigrations
     * @param int $stepCount
     * @param int $batchCount
     * @param string $moduleName
     * @return array
     */
    protected function selectMigrationsToRollback(array $executedMigrations, int $stepCount, int $batchCount, string $moduleName): array {
        // Sort in reverse order for rollback
        $executedMigrations = array_reverse($executedMigrations);

        if ($stepCount > 0) {
            // Rollback by step count
            return array_slice($executedMigrations, 0, $stepCount);
        } elseif ($batchCount > 0) {
            // Rollback by batch count
            return $this->selectMigrationsByBatchCount($moduleName, $batchCount);
        } else {
            // Rollback all
            return $executedMigrations;
        }
    }

    /**
     * Select migrations by batch count
     *
     * @param string $moduleName
     * @param int $batchCount
     * @return array
     */
    protected function selectMigrationsByBatchCount(string $moduleName, int $batchCount): array {
        // Get the last N batches
        $batches = DB::table('module_migrations')
            ->where('module', $moduleName)
            ->select('batch')
            ->distinct()
            ->orderBy('batch', 'desc')
            ->limit($batchCount)
            ->pluck('batch')
            ->toArray();

        if (empty($batches)) {
            return [];
        }

        // Get migrations in these batches
        $migrationRecords = DB::table('module_migrations')
            ->where('module', $moduleName)
            ->whereIn('batch', $batches)
            ->orderBy('migration', 'desc') // Reverse order for rollback
            ->get();

        // Convert to the format expected by the migration service
        $allMigrations = $this->migrationService->getModuleMigrations($moduleName);
        $migrationsToRollback = [];

        foreach ($migrationRecords as $record) {
            $migrationInfo = collect($allMigrations)->firstWhere('file', $record->migration);
            if ($migrationInfo && $migrationInfo['executed']) {
                $migrationsToRollback[] = $migrationInfo;
            }
        }

        return $migrationsToRollback;
    }

    /**
     * Determine rollback type for display
     *
     * @param int $stepCount
     * @param int $batchCount
     * @return string
     */
    protected function determineRollbackType(int $stepCount, int $batchCount): string {
        if ($stepCount > 0) {
            return "last {$stepCount} migration(s) per module";
        } elseif ($batchCount > 0) {
            return "last {$batchCount} batch(es) per module";
        } else {
            return "all migrations";
        }
    }

    /**
     * Display rollback plan
     *
     * @param array $plan
     * @param bool $dryRun
     * @return void
     */
    protected function displayRollbackPlan(array $plan, bool $dryRun): void {
        $action = $dryRun ? 'Would rollback' : 'Planning to rollback';
        $this->info("{$action} {$plan['rollback_type']}:");
        $this->line('');

        foreach ($plan['modules'] as $moduleName => $moduleData) {
            $this->line("<comment>{$moduleName}</comment> ({$moduleData['count']} migrations):");
            foreach ($moduleData['migrations'] as $migration) {
                $this->line("  - {$migration['file']}");
            }
            $this->line('');
        }

        $this->info("Total: {$plan['total_migrations']} migrations across " . count($plan['modules']) . " modules");
    }

    /**
     * Execute rollback plan
     *
     * @param array $moduleData
     * @return array
     */
    protected function executeRollbackPlan(array $moduleData): array {
        $results = [];

        foreach ($moduleData as $moduleName => $data) {
            $this->line("Rolling back module: <comment>{$moduleName}</comment>");

            $moduleResults = [];
            $successCount = 0;
            $failCount = 0;

            foreach ($data['migrations'] as $migration) {
                try {
                    // Execute rollback
                    $migrationInstance = require $migration['path'];
                    if (!$migrationInstance instanceof \Illuminate\Database\Migrations\Migration) {
                        throw new \Exception("Migration file must return an instance of Migration");
                    }

                    // Execute the down method
                    $migrationInstance->down();

                    // Remove from tracking table
                    DB::table('module_migrations')
                        ->where('module', $moduleName)
                        ->where('migration', $migration['file'])
                        ->delete();

                    $this->line("  <info>✓</info> {$migration['file']}");
                    $successCount++;

                } catch (\Exception $e) {
                    $this->line("  <error>✗</error> {$migration['file']}: {$e->getMessage()}");
                    $failCount++;
                }
            }

            $results[$moduleName] = [
                'total' => count($data['migrations']),
                'succeeded' => $successCount,
                'failed' => $failCount,
            ];
        }

        return $results;
    }

    /**
     * Display rollback results
     *
     * @param array $results
     * @return void
     */
    protected function displayResults(array $results): void {
        $this->line('');
        $this->info('Rollback Summary:');

        $totalMigrations = 0;
        $totalSucceeded = 0;
        $totalFailed = 0;

        foreach ($results as $moduleName => $result) {
            $status = $result['failed'] > 0 ? '<error>FAILED</error>' : '<info>SUCCESS</info>';
            $this->line("  {$moduleName}: {$result['succeeded']} succeeded, {$result['failed']} failed [{$status}]");

            $totalMigrations += $result['total'];
            $totalSucceeded += $result['succeeded'];
            $totalFailed += $result['failed'];
        }

        $this->line('');

        if ($totalFailed > 0) {
            $this->error("Overall: {$totalSucceeded} succeeded, {$totalFailed} failed out of {$totalMigrations} total migrations.");
        } else {
            $this->info("All rollbacks completed successfully: {$totalSucceeded} migrations rolled back.");
        }
    }
}
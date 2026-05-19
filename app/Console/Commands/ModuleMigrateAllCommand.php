<?php

namespace App\Console\Commands;

use App\Services\ModuleDiscoveryService;
use App\Services\ModuleMigrationService;
use Illuminate\Console\Command;

class ModuleMigrateAllCommand extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'module:migrate:all
                            {--force : Force the operation to run without confirmation}
                            {--dry-run : Show which migrations would run without actually running them}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run migrations for all modules in dependency order';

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
        $dryRun = $this->option('dry-run');

        $enabledModules = $this->moduleDiscovery->getEnabledModulesInOrder();

        if (empty($enabledModules)) {
            consoleError('No enabled modules found.');
            return 0;
        }

        consoleInfo('Module load order: ' . implode(' → ', array_column($enabledModules, 'name')));

        // Get pending migrations for all modules
        $allPendingMigrations = 0;
        $modulesPendingMigrations = [];

        foreach ($enabledModules as $module) {
            $migrations = $this->migrationService->getModuleMigrations($module['name']);
            $pendingMigrations = array_filter($migrations, fn ($migration) => !$migration['executed']);

            if (!empty($pendingMigrations)) {
                $modulesPendingMigrations[$module['name']] = $pendingMigrations;
                $allPendingMigrations += count($pendingMigrations);
            }
        }

        if ($allPendingMigrations === 0) {
            consoleError('Nothing to migrate. All modules are up to date.');
            return 0;
        }

        // Show pending migrations
        consoleInfo("Pending migrations ({$allPendingMigrations} total):");
        foreach ($modulesPendingMigrations as $moduleName => $migrations) {
            $this->line("  <comment>{$moduleName}</comment> (" . count($migrations) . " migrations):");
            foreach ($migrations as $migration) {
                $this->line("    - " . $migration['file']);
            }
        }

        // Confirm migration or use force option
        if (!$dryRun && !$this->option('force')) {
            if (!$this->confirm("Do you want to run {$allPendingMigrations} migrations?")) {
                consoleError('Migration cancelled.');
                return 0;
            }
        }

        // Run migrations for all modules
        $allResults = $this->migrationService->migrateAllModules($dryRun);

        // Show results
        if ($dryRun) {
            $totalWouldExecute = array_sum(array_map('count', $allResults));
            consoleSuccess("Dry run completed. {$totalWouldExecute} migrations would be executed.");
        } else {
            $totalSuccess = 0;
            $totalFailed = 0;

            foreach ($allResults as $moduleName => $results) {
                $success = count(array_filter($results, fn ($r) => $r['success']));
                $failed = count(array_filter($results, fn ($r) => !$r['success']));

                $totalSuccess += $success;
                $totalFailed += $failed;

                if ($success > 0) {
                    consoleSuccess("  {$moduleName}: {$success} migrations executed");
                }

                if ($failed > 0) {
                    consoleError("  {$moduleName}: {$failed} migrations failed");
                    foreach ($results as $result) {
                        if (!$result['success']) {
                            consoleWarn("    - {$result['migration']}: {$result['message']}");
                        }
                    }
                }
            }

            consoleSuccess("Migration completed: {$totalSuccess} succeeded, {$totalFailed} failed.");

            if ($totalFailed > 0) {
                return 1;
            }
        }

        return 0;
    }
}
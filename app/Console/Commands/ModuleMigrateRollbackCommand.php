<?php

namespace App\Console\Commands;

use App\Services\ModuleDiscoveryService;
use App\Services\ModuleMigrationService;
use Illuminate\Console\Command;

class ModuleMigrateRollbackCommand extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'module:migrate:rollback 
                            {module : The name of the module to rollback}
                            {--step=1 : The number of migrations to rollback}
                            {--force : Force the operation to run without confirmation}
                            {--dry-run : Show which migrations would be rolled back without actually rolling them back}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Rollback the database migrations for a specific module';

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
        $steps = max(1, (int) $this->option('step'));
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

        // Get executed migrations
        $migrations = $this->migrationService->getModuleMigrations($moduleName);
        $executedMigrations = array_filter($migrations, fn ($migration) => $migration['executed']);

        if (empty($executedMigrations)) {
            $this->info("No executed migrations found for module [{$moduleName}].");
            return 0;
        }

        // Sort in reverse order for rollback and limit by steps
        $executedMigrations = array_reverse($executedMigrations);
        $migrationsToRollback = array_slice($executedMigrations, 0, $steps);

        // Show migrations to rollback
        $this->info("Migrations to rollback for module [{$moduleName}] (last {$steps} migration(s)):");
        foreach ($migrationsToRollback as $migration) {
            $this->line("  - " . $migration['file']);
        }

        // Confirm rollback or use force option
        if (!$dryRun && !$this->option('force')) {
            if (!$this->confirm("Do you want to rollback " . count($migrationsToRollback) . " migrations?")) {
                $this->info('Rollback cancelled.');
                return 0;
            }
        }

        // Run rollback
        $results = $this->migrationService->rollbackModule($moduleName, $steps, $dryRun);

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
}
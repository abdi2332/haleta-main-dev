<?php

namespace App\Console\Commands;

use App\Services\ModuleDiscoveryService;
use App\Services\ModuleMigrationService;
use Illuminate\Console\Command;

class ModuleMigrateCommand extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'module:migrate 
                            {module : The name of the module to migrate}
                            {--force : Force the operation to run without confirmation}
                            {--dry-run : Show which migrations would run without actually running them}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run the database migrations for a specific module';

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
        $dryRun = $this->option('dry-run');

        // Verify module exists and is enabled
        if (!$this->moduleDiscovery->moduleExists($moduleName)) {
            consoleError("Module [{$moduleName}] does not exist.");
            return 1;
        }

        if (!$this->moduleDiscovery->checkModuleEnabled($moduleName)) {
            consoleError("Module [{$moduleName}] is not enabled.");
            return 1;
        }

        // Get pending migrations
        $migrations = $this->migrationService->getModuleMigrations($moduleName);
        $pendingMigrations = array_filter($migrations, fn ($migration) => !$migration['executed']);

        if (empty($pendingMigrations)) {
            consoleWarn("Nothing to migrate for module [{$moduleName}].");
            return 0;
        }

        // Show pending migrations
        consoleInfo("Pending migrations for module [{$moduleName}]:");
        foreach ($pendingMigrations as $migration) {
            $this->line("  - " . $migration['file']);
        }

        // Confirm migration or use force option
        if (!$dryRun && !$this->option('force')) {
            if (!$this->confirm("Do you want to run " . count($pendingMigrations) . " migrations?")) {
                consoleWarn('Migration cancelled.');
                return 0;
            }
        }

        // Run migrations
        $results = $this->migrationService->migrateModule($moduleName, $dryRun);

        // Show results
        if ($dryRun) {
            consoleSuccess("Dry run completed. " . count($results) . " migrations would be executed.");
        } else {
            $success = count(array_filter($results, fn ($r) => $r['success']));
            $failed = count(array_filter($results, fn ($r) => !$r['success']));

            consoleSuccess("Migration completed: {$success} succeeded, {$failed} failed.");

            if ($failed > 0) {
                consoleError("Failed migrations:");
                foreach ($results as $result) {
                    if (!$result['success']) {
                        consoleWarn("  - {$result['migration']}: {$result['message']}");
                    }
                }
                return 1;
            }
        }

        return 0;
    }
}
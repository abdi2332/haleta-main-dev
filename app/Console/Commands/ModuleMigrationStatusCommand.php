<?php

namespace App\Console\Commands;

use App\Services\ModuleDiscoveryService;
use App\Services\ModuleMigrationService;
use Illuminate\Console\Command;

class ModuleMigrationStatusCommand extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'module:migrate:status 
                            {module? : The name of the module to check (optional)}
                            {--table : Display as a table instead of summary}
                            {--show-batches : Show batch information for migrations}
                            {--pending : Show only pending migrations}
                            {--executed : Show only executed migrations}
                            {--summary : Show summary only}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Show migration status for modules';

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
        $showPendingOnly = $this->option('pending');
        $showExecutedOnly = $this->option('executed');
        $showSummaryOnly = $this->option('summary');
        $showBatches = $this->option('show-batches');

        if ($moduleName) {
            // Show status for specific module
            if (!$this->moduleDiscovery->moduleExists($moduleName)) {
                $this->error("Module [{$moduleName}] does not exist.");
                return 1;
            }

            if (!$this->moduleDiscovery->checkModuleEnabled($moduleName)) {
                $this->warn("Module [{$moduleName}] is not enabled.");
            }

            $this->showModuleMigrationStatus($moduleName, $showPendingOnly, $showExecutedOnly, $showSummaryOnly);

            // Show batch information if requested
            if ($showBatches) {
                $this->showBatchInformation($moduleName);
            }
        } else {
            // Show status for all modules
            $this->showAllModulesMigrationStatus($showPendingOnly, $showExecutedOnly, $showSummaryOnly);

            // Show batch information for all modules if requested
            if ($showBatches) {
                $this->showAllBatchInformation();
            }
        }

        return 0;
    }

    /**
     * Show migration status for a specific module
     *
     * @param string $moduleName
     * @param bool $showPendingOnly
     * @param bool $showExecutedOnly
     * @param bool $showSummaryOnly
     * @return void
     */
    protected function showModuleMigrationStatus(string $moduleName, bool $showPendingOnly, bool $showExecutedOnly, bool $showSummaryOnly): void {
        $migrations = $this->migrationService->getModuleMigrations($moduleName);

        if (empty($migrations)) {
            $this->info("No migrations found for module [{$moduleName}].");
            return;
        }

        $executed = array_filter($migrations, fn ($m) => $m['executed']);
        $pending = array_filter($migrations, fn ($m) => !$m['executed']);

        $this->info("Migration status for module [{$moduleName}]:");
        $this->line("  Total: " . count($migrations));
        $this->line("  Executed: " . count($executed));
        $this->line("  Pending: " . count($pending));

        if ($showSummaryOnly) {
            return;
        }

        // Show migrations based on filter options
        $migrationsToShow = $migrations;

        if ($showPendingOnly) {
            $migrationsToShow = $pending;
            $this->line("\nPending migrations:");
        } elseif ($showExecutedOnly) {
            $migrationsToShow = $executed;
            $this->line("\nExecuted migrations:");
        } else {
            $this->line("\nAll migrations:");
        }

        if (empty($migrationsToShow)) {
            $this->line("  None");
            return;
        }

        $headers = ['Migration', 'Status'];
        $rows = [];

        foreach ($migrationsToShow as $migration) {
            $status = $migration['executed'] ? '<info>Executed</info>' : '<comment>Pending</comment>';
            $rows[] = [$migration['file'], $status];
        }

        $this->table($headers, $rows);
    }

    /**
     * Show migration status for all modules
     *
     * @param bool $showPendingOnly
     * @param bool $showExecutedOnly
     * @param bool $showSummaryOnly
     * @return void
     */
    protected function showAllModulesMigrationStatus(bool $showPendingOnly, bool $showExecutedOnly, bool $showSummaryOnly): void {
        $status = $this->migrationService->getMigrationStatus();

        if (empty($status)) {
            $this->info('No modules with migrations found.');
            return;
        }

        $this->info('Migration status for all modules:');

        if ($showSummaryOnly) {
            $headers = ['Module', 'Total', 'Executed', 'Pending'];
            $rows = [];

            foreach ($status as $moduleName => $moduleStatus) {
                $rows[] = [
                    $moduleName,
                    $moduleStatus['total'],
                    $moduleStatus['executed'],
                    $moduleStatus['pending'],
                ];
            }

            $this->table($headers, $rows);
            return;
        }

        foreach ($status as $moduleName => $moduleStatus) {
            $this->line("\n<comment>{$moduleName}</comment> (Total: {$moduleStatus['total']}, Executed: {$moduleStatus['executed']}, Pending: {$moduleStatus['pending']})");

            $migrationsToShow = $moduleStatus['migrations'];

            if ($showPendingOnly) {
                $migrationsToShow = array_filter($migrationsToShow, fn ($m) => !$m['executed']);
            } elseif ($showExecutedOnly) {
                $migrationsToShow = array_filter($migrationsToShow, fn ($m) => $m['executed']);
            }

            if (empty($migrationsToShow)) {
                $this->line("  No migrations to show");
                continue;
            }

            foreach ($migrationsToShow as $migration) {
                $status = $migration['executed'] ? '[✓]' : '[ ]';
                $this->line("  {$status} {$migration['file']}");
            }
        }
    }

    /**
     * Show batch information for a specific module
     *
     * @param string $moduleName
     * @return void
     */
    protected function showBatchInformation(string $moduleName): void {
        $batches = \Illuminate\Support\Facades\DB::table('module_migrations')
            ->where('module', $moduleName)
            ->select('batch', \Illuminate\Support\Facades\DB::raw('COUNT(*) as count'), \Illuminate\Support\Facades\DB::raw('MIN(executed_at) as first_executed'), \Illuminate\Support\Facades\DB::raw('MAX(executed_at) as last_executed'))
            ->groupBy('batch')
            ->orderBy('batch')
            ->get();

        if ($batches->isEmpty()) {
            $this->line("\nNo batch information available for module [{$moduleName}].");
            return;
        }

        $this->line("\nBatch Information for [{$moduleName}]:");

        $headers = ['Batch', 'Migrations', 'First Executed', 'Last Executed'];
        $rows = [];

        foreach ($batches as $batch) {
            $rows[] = [
                $batch->batch,
                $batch->count,
                $batch->first_executed ? \Carbon\Carbon::parse($batch->first_executed)->format('Y-m-d H:i:s') : 'N/A',
                $batch->last_executed ? \Carbon\Carbon::parse($batch->last_executed)->format('Y-m-d H:i:s') : 'N/A',
            ];
        }

        $this->table($headers, $rows);

        // Show migrations in each batch
        foreach ($batches as $batch) {
            $migrationsInBatch = \Illuminate\Support\Facades\DB::table('module_migrations')
                ->where('module', $moduleName)
                ->where('batch', $batch->batch)
                ->orderBy('migration')
                ->pluck('migration');

            $this->line("\nBatch {$batch->batch} migrations:");
            foreach ($migrationsInBatch as $migration) {
                $this->line("  - {$migration}");
            }
        }
    }

    /**
     * Show batch information for all modules
     *
     * @return void
     */
    protected function showAllBatchInformation(): void {
        $enabledModules = $this->moduleDiscovery->getEnabledModules();

        foreach ($enabledModules as $module) {
            $this->showBatchInformation($module['name']);
        }
    }
}

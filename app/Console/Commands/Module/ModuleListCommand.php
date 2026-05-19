<?php

namespace App\Console\Commands\Module;

use App\Services\ModuleDiscoveryService;
use Illuminate\Console\Command;

class ModuleListCommand extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'module:list 
                            {--enabled : Show only enabled modules}
                            {--disabled : Show only disabled modules}
                            {--dependencies : Show module dependencies}
                            {--stats : Show module statistics}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'List all available modules';

    /**
     * Execute the console command.
     */
    public function handle() {
        if ($this->option('stats')) {
            $this->showStatistics();
            return;
        }

        $modules = ModuleDiscoveryService::getModules();

        if ($this->option('enabled')) {
            $modules = ModuleDiscoveryService::getEnabledModules();
        } elseif ($this->option('disabled')) {
            $allModules = ModuleDiscoveryService::getModules();
            $modules = array_filter($allModules, function ($module) {
                return $module['enabled'] === false;
            });
        }

        if (empty($modules)) {
            $this->components->info("No modules found.");
            return;
        }

        $this->displayModules($modules);

        if ($this->option('dependencies')) {
            $this->newLine();
            $this->showDependencyTree();
        }
    }

    /**
     * Display modules in a table
     *
     * @param array $modules
     * @return void
     */
    protected function displayModules(array $modules): void {
        $headers = ['Name', 'Description', 'Version', 'Status', 'Dependencies'];
        $rows = [];

        foreach ($modules as $moduleName => $module) {
            $status = $module['enabled'] ? '<fg=green>Enabled</>' : '<fg=red>Disabled</>';
            $dependencies = empty($module['dependencies'])
                ? '<fg=gray>None</>'
                : implode(', ', $module['dependencies']);

            $rows[] = [
                $moduleName,
                $module['description'] ?: '<fg=gray>No description</>',
                $module['version'],
                $status,
                $dependencies,
            ];
        }

        $this->table($headers, $rows);
    }

    /**
     * Show module statistics
     *
     * @return void
     */
    protected function showStatistics(): void {
        $stats = ModuleDiscoveryService::getModuleStatistics();

        $this->components->info("Module Statistics:");
        $this->newLine();

        $this->line("  <fg=blue>Total Modules:</> {$stats['total_modules']}");
        $this->line("  <fg=green>Enabled:</> {$stats['enabled_modules']}");
        $this->line("  <fg=red>Disabled:</> {$stats['disabled_modules']}");
        $this->line("  <fg=yellow>With Dependencies:</> {$stats['modules_with_dependencies']}");

        $this->newLine();

        try {
            $order = ModuleDiscoveryService::getModulesInOrder();
            $this->line("  <fg=cyan>Load Order:</> " . implode(' → ', $order));
        } catch (\Exception $e) {
            $this->components->error("Dependency Error: " . $e->getMessage());
        }
    }

    /**
     * Show dependency tree
     *
     * @return void
     */
    protected function showDependencyTree(): void {
        $this->components->info("Module Dependency Tree:");
        $this->newLine();

        $tree = ModuleDiscoveryService::getDependencyTree();

        foreach ($tree as $moduleName => $info) {
            $this->line("  <fg=cyan>{$moduleName}</>");

            if (!empty($info['dependencies'])) {
                $this->line("    <fg=yellow>Depends on:</> " . implode(', ', $info['dependencies']));
            }

            if (!empty($info['dependents'])) {
                $this->line("    <fg=green>Required by:</> " . implode(', ', $info['dependents']));
            }

            if (empty($info['dependencies']) && empty($info['dependents'])) {
                $this->line("    <fg=gray>No dependencies</>");
            }

            $this->newLine();
        }
    }
}
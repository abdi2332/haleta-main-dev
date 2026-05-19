<?php

namespace App\Console\Commands\Module;

use App\Services\ModuleDiscoveryService;
use Illuminate\Support\Facades\File;

class ModuleToggleCommand extends ModuleCommand {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'module:toggle {module} {action} 
                            {--force : Force the operation without dependency checks}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Enable or disable a module (action: enable|disable)';

    /**
     * Execute the console command.
     */
    public function handle() {
        $module = $this->argument('module');
        $action = $this->argument('action');

        if (!in_array($action, ['enable', 'disable'])) {
            $this->components->error("Invalid action. Use 'enable' or 'disable'.");
            return 1;
        }

        $this->validateModule($module);

        if ($action === 'enable') {
            return $this->enableModule($module);
        } else {
            return $this->disableModule($module);
        }
    }

    /**
     * Enable a module
     *
     * @param string $moduleName
     * @return int
     */
    protected function enableModule(string $moduleName): int {
        $moduleInfo = ModuleDiscoveryService::getModule($moduleName);

        if (!$moduleInfo) {
            $this->components->error("Module [{$moduleName}] not found.");
            return 1;
        }

        if ($moduleInfo['enabled']) {
            $this->components->info("Module [{$moduleName}] is already enabled.");
            return 0;
        }

        // Check dependencies
        if (!$this->option('force')) {
            $dependencies = $moduleInfo['dependencies'] ?? [];
            $missingDependencies = [];

            foreach ($dependencies as $dependency) {
                if (!ModuleDiscoveryService::isModuleEnabled($dependency)) {
                    $missingDependencies[] = $dependency;
                }
            }

            if (!empty($missingDependencies)) {
                $this->components->error("Cannot enable module [{$moduleName}]. Missing or disabled dependencies: " . implode(', ', $missingDependencies));
                $this->line("Use --force to enable anyway, or enable the dependencies first.");
                return 1;
            }
        }

        // Enable the module
        $configPath = $moduleInfo['path'] . '/module.json';
        $config = json_decode(File::get($configPath), true);
        $config['enabled'] = true;

        File::put($configPath, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        // Clear cache
        ModuleDiscoveryService::clearCache();

        $this->components->info("Module [{$moduleName}] has been enabled.");

        // Show modules that can now be enabled
        $this->showEnableableModules($moduleName);

        return 0;
    }

    /**
     * Disable a module
     *
     * @param string $moduleName
     * @return int
     */
    protected function disableModule(string $moduleName): int {
        $moduleInfo = ModuleDiscoveryService::getModule($moduleName);

        if (!$moduleInfo) {
            $this->components->error("Module [{$moduleName}] not found.");
            return 1;
        }

        if (!$moduleInfo['enabled']) {
            $this->components->info("Module [{$moduleName}] is already disabled.");
            return 0;
        }

        // Check dependents
        if (!$this->option('force')) {
            $dependentModules = $this->getDependentModules($moduleName);

            if (!empty($dependentModules)) {
                $this->components->error("Cannot disable module [{$moduleName}]. The following modules depend on it: " . implode(', ', $dependentModules));
                $this->line("Disable those modules first, or use --force to disable anyway.");
                return 1;
            }
        }

        // Disable the module
        $configPath = $moduleInfo['path'] . '/module.json';
        $config = json_decode(File::get($configPath), true);
        $config['enabled'] = false;

        File::put($configPath, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        // Clear cache
        ModuleDiscoveryService::clearCache();

        $this->components->info("Module [{$moduleName}] has been disabled.");

        // Show warning about dependent modules if force was used
        if ($this->option('force')) {
            $dependentModules = $this->getDependentModules($moduleName, false);
            if (!empty($dependentModules)) {
                $this->components->warn("Warning: The following enabled modules may not work properly: " . implode(', ', $dependentModules));
            }
        }

        return 0;
    }

    /**
     * Get modules that depend on the given module
     *
     * @param string $moduleName
     * @param bool $enabledOnly
     * @return array
     */
    protected function getDependentModules(string $moduleName, bool $enabledOnly = true): array {
        $modules = $enabledOnly ? ModuleDiscoveryService::getEnabledModules() : ModuleDiscoveryService::getModules();
        $dependents = [];

        foreach ($modules as $name => $module) {
            $dependencies = $module['dependencies'] ?? [];
            if (in_array($moduleName, $dependencies)) {
                $dependents[] = $name;
            }
        }

        return $dependents;
    }

    /**
     * Show modules that can now be enabled
     *
     * @param string $enabledModule
     * @return void
     */
    protected function showEnableableModules(string $enabledModule): void {
        $allModules = ModuleDiscoveryService::getModules();
        $enableableModules = [];

        foreach ($allModules as $name => $module) {
            if (!$module['enabled']) {
                $dependencies = $module['dependencies'] ?? [];

                // Check if this module can now be enabled
                $canEnable = true;
                foreach ($dependencies as $dependency) {
                    if (!ModuleDiscoveryService::isModuleEnabled($dependency)) {
                        $canEnable = false;
                        break;
                    }
                }

                // Check if this module was waiting for the just-enabled module
                if ($canEnable && in_array($enabledModule, $dependencies)) {
                    $enableableModules[] = $name;
                }
            }
        }

        if (!empty($enableableModules)) {
            $this->newLine();
            $this->components->info("The following modules can now be enabled:");
            foreach ($enableableModules as $module) {
                $this->line("  - {$module}");
            }
        }
    }
}
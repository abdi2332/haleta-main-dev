<?php

namespace App\Console\Commands\Module;

use App\Services\ModuleDiscoveryService;
use App\Services\ModuleFrontendService;
use Illuminate\Console\Command;

class ModuleFrontendCommand extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'module:frontend {action} 
                            {module? : Module name for specific actions}
                            {--refresh : Refresh frontend cache}
                            {--validate : Validate frontend configurations}
                            {--show-merged : Show merged configurations}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Manage module frontend configurations (actions: routes|sidebar|paths|clear-cache)';

    /**
     * Execute the console command.
     */
    public function handle() {
        $action = $this->argument('action');
        $module = $this->argument('module');

        if ($this->option('refresh')) {
            ModuleFrontendService::refresh();
            $this->components->info("Frontend configurations refreshed.");
            return;
        }

        switch ($action) {
            case 'routes':
                $this->handleRoutes($module);
                break;

            case 'sidebar':
                $this->handleSidebar($module);
                break;

            case 'paths':
                $this->handlePaths($module);
                break;

            case 'clear-cache':
                $this->handleClearCache();
                break;

            case 'validate':
                $this->handleValidate($module);
                break;

            default:
                $this->components->error("Invalid action. Available actions: routes, sidebar, paths, clear-cache, validate");
                return 1;
        }

        return 0;
    }

    /**
     * Handle routes action
     *
     * @param string|null $module
     * @return void
     */
    protected function handleRoutes(?string $module): void {
        if ($module) {
            $this->showModuleRoutes($module);
        } else {
            if ($this->option('show-merged')) {
                $this->showMergedRoutes();
            } else {
                $this->showAllModuleRoutes();
            }
        }
    }

    /**
     * Handle sidebar action
     *
     * @param string|null $module
     * @return void
     */
    protected function handleSidebar(?string $module): void {
        if ($module) {
            $this->showModuleSidebar($module);
        } else {
            if ($this->option('show-merged')) {
                $this->showMergedSidebar();
            } else {
                $this->showAllModuleSidebars();
            }
        }
    }

    /**
     * Handle paths action
     *
     * @param string|null $module
     * @return void
     */
    protected function handlePaths(?string $module): void {
        if ($module) {
            $this->showModulePaths($module);
        } else {
            $this->showAllModulePaths();
        }
    }

    /**
     * Handle clear cache action
     *
     * @return void
     */
    protected function handleClearCache(): void {
        ModuleFrontendService::clearCache();
        ModuleDiscoveryService::clearCache();
        $this->components->info("Frontend cache cleared successfully.");
    }

    /**
     * Handle validate action
     *
     * @param string|null $module
     * @return void
     */
    protected function handleValidate(?string $module): void {
        if ($module) {
            $this->validateModule($module);
        } else {
            $this->validateAllModules();
        }
    }

    /**
     * Show routes for a specific module
     *
     * @param string $moduleName
     * @return void
     */
    protected function showModuleRoutes(string $moduleName): void {
        $moduleInfo = ModuleDiscoveryService::getModule($moduleName);
        if (!$moduleInfo) {
            $this->components->error("Module [{$moduleName}] not found.");
            return;
        }

        $this->components->info("Frontend Routes for Module: {$moduleName}");
        $this->newLine();

        $routesPath = $moduleInfo['path'] . '/config/frontend_routes.php';
        if (!file_exists($routesPath)) {
            $this->components->warn("No frontend routes configuration found for module [{$moduleName}].");
            return;
        }

        try {
            $routes = require $routesPath;
            $routesList = $routes['routes'] ?? $routes;

            if (empty($routesList)) {
                $this->line("No routes configured.");
                return;
            }

            $headers = ['Route', 'Permissions'];
            $rows = [];

            foreach ($routesList as $route => $permissions) {
                $rows[] = [
                    $route,
                    is_array($permissions) ? implode(', ', $permissions) : $permissions,
                ];
            }

            $this->table($headers, $rows);
        } catch (\Exception $e) {
            $this->components->error("Error loading routes: " . $e->getMessage());
        }
    }

    /**
     * Show merged frontend routes
     *
     * @return void
     */
    protected function showMergedRoutes(): void {
        $this->components->info("Merged Frontend Routes (Core + All Modules)");
        $this->newLine();

        $mergedConfig = ModuleFrontendService::getMergedFrontendRoutes();
        $routes = $mergedConfig['routes'] ?? [];

        if (empty($routes)) {
            $this->line("No routes found.");
            return;
        }

        $headers = ['Route', 'Permissions'];
        $rows = [];

        foreach ($routes as $route => $permissions) {
            $rows[] = [
                $route,
                is_array($permissions) ? implode(', ', $permissions) : $permissions,
            ];
        }

        $this->table($headers, $rows);

        $this->newLine();
        $this->line("Auth Redirect: " . ($mergedConfig['auth_redirect'] ?? 'Not set'));
        $this->line("Unauth Redirect: " . ($mergedConfig['unauth_redirect'] ?? 'Not set'));
    }

    /**
     * Show all module routes
     *
     * @return void
     */
    protected function showAllModuleRoutes(): void {
        $modules = ModuleDiscoveryService::getEnabledModules();

        foreach ($modules as $moduleName => $moduleInfo) {
            $this->showModuleRoutes($moduleName);
            $this->newLine();
        }
    }

    /**
     * Show merged sidebar menu
     *
     * @return void
     */
    protected function showMergedSidebar(): void {
        $this->components->info("Merged Sidebar Menu (Core + All Modules)");
        $this->newLine();

        $mergedSidebar = ModuleFrontendService::getMergedSidebarMenu();
        $this->displaySidebarStructure($mergedSidebar);
    }

    /**
     * Show sidebar for a specific module
     *
     * @param string $moduleName
     * @return void
     */
    protected function showModuleSidebar(string $moduleName): void {
        $moduleInfo = ModuleDiscoveryService::getModule($moduleName);
        if (!$moduleInfo) {
            $this->components->error("Module [{$moduleName}] not found.");
            return;
        }

        $this->components->info("Sidebar Menu for Module: {$moduleName}");
        $this->newLine();

        $menuPath = $moduleInfo['path'] . '/config/sidebar_menu.php';
        if (!file_exists($menuPath)) {
            $this->components->warn("No sidebar menu configuration found for module [{$moduleName}].");
            return;
        }

        try {
            $menu = require $menuPath;
            $this->displaySidebarStructure($menu);
        } catch (\Exception $e) {
            $this->components->error("Error loading sidebar menu: " . $e->getMessage());
        }
    }

    /**
     * Display sidebar structure
     *
     * @param array $sidebar
     * @return void
     */
    protected function displaySidebarStructure(array $sidebar): void {
        foreach ($sidebar as $section) {
            $title = $section['title'] ?? 'Untitled Section';
            $this->line("<fg=cyan>Section: {$title}</>");

            $items = $section['items'] ?? [];
            foreach ($items as $item) {
                $name = $item['name'] ?? 'Unnamed Item';
                $icon = $item['icon'] ?? '';
                $path = $item['path'] ?? '';

                $this->line("  <fg=yellow>•</> {$name}" . ($icon ? " [{$icon}]" : "") . ($path ? " → {$path}" : ""));

                // Show sub-items if they exist
                if (isset($item['subItems'])) {
                    foreach ($item['subItems'] as $subItem) {
                        $subName = $subItem['name'] ?? 'Unnamed Sub-Item';
                        $subIcon = $subItem['icon'] ?? '';
                        $subPath = $subItem['path'] ?? '';

                        $this->line("    <fg=gray>◦</> {$subName}" . ($subIcon ? " [{$subIcon}]" : "") . ($subPath ? " → {$subPath}" : ""));
                    }
                }
            }

            $this->newLine();
        }
    }

    /**
     * Show all module sidebars
     *
     * @return void
     */
    protected function showAllModuleSidebars(): void {
        $modules = ModuleDiscoveryService::getEnabledModules();

        foreach ($modules as $moduleName => $moduleInfo) {
            $this->showModuleSidebar($moduleName);
        }
    }

    /**
     * Show all module frontend paths
     *
     * @return void
     */
    protected function showAllModulePaths(): void {
        $this->components->info("Module Frontend Paths");
        $this->newLine();

        $allPaths = ModuleFrontendService::getAllFrontendPaths();

        if (empty($allPaths)) {
            $this->line("No frontend paths found.");
            return;
        }

        $headers = ['Module::Constant', 'Path'];
        $rows = [];

        foreach ($allPaths as $constant => $path) {
            $rows[] = [$constant, $path];
        }

        $this->table($headers, $rows);
    }

    /**
     * Show paths for a specific module
     *
     * @param string $moduleName
     * @return void
     */
    protected function showModulePaths(string $moduleName): void {
        $this->components->info("Frontend Paths for Module: {$moduleName}");
        $this->newLine();

        $pathsClass = "Module\\{$moduleName}\\App\\Constants\\FrontendPaths";

        if (!class_exists($pathsClass)) {
            $this->components->warn("No FrontendPaths class found for module [{$moduleName}].");
            return;
        }

        $reflection = new \ReflectionClass($pathsClass);
        $constants = $reflection->getConstants();

        if (empty($constants)) {
            $this->line("No paths defined.");
            return;
        }

        $headers = ['Constant', 'Path'];
        $rows = [];

        foreach ($constants as $name => $value) {
            $rows[] = [$name, $value];
        }

        $this->table($headers, $rows);
    }

    /**
     * Validate all modules
     *
     * @return void
     */
    protected function validateAllModules(): void {
        $this->components->info("Validating Frontend Configurations for All Modules");
        $this->newLine();

        $modules = ModuleDiscoveryService::getEnabledModules();
        $hasErrors = false;

        foreach ($modules as $moduleName => $moduleInfo) {
            $errors = ModuleFrontendService::validateModuleFrontendConfig($moduleName);

            if (empty($errors)) {
                $this->line("<fg=green>✓</> {$moduleName}: Valid");
            } else {
                $hasErrors = true;
                $this->line("<fg=red>✗</> {$moduleName}:");
                foreach ($errors as $error) {
                    $this->line("  - {$error}");
                }
            }
        }

        if (!$hasErrors) {
            $this->newLine();
            $this->components->info("All module frontend configurations are valid!");
        }
    }

    /**
     * Validate a specific module
     *
     * @param string $moduleName
     * @return void
     */
    protected function validateModule(string $moduleName): void {
        $this->components->info("Validating Frontend Configuration for Module: {$moduleName}");
        $this->newLine();

        $errors = ModuleFrontendService::validateModuleFrontendConfig($moduleName);

        if (empty($errors)) {
            $this->components->info("Module [{$moduleName}] frontend configuration is valid!");
        } else {
            $this->components->error("Module [{$moduleName}] has validation errors:");
            foreach ($errors as $error) {
                $this->line("  - {$error}");
            }
        }
    }
}
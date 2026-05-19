<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class ModuleFrontendService {
    /**
     * Cache keys for frontend configurations
     */
    public const CACHE_KEY_ROUTES = 'module_frontend_routes';
    public const CACHE_KEY_SIDEBAR = 'module_sidebar_menu';
    public const CACHE_TTL = 1; // in seconds

    /**
     * Merge all module frontend routes with core routes
     *
     * @return array
     */
    public static function getMergedFrontendRoutes(): array {
        return Cache::remember(self::CACHE_KEY_ROUTES, self::CACHE_TTL, function () {
            // Get core routes
            $coreRoutes = config('frontend_routes', []);
            $mergedRoutes = $coreRoutes['routes'] ?? [];

            // Get enabled modules
            $modules = ModuleDiscoveryService::getModulesInOrder();

            foreach ($modules as $moduleName) {
                $moduleRoutes = self::getModuleFrontendRoutes($moduleName);
                if (!empty($moduleRoutes)) {
                    $mergedRoutes = array_merge($mergedRoutes, $moduleRoutes);
                }
            }

            return [
                'routes' => $mergedRoutes,
                'auth_redirect' => $coreRoutes['auth_redirect'] ?? '/',
                'unauth_redirect' => $coreRoutes['unauth_redirect'] ?? '/login',
            ];
        });
    }

    /**
     * Merge all module sidebar menu items with core menu
     *
     * @return array
     */
    public static function getMergedSidebarMenu(): array {
        return Cache::remember(self::CACHE_KEY_SIDEBAR, self::CACHE_TTL, function () {
            // Get core sidebar menu
            $coreSidebar = config('sidebar_menu', []);

            // Get enabled modules in order
            $modules = ModuleDiscoveryService::getModulesInOrder();

            foreach ($modules as $moduleName) {
                $moduleMenu = self::getModuleSidebarMenu($moduleName);
                if (!empty($moduleMenu)) {
                    $coreSidebar = self::mergeSidebarMenus($coreSidebar, $moduleMenu);
                }
            }

            return $coreSidebar;
        });
    }

    /**
     * Get frontend routes for a specific module
     *
     * @param string $moduleName
     * @return array
     */
    protected static function getModuleFrontendRoutes(string $moduleName): array {
        $module = ModuleDiscoveryService::getModule($moduleName);
        if (!$module) {
            return [];
        }

        $routesPath = $module['path'] . '/config/frontend_routes.php';

        if (File::exists($routesPath)) {
            try {
                $routes = require $routesPath;
                return is_array($routes) ? ($routes['routes'] ?? $routes) : [];
            } catch (\Exception $e) {
                Log::warning("Failed to load frontend routes for module {$moduleName}: " . $e->getMessage());
            }
        }

        return [];
    }

    /**
     * Get sidebar menu for a specific module
     *
     * @param string $moduleName
     * @return array
     */
    protected static function getModuleSidebarMenu(string $moduleName): array {
        $module = ModuleDiscoveryService::getModule($moduleName);
        if (!$module) {
            return [];
        }

        $menuPath = $module['path'] . '/config/sidebar_menu.php';

        if (File::exists($menuPath)) {
            try {
                $menu = require $menuPath;
                return is_array($menu) ? $menu : [];
            } catch (\Exception $e) {
                Log::warning("Failed to load sidebar menu for module {$moduleName}: " . $e->getMessage());
            }
        }

        return [];
    }

    /**
     * Merge module sidebar menu with core menu
     *
     * @param array $coreMenu
     * @param array $moduleMenu
     * @return array
     */
    protected static function mergeSidebarMenus(array $coreMenu, array $moduleMenu): array {
        foreach ($moduleMenu as $moduleSection) {
            if (!isset($moduleSection['title'])) {
                continue;
            }

            $existingSectionIndex = null;

            // Look for existing section with same title
            foreach ($coreMenu as $index => $coreSection) {
                if (($coreSection['title'] ?? '') === $moduleSection['title']) {
                    $existingSectionIndex = $index;
                    break;
                }
            }

            if ($existingSectionIndex !== null) {
                // Merge items into existing section
                $existingItems = $coreMenu[$existingSectionIndex]['items'] ?? [];
                $moduleItems = $moduleSection['items'] ?? [];
                $coreMenu[$existingSectionIndex]['items'] = array_merge($existingItems, $moduleItems);
            } else {
                // Add as new section
                $coreMenu[] = $moduleSection;
            }
        }

        return $coreMenu;
    }

    /**
     * Register module frontend paths constants
     *
     * @return void
     */
    public static function registerModuleFrontendPaths(): void {
        $modules = ModuleDiscoveryService::getEnabledModules();

        foreach ($modules as $moduleName => $module) {
            $pathsFile = $module['path'] . '/app/Constants/FrontendPaths.php';

            if (File::exists($pathsFile)) {
                try {
                    require_once $pathsFile;
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::warning("Failed to load frontend paths for module {$moduleName}: " . $e->getMessage());
                }
            }
        }
    }

    /**
     * Clear frontend cache
     *
     * @return void
     */
    public static function clearCache(): void {
        Cache::forget(self::CACHE_KEY_ROUTES);
        Cache::forget(self::CACHE_KEY_SIDEBAR);
    }

    /**
     * Refresh frontend configurations
     *
     * @return void
     */
    public static function refresh(): void {
        self::clearCache();

        // Pre-warm cache
        self::getMergedFrontendRoutes();
        self::getMergedSidebarMenu();
    }

    /**
     * Get all frontend paths from all modules
     *
     * @return array
     */
    public static function getAllFrontendPaths(): array {
        $paths = [];
        $modules = ModuleDiscoveryService::getEnabledModules();

        foreach ($modules as $moduleName => $module) {
            $pathsClass = "Module\\{$moduleName}\\App\\Constants\\FrontendPaths";

            if (class_exists($pathsClass)) {
                $reflection = new \ReflectionClass($pathsClass);
                $constants = $reflection->getConstants();

                foreach ($constants as $name => $value) {
                    $paths["{$moduleName}::{$name}"] = $value;
                }
            }
        }

        return $paths;
    }

    /**
     * Validate module frontend configuration
     *
     * @param string $moduleName
     * @return array Array of validation errors
     */
    public static function validateModuleFrontendConfig(string $moduleName): array {
        $errors = [];
        $module = ModuleDiscoveryService::getModule($moduleName);

        if (!$module) {
            return ["Module {$moduleName} not found"];
        }

        // Check frontend routes
        $routesPath = $module['path'] . '/config/frontend_routes.php';
        if (File::exists($routesPath)) {
            try {
                $routes = require $routesPath;
                if (!is_array($routes)) {
                    $errors[] = "Frontend routes must return an array in {$moduleName}";
                }
            } catch (\Exception $e) {
                $errors[] = "Invalid frontend routes syntax in {$moduleName}: " . $e->getMessage();
            }
        }

        // Check sidebar menu
        $menuPath = $module['path'] . '/config/sidebar_menu.php';
        if (File::exists($menuPath)) {
            try {
                $menu = require $menuPath;
                if (!is_array($menu)) {
                    $errors[] = "Sidebar menu must return an array in {$moduleName}";
                }

                // Validate menu structure
                foreach ($menu as $section) {
                    if (!isset($section['title']) || !isset($section['items'])) {
                        $errors[] = "Invalid sidebar menu structure in {$moduleName} - missing title or items";
                    }
                }
            } catch (\Exception $e) {
                $errors[] = "Invalid sidebar menu syntax in {$moduleName}: " . $e->getMessage();
            }
        }

        return $errors;
    }
}
<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class ModuleDiscoveryService {
    /**
     * Cache for discovered modules
     *
     * @var array|null
     */
    protected static ?array $discoveredModules = null;

    /**
     * Cache for module dependency order
     *
     * @var array|null
     */
    protected static ?array $dependencyOrder = null;

    /**
     * Get all available modules with their configurations
     *
     * @return array
     */
    public static function getModules(): array {
        if (self::$discoveredModules !== null) {
            return self::$discoveredModules;
        }

        $modules = [];
        $modulesPath = base_path('modules');

        if (!File::exists($modulesPath)) {
            self::$discoveredModules = $modules;
            return $modules;
        }

        $directories = File::directories($modulesPath);

        foreach ($directories as $directory) {
            $moduleName = basename($directory);
            $moduleConfigPath = $directory . '/module.json';

            if (File::exists($moduleConfigPath)) {
                try {
                    $config = json_decode(File::get($moduleConfigPath), true);

                    if ($config && is_array($config)) {
                        $modules[$moduleName] = [
                            'name' => $config['name'] ?? $moduleName,
                            'description' => $config['description'] ?? '',
                            'version' => $config['version'] ?? '1.0.0',
                            'path' => $directory,
                            'enabled' => $config['enabled'] ?? true,
                            'dependencies' => $config['dependencies'] ?? [],
                            'providers' => $config['providers'] ?? [],
                            'config' => $config,
                        ];
                    }
                } catch (Exception $e) {
                    Log::warning("Failed to parse module configuration for {$moduleName}: " . $e->getMessage());
                }
            }
        }

        self::$discoveredModules = $modules;
        return $modules;
    }

    /**
     * Get only enabled modules
     *
     * @return array
     */
    public static function getEnabledModules(): array {
        $modules = self::getModules();

        return array_filter($modules, function ($module) {
            return $module['enabled'] === true;
        });
    }

    /**
     * Get a specific module by name
     *
     * @param string $moduleName
     * @return array|null
     */
    public static function getModule(string $moduleName): ?array {
        $modules = self::getModules();

        return $modules[$moduleName] ?? null;
    }

    /**
     * Check if a module exists and is enabled
     *
     * @param string $moduleName
     * @return bool
     */
    public static function isModuleEnabled(string $moduleName): bool {
        $module = self::getModule($moduleName);

        return $module && $module['enabled'] === true;
    }

    /**
     * Validate module dependencies
     *
     * @param array|null $modules
     * @return array Array of validation errors
     */
    public static function validateDependencies(?array $modules = null): array {
        $modules = $modules ?? self::getEnabledModules();
        $errors = [];

        foreach ($modules as $moduleName => $module) {
            $dependencies = $module['dependencies'] ?? [];

            foreach ($dependencies as $dependency) {
                if (!isset($modules[$dependency])) {
                    $errors[] = "Module '{$moduleName}' requires '{$dependency}' but it's not available or enabled";
                } elseif (!$modules[$dependency]['enabled']) {
                    $errors[] = "Module '{$moduleName}' requires '{$dependency}' but it's disabled";
                }
            }
        }

        return $errors;
    }

    /**
     * Get modules in dependency order (topological sort)
     *
     * @param bool $enabledOnly
     * @return array
     * @throws Exception
     */
    public static function getModulesInOrder(bool $enabledOnly = true): array {
        $cacheKey = $enabledOnly ? 'enabled' : 'all';

        if (self::$dependencyOrder !== null && isset(self::$dependencyOrder[$cacheKey])) {
            return self::$dependencyOrder[$cacheKey];
        }

        $modules = $enabledOnly ? self::getEnabledModules() : self::getModules();

        // Validate dependencies first
        $errors = self::validateDependencies($modules);
        if (!empty($errors)) {
            throw new Exception("Dependency validation failed:\n" . implode("\n", $errors));
        }

        // Topological sort
        $sorted = [];
        $visited = [];
        $visiting = [];

        $visit = function ($moduleName) use (&$visit, $modules, &$sorted, &$visited, &$visiting) {
            if (in_array($moduleName, $visited)) {
                return;
            }

            if (in_array($moduleName, $visiting)) {
                throw new Exception("Circular dependency detected involving module: {$moduleName}");
            }

            $visiting[] = $moduleName;

            if (isset($modules[$moduleName])) {
                $dependencies = $modules[$moduleName]['dependencies'] ?? [];

                foreach ($dependencies as $dependency) {
                    $visit($dependency);
                }

                $visited[] = $moduleName;
                $visiting = array_diff($visiting, [$moduleName]);

                if (!in_array($moduleName, $sorted)) {
                    $sorted[] = $moduleName;
                }
            }
        };

        foreach (array_keys($modules) as $moduleName) {
            $visit($moduleName);
        }

        // Cache the result
        if (self::$dependencyOrder === null) {
            self::$dependencyOrder = [];
        }
        self::$dependencyOrder[$cacheKey] = $sorted;

        return $sorted;
    }

    /**
     * Auto-load module files (AppConfig.php, PermissionList.php, etc.)
     *
     * @return void
     */
    public static function autoloadModuleFiles(): void {
        $modules = self::getEnabledModules();

        foreach ($modules as $moduleName => $module) {
            $modulePath = $module['path'];

            // Auto-load AppConfig.php if exists
            $appConfigPath = $modulePath . '/helper/AppConfig.php';
            if (File::exists($appConfigPath)) {
                require_once $appConfigPath;
            }

            // Auto-load PermissionList.php if exists
            $permissionListPath = $modulePath . '/helper/Permission/PermissionList.php';
            if (File::exists($permissionListPath)) {
                require_once $permissionListPath;
            }

            // Auto-load any other files defined in module.json
            $autoloadFiles = $module['config']['autoload_files'] ?? [];
            foreach ($autoloadFiles as $file) {
                $filePath = $modulePath . '/' . $file;
                if (File::exists($filePath)) {
                    require_once $filePath;
                }
            }
        }
    }

    /**
     * Register module service providers
     *
     * @return void
     */
    public static function registerServiceProviders(): void {
        $modules = self::getModulesInOrder();

        foreach ($modules as $moduleName) {
            $module = self::getModule($moduleName);
            if (!$module) {
                continue;
            }

            $providers = $module['providers'] ?? [];

            foreach ($providers as $providerClass) {
                if (class_exists($providerClass)) {
                    app()->register($providerClass);
                } else {
                    Log::warning("Service provider {$providerClass} not found for module {$moduleName}");
                }
            }
        }
    }

    /**
     * Get module statistics
     *
     * @return array
     */
    public static function getModuleStatistics(): array {
        $modules = self::getModules();
        $enabled = self::getEnabledModules();

        return [
            'total_modules' => count($modules),
            'enabled_modules' => count($enabled),
            'disabled_modules' => count($modules) - count($enabled),
            'modules_with_dependencies' => count(array_filter($modules, function ($module) {
                return !empty($module['dependencies']);
            })),
        ];
    }

    /**
     * Clear the module cache
     *
     * @return void
     */
    public static function clearCache(): void {
        self::$discoveredModules = null;
        self::$dependencyOrder = null;
    }

    /**
     * Get module dependency tree
     *
     * @return array
     */
    public static function getDependencyTree(): array {
        $modules = self::getEnabledModules();
        $tree = [];

        foreach ($modules as $moduleName => $module) {
            $tree[$moduleName] = [
                'dependencies' => $module['dependencies'] ?? [],
                'dependents' => [],
            ];
        }

        // Build dependents list
        foreach ($modules as $moduleName => $module) {
            $dependencies = $module['dependencies'] ?? [];
            foreach ($dependencies as $dependency) {
                if (isset($tree[$dependency])) {
                    $tree[$dependency]['dependents'][] = $moduleName;
                }
            }
        }

        return $tree;
    }

    // Instance methods for migration service compatibility

    /**
     * Instance method: Get enabled modules in dependency order
     *
     * @return array
     */
    public function getEnabledModulesInOrder(): array {
        $moduleNames = self::getModulesInOrder(true);
        $modules = self::getEnabledModules();
        $result = [];

        foreach ($moduleNames as $moduleName) {
            if (isset($modules[$moduleName])) {
                $result[] = $modules[$moduleName];
            }
        }

        return $result;
    }

    /**
     * Instance method: Check if module exists
     *
     * @param string $moduleName
     * @return bool
     */
    public function moduleExists(string $moduleName): bool {
        $module = self::getModule($moduleName);
        return $module !== null;
    }

    /**
     * Instance method: Check if module is enabled
     *
     * @param string $moduleName
     * @return bool
     */
    public function checkModuleEnabled(string $moduleName): bool {
        return self::isModuleEnabled($moduleName);
    }

    /**
     * Instance method: Get module path
     *
     * @param string $moduleName
     * @return string|null
     */
    public function getModulePath(string $moduleName): ?string {
        $module = self::getModule($moduleName);
        return $module ? $module['path'] : null;
    }
}

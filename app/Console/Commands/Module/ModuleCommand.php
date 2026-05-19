<?php

namespace App\Console\Commands\Module;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;

abstract class ModuleCommand extends Command {
    /**
     * Get the module path
     *
     * @param string $module
     * @return string
     */
    protected function getModulePath(string $module): string {
        return base_path("modules/{$module}");
    }

    /**
     * Check if module exists
     *
     * @param string $module
     * @return bool
     */
    protected function moduleExists(string $module): bool {
        return File::exists($this->getModulePath($module));
    }

    /**
     * Validate module exists
     *
     * @param string $module
     * @return void
     * @throws InvalidArgumentException
     */
    protected function validateModule(string $module): void {
        if (!$this->moduleExists($module)) {
            throw new InvalidArgumentException("Module [{$module}] does not exist.");
        }
    }

    /**
     * Get available modules
     *
     * @return array
     */
    protected function getAvailableModules(): array {
        $modulesPath = base_path('modules');

        if (!File::exists($modulesPath)) {
            return [];
        }

        $modules = [];
        $directories = File::directories($modulesPath);

        foreach ($directories as $directory) {
            $moduleName = basename($directory);
            $moduleConfigPath = $directory . '/module.json';

            if (File::exists($moduleConfigPath)) {
                $config = json_decode(File::get($moduleConfigPath), true);
                if ($config && ($config['enabled'] ?? true)) {
                    $modules[] = $moduleName;
                }
            }
        }

        return $modules;
    }

    /**
     * Ensure directory exists
     *
     * @param string $path
     * @return void
     */
    protected function ensureDirectoryExists(string $path): void {
        if (!File::exists($path)) {
            File::makeDirectory($path, 0755, true);
        }
    }

    /**
     * Get the namespace for the module
     *
     * @param string $module
     * @param string $type
     * @return string
     */
    protected function getModuleNamespace(string $module, string $type = ''): string {
        $namespace = "Module\\{$module}";

        if ($type) {
            $namespace .= "\\{$type}";
        }

        return $namespace;
    }

    /**
     * Get the stub file content
     *
     * @param string $stub
     * @return string
     */
    protected function getStub(string $stub): string {
        $stubPath = base_path("stubs/module/{$stub}.stub");

        if (!File::exists($stubPath)) {
            // Fallback to Laravel's default stubs
            $laravelStubPath = base_path("stubs/{$stub}.stub");
            if (!File::exists($laravelStubPath)) {
                throw new InvalidArgumentException("Stub file [{$stub}] not found.");
            }
            return File::get($laravelStubPath);
        }

        return File::get($stubPath);
    }

    /**
     * Replace placeholders in stub
     *
     * @param string $stub
     * @param array $replacements
     * @return string
     */
    protected function replaceStubPlaceholders(string $stub, array $replacements): string {
        foreach ($replacements as $search => $replace) {
            $stub = str_replace("{{ {$search} }}", $replace, $stub);
            $stub = str_replace("{{{$search}}}", $replace, $stub);
        }

        return $stub;
    }

    /**
     * Write file to module
     *
     * @param string $path
     * @param string $content
     * @return void
     */
    protected function writeFile(string $path, string $content): void {
        $directory = dirname($path);
        $this->ensureDirectoryExists($directory);

        File::put($path, $content);
    }
}
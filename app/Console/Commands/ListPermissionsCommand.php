<?php

namespace App\Console\Commands;

use App\Models\Module\Module;
use App\Models\Permission\Permission;
use Helper\Permission\PermissionActionHelper;
use Illuminate\Console\Command;

class ListPermissionsCommand extends Command {
    /**
     * The command signature.
     */
    protected $signature = 'permissions
        {filter? : Filter by permission key (e.g. module:see)}
        {--module= : Filter by one or more modules (e.g. user,student,inventory)}
        {--m= : Shortcut for --module (e.g. -m=user,inventory)}
        {--front : Show only frontend action names (can...)}
        {--f : Shortcut for --front}
        {--vue : Output as TypeScript enum for Vue frontend}
        {--v : Shortcut for --vue}
        {--encrypt : Output encrypted action names}
        {--e : Shortcut for --encrypt}
        {--db : Output raw permission keys from database}
        {--d : Shortcut for --db}
        {--back : Output backend usage examples (useCanUpdateGroupPermission)}
        {--b : Shortcut for --back}';

    /**
     * Description for Artisan help.
     */
    protected $description = "List permissions from the database, optionally filtered by module and output mode.\n"
        . "Supports multiple modules via --module or -m options.\n\n"
        . "Examples:\n"
        . "  php artisan permissions -m=user\n"
        . "  php artisan permissions --module=inventory,student --vue\n"
        . "  php artisan permissions -m=user,inventory -f\n"
        . "  php artisan permissions -m=student --encrypt\n";

    /**
     * Execute the command.
     */
    public function handle() {
        $filter = $this->argument('filter');
        $frontOnly = $this->option('front') || $this->option('f');
        $vueEnum = $this->option('vue') || $this->option('v');
        $encrypt = $this->option('encrypt') || $this->option('e');
        $dbRaw = $this->option('db') || $this->option('d');
        $backUsage = $this->option('back') || $this->option('b');

        $moduleInput = strtolower($this->option('module') ?? $this->option('m') ?? '');
        $selectedModules = [];

        if (!empty($moduleInput)) {
            $selectedModules = array_unique(array_map('trim', explode(',', $moduleInput)));
        }

        $query = Permission::query();

        if ($filter) {
            $query->where('key', 'like', "%$filter%");
        }

        if (!empty($selectedModules)) {
            $moduleMap = [
                'user' => CORE_MODULE_CODE,
                'u' => CORE_MODULE_CODE,
                'student' => STUDENT_MODULE_CODE,
                's' => STUDENT_MODULE_CODE,
                'inventory' => INVENTORY_MODULE_CODE,
                't' => INVENTORY_MODULE_CODE,
            ];

            $invalid = array_diff($selectedModules, array_keys($moduleMap));
            if (!empty($invalid)) {
                $this->error("Unknown module(s): " . implode(', ', $invalid));
                $this->info("Allowed: user, student, inventory");
                return 1;
            }

            $moduleCodes = array_map(fn ($m) => $moduleMap[$m], $selectedModules);
            $modules = Module::whereIn('code', $moduleCodes)->get();

            if ($modules->isEmpty()) {
                $this->error("No matching modules found in the database.");
                return 1;
            }

            $moduleNames = $modules->pluck('name')->implode(', ');
            $this->info("Filtering by module(s): {$moduleNames}");

            $query->whereIn('module_id', $modules->pluck('id'));
        }

        $permissions = $query->pluck('key')->toArray();

        if (empty($permissions)) {
            $this->error('No permissions found for the given filters.');
            return 1;
        }

        $actions = PermissionActionHelper::convertPermissionsToActions($permissions);

        if ($dbRaw) {
            foreach ($permissions as $perm) {
                $this->line($perm);
            }
        } elseif ($vueEnum) {
            $this->line('export type AllowedAction =');
            foreach ($actions as $i => $action) {
                $separator = ($i === count($actions) - 1) ? ';' : '';
                $this->line("  | '$action'$separator");
            }
        } elseif ($encrypt) {
            $key = env('PERMISSION_ACTION_KEY', 'your-plain-string-key');
            $encryptedActions = PermissionActionHelper::convertAndEncryptPermissions($permissions, $key);
            foreach ($encryptedActions as $encrypted) {
                $this->line($encrypted);
            }
        } elseif ($backUsage) {
            $examples = PermissionActionHelper::convertPermissionsToBackendUsage($permissions);
            foreach ($examples as $example) {
                $this->line($example);
            }
        } elseif ($frontOnly) {
            foreach ($actions as $action) {
                $this->line($action);
            }
        } else {
            foreach ($permissions as $i => $perm) {
                $this->line($perm . ' => ' . ($actions[$i] ?? ''));
            }
        }

        return 0;
    }
}

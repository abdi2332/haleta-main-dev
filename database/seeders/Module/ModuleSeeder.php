<?php

namespace Database\Seeders\Module;

use App\Models\Module\Module;
use App\Models\Permission\Permission;
use App\Models\User;
use Constants\UserManagementConstant;
use Exception;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ModuleSeeder extends Seeder {
    /**
     * Run the database seeds.
     */
    public function run(): void {
        $user = User::first();
        $excludedModuleCodes = [];

        $modules = [
            ['name' => 'Core Module', 'code' => CORE_MODULE_CODE],
        ];

        try {
            DB::connection(UserManagementConstant::USER_MANAGEMENT_DATABASE_CONNECTION)->beginTransaction();

            $excludedModuleIds = Module::query()
                ->whereIn('code', $excludedModuleCodes)
                ->pluck('id')
                ->toArray();

            if (!empty($excludedModuleIds)) {
                Permission::query()
                    ->whereIn('module_id', $excludedModuleIds)
                    ->update(['module_id' => null]);

                Module::query()
                    ->whereIn('id', $excludedModuleIds)
                    ->delete();
            }

            foreach ($modules as $moduleInfo) {
                // Update or create module by code
                $module = Module::updateOrCreate(
                    ['code' => $moduleInfo['code']],
                    [
                        'name' => $moduleInfo['name'],
                        'user_id' => $user->id,
                    ]
                );
            }

            DB::connection(UserManagementConstant::USER_MANAGEMENT_DATABASE_CONNECTION)->commit();
        } catch (Exception $e) {
            DB::connection(UserManagementConstant::USER_MANAGEMENT_DATABASE_CONNECTION)->rollBack();

            echo "Unable to seed modules";
        }
    }
}

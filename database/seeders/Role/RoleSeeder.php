<?php

namespace Database\Seeders\Role;

use App\Models\Role\Role;
use App\Models\User;
use Constants\UserManagementConstant;
use Exception;
use Helper\Cache\PermissionCacheHandler;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder {
    /**
     * Run the database seeds.
     */
    public function run(): void {
        $user = User::first();

        $roles = [
            ['name' => 'Super Admin', 'is_system' => true, 'scope' => [SCOPE_ROOT]],
            ['name' => 'Business Group Admin', 'is_system' => true, 'scope' => [SCOPE_BUSINESS_GROUP]],
            ['name' => 'Organization Admin', 'is_system' => true, 'scope' => [SCOPE_ORGANIZATION]],
            ['name' => 'Branch Admin', 'is_system' => true, 'scope' => [SCOPE_BRANCH]],
            ['name' => 'Branch Shop Admin', 'is_system' => true, 'scope' => [SCOPE_BRANCH_SHOP]],
        ];

        try {
            DB::connection(UserManagementConstant::USER_MANAGEMENT_DATABASE_CONNECTION)->beginTransaction();

            foreach ($roles as $info) {
                $role = Role::updateOrCreate(
                    ['name' => $info['name']],
                    [
                        'user_id' => $user->id,
                        'scope' => $info['scope'],
                        'is_system' => $info['is_system'],
                        'unique_per_user' => $info['unique_per_user'] ?? false,
                        'unique_per_scope' => $info['unique_per_scope'] ?? false,
                        'state' => STATE_ACTIVE,
                    ]
                );
            }

            PermissionCacheHandler::updateRoleCache();
            DB::connection(UserManagementConstant::USER_MANAGEMENT_DATABASE_CONNECTION)->commit();
        } catch (Exception $e) {
            DB::connection(UserManagementConstant::USER_MANAGEMENT_DATABASE_CONNECTION)->rollBack();

            echo "Unable to seed roles";
        }
    }
}

<?php

namespace Database\Seeders\Permission;

use App\Models\Permission\PermissionGroup;
use App\Models\User;
use Constants\UserManagementConstant;
use Exception;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionGroupSeeder extends Seeder {
    /**
     * Run the database seeds.
     */
    public function run(): void {
        $user = User::first();

        $permissionGroupsStructure = [
            [
                'name' => 'System Management',
                'code' => PERMISSION_GROUP_SYSTEM_MANAGEMENT,
                'level' => PERMISSION_GROUP_DEFAULT_LEVEL,
                'is_group' => true,
                'parent_code' => null,
            ],
            [
                'name' => 'Geographic Management',
                'code' => PERMISSION_GROUP_GEOGRAPHIC_MANAGEMENT,
                'level' => PERMISSION_GROUP_DEFAULT_LEVEL,
                'parent_code' => null,
            ],
            [
                'name' => 'User Management',
                'code' => PERMISSION_GROUP_USER_MANAGEMENT,
                'level' => PERMISSION_GROUP_SUB_LEVEL,
                'parent_code' => PERMISSION_GROUP_SYSTEM_MANAGEMENT,
            ],
            [
                'name' => 'Role & Permission Management',
                'code' => PERMISSION_GROUP_ROLE_PERMISSION_MANAGEMENT,
                'level' => PERMISSION_GROUP_SUB_LEVEL,
                'parent_code' => PERMISSION_GROUP_SYSTEM_MANAGEMENT,
            ],
            [
                'name' => 'Module Management',
                'code' => PERMISSION_GROUP_MODULE_MANAGEMENT,
                'level' => PERMISSION_GROUP_SUB_LEVEL,
                'parent_code' => PERMISSION_GROUP_SYSTEM_MANAGEMENT,
            ],
        ];

        try {
            DB::connection(UserManagementConstant::USER_MANAGEMENT_DATABASE_CONNECTION)->beginTransaction();

            $createdGroups = [];

            foreach ($permissionGroupsStructure as $groupInfo) {
                $permissionGroup = PermissionGroup::updateOrCreate(
                    ['code' => $groupInfo['code']],
                    [
                        'name' => $groupInfo['name'],
                        'level' => $groupInfo['level'],
                        'user_id' => $user->id,
                        'is_group' => $groupInfo['is_group'] ?? false,
                    ]
                );

                $createdGroups[$groupInfo['code']] = $permissionGroup;
            }

            foreach ($permissionGroupsStructure as $groupInfo) {
                if ($groupInfo['parent_code']) {
                    $childGroup = $createdGroups[$groupInfo['code']];
                    $parentGroup = $createdGroups[$groupInfo['parent_code']];

                    $childGroup->permission_group_id = $parentGroup->id;
                    $childGroup->save();
                }
            }

            DB::connection(UserManagementConstant::USER_MANAGEMENT_DATABASE_CONNECTION)->commit();
        } catch (Exception $e) {
            DB::connection(UserManagementConstant::USER_MANAGEMENT_DATABASE_CONNECTION)->rollBack();

            echo "Unable to seed permission groups: " . $e->getMessage();
        }
    }
}

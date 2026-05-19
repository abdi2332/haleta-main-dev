<?php

namespace Database\Seeders\Permission;

use App\Models\Module\Module;
use App\Models\Permission\Permission;
use App\Models\Permission\PermissionGroup;
use App\Models\User;
use Constants\UserManagementConstant;
use Exception;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionSeeder extends Seeder {

    public const SCOPE_ALL = [SCOPE_ROOT, SCOPE_BUSINESS_GROUP, SCOPE_ORGANIZATION, SCOPE_BRANCH, SCOPE_BRANCH_SHOP];

    public const SCOPE_ROOT_BUSINESS_GROUP = [SCOPE_ROOT, SCOPE_BUSINESS_GROUP];
    public const SCOPE_ROOT_BUSINESS_GROUP_ORGANIZATION = [SCOPE_ROOT, SCOPE_BUSINESS_GROUP, SCOPE_ORGANIZATION];
    public const SCOPE_ROOT_BUSINESS_GROUP_ORGANIZATION_BRANCH = [SCOPE_ROOT, SCOPE_BUSINESS_GROUP, SCOPE_ORGANIZATION, SCOPE_BRANCH];

    public const SCOPE_BUSINESS_GROUP_ORGANIZATION = [SCOPE_BUSINESS_GROUP, SCOPE_ORGANIZATION];
    public const SCOPE_BUSINESS_GROUP_ORGANIZATION_BRANCH = [SCOPE_BUSINESS_GROUP, SCOPE_ORGANIZATION, SCOPE_BRANCH];
    public const SCOPE_BUSINESS_GROUP_ORGANIZATION_BRANCH_BRANCH_SHOP = [SCOPE_BUSINESS_GROUP, SCOPE_ORGANIZATION, SCOPE_BRANCH, SCOPE_BRANCH_SHOP];

    /**
     * Run the database seeds.
     */
    public function run(): void {
        $user = User::first();
        $branchAdminRole = 'Branch Admin';
        $organizationAdminRole = 'Organization Admin';
        $businessGroupAdminRole = 'Business Group Admin';
        $superAdminRole = 'Super Admin';

        $permissionGroups = [
            PERMISSION_GROUP_SYSTEM_MANAGEMENT => PermissionGroup::where('code', PERMISSION_GROUP_SYSTEM_MANAGEMENT)->first(),
            PERMISSION_GROUP_USER_MANAGEMENT => PermissionGroup::where('code', PERMISSION_GROUP_USER_MANAGEMENT)->first(),
            PERMISSION_GROUP_ROLE_PERMISSION_MANAGEMENT => PermissionGroup::where('code', PERMISSION_GROUP_ROLE_PERMISSION_MANAGEMENT)->first(),
            PERMISSION_GROUP_MODULE_MANAGEMENT => PermissionGroup::where('code', PERMISSION_GROUP_MODULE_MANAGEMENT)->first(),
            PERMISSION_GROUP_GEOGRAPHIC_MANAGEMENT => PermissionGroup::where('code', PERMISSION_GROUP_GEOGRAPHIC_MANAGEMENT)->first(),
        ];

        $permissionToGroupMapping = [
            PERMISSION_GROUP_USER_MANAGEMENT => [
                PERMISSION_CREATE_USER,
            ],
        ];

        $permissions = [
            // user management
            ['name' => 'Create User', 'key' => PERMISSION_CREATE_USER, 'scope' => static::SCOPE_ALL, 'allowed_roles' => [$superAdminRole, $businessGroupAdminRole, $organizationAdminRole, $branchAdminRole], 'module_code' => null],
        ];

        try {
            DB::connection(UserManagementConstant::USER_MANAGEMENT_DATABASE_CONNECTION)->beginTransaction();

            foreach ($permissions as $info) {
                // Find which group this permission belongs to
                $groupCode = PERMISSION_GROUP_SYSTEM_MANAGEMENT; // Default fallback

                foreach ($permissionToGroupMapping as $code => $permissionKeys) {
                    if (in_array($info['key'], $permissionKeys)) {
                        $groupCode = $code;
                        break;
                    }
                }

                $permissionGroup = $permissionGroups[$groupCode];

                if (!$permissionGroup) {
                    echo "Warning: Permission group not found for {$info['key']}. Using fallback.\n";
                    $permissionGroup = $permissionGroups[PERMISSION_GROUP_SYSTEM_MANAGEMENT];
                }

                $moduleCode = $info['module_code'] ?? null;
                $resolvedModule = $moduleCode
                    ? Module::where('code', $moduleCode)->first()
                    : null;

                $permission = Permission::updateOrCreate(
                    ['key' => $info['key']], // Search criteria
                    [
                        'name' => $info['name'],
                        'scope' => $info['scope'],
                        'user_id' => $user->id,
                        'module_id' => $resolvedModule?->id,
                        'permission_group_id' => $permissionGroup->id,
                        'unique_per_user' => $info['unique_per_user'] ?? false,
                        'unique_per_scope' => $info['unique_per_scope'] ?? false,
                        'state' => STATE_ACTIVE,
                        'allowed_roles' => $info['allowed_roles'] ?? [],
                    ]
                );
            }

            DB::connection(UserManagementConstant::USER_MANAGEMENT_DATABASE_CONNECTION)->commit();
        } catch (Exception $e) {
            DB::connection(UserManagementConstant::USER_MANAGEMENT_DATABASE_CONNECTION)->rollBack();

            echo "Unable to seed permissions: " . $e->getMessage();
        }
    }
}

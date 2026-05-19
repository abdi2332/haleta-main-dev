<?php

namespace Helper\Permission;

use Exception;
use Helper\Cache\RoleCacheHandler;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

trait PermissionAction {

    /**
     * dynamically call a permission
     * for example instead of calling
     *
     * Before: $this->userCan(PERMISSION_CREATE_MODULE)
     * After:  $this->userCanCreateModule()
     *
     * @param string $methodName
     * @param mixed $arguments
     *
     * @return mixed
     */
    public function __call($methodName, $arguments): mixed {
        $userCan = 'userCan';
        if (str_starts_with($methodName, $userCan)) {
            $suffix = str_replace($userCan, '', $methodName);
            $suffix = Str::upper(Str::snake($suffix));

            $permissionName = "PERMISSION_$suffix"; // eg. PERMISSION_CREATE_MODULE
            $permissionKey = constant($permissionName); // eg. module:create
            return $this->userCan($permissionKey, ...$arguments);
        }

        if (get_parent_class() == false) {
            $className = static::class;
            throw new Exception("Call to undefined method $className::$methodName()");
        }

        return parent::__call($methodName, $arguments);
    }

    /**
     * Check if the user has been assigned
     * the specified permission
     *
     * @param array|string $permissionKey
     * @param mixed $scopeType
     * @param mixed $scopeId
     * @param \App\Models\User|\Illuminate\Contracts\Auth\Authenticatable|null $user
     * @param bool $strictPermissions
     * @param bool $strictScopes
     * @param bool $skipDescendants
     *
     * @return bool
     */
    public function userCan(
        $permissionKey,
        $scopeType = null,
        $scopeId = null,
        $user = null,
        $strictPermissions = false,
        $strictScopes = false,
        $skipDescendants = false,
    ): bool {
        $user ??= Auth::user();

        $cacheKey = RoleCacheHandler::getRoleCacheKeyForUser($user);
        if (!Cache::has($cacheKey)) {
            // ToDo: Should run in a Scheduler
            RoleCacheHandler::updateUserCache($user);
        }

        $userCache = Cache::get($cacheKey);
        if (!is_array($permissionKey)) {
            $permissionKey = [$permissionKey];
        }

        if ($scopeType && $scopeId && !is_array($scopeId)) {
            $scopeId = [$scopeId];
        }

        $permissionKey = array_unique($permissionKey);

        if ($scopeType && $scopeId) {
            $scopeId = array_unique($scopeId);
        }

        $permissionCaches = $userCache['permission'];
        $disallowed = RoleCacheHandler::getResolvedPermissionCaches(
            permissionCaches: $permissionCaches,
            scopeType: $scopeType,
            scopeId: $scopeId,
            strictScopes: $strictScopes,
            permissionKey: $permissionKey,
            skipDescendants: $skipDescendants,
            allowed: false,
        )
            ->map(fn ($disal) => $disal[RoleCacheHandler::PERMISSION_ID_KEY])
            ->toArray();

        $disallowedCount = count(array_unique($disallowed));
        $permissionsCount = count($permissionKey);
        if ($disallowedCount > 0) {
            if (
                ($disallowedCount == $permissionsCount) ||
                ($disallowedCount != $permissionsCount && $strictPermissions == true)
            ) {
                return false;
            }
        }

        $allowed = RoleCacheHandler::getResolvedPermissionCaches(
            permissionCaches: $permissionCaches,
            scopeType: $scopeType,
            scopeId: $scopeId,
            strictScopes: $strictScopes,
            permissionKey: $permissionKey,
            skipDescendants: $skipDescendants,
            allowed: true,
        )
            ->toArray();

        $hasRawPermissionAccess = false;
        if (count($allowed) > 0) {
            $hasRawPermissionAccess = true;
        }

        $roleCaches = RoleCacheHandler::allowedRoleCaches(
            userCache: $userCache,
            scopeType: $scopeType,
            scopeId: $scopeId,
            strictScopes: $strictScopes,
            permissionKey: $permissionKey,
            strictPermissions: $strictPermissions,
            skipDescendants: $skipDescendants
        );

        $roleCaches = $roleCaches->toArray();
        if (count($roleCaches) > 0) {
            $hasRawPermissionAccess = true;
        }

        if (!$hasRawPermissionAccess) {
            return false;
        }

        return true;
    }
}
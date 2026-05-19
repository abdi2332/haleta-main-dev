<?php

namespace Helper\Cache;

use App\Models\Role\UserPermissionOverride;
use App\Models\Role\UserPermissionOverrideDescendant;
use App\Models\Role\UserRoleBinding;
use App\Models\Role\UserRoleBindingDescendant;
use Carbon\Carbon;
use Helper\Type\Scope\Scope;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class RoleCacheHandler {

    /**
     * These are the keys that will be used
     * to store the permission cache data
     */
    public const ENDS_AT_KEY = 'end';
    public const STARTS_AT_KEY = 'start';
    public const ROLE_ID_KEY = 'roleId';
    public const IS_ACTIVE_KEY = 'isActive';
    public const PERMISSION_ID_KEY = 'permissionId';

    public const SCOPES_KEY = 'scopes';
    public const ROLE_BINDING_ID_KEY = 'roleBindingId';
    public const PERMISSION_OVERRIDE_ID_KEY = 'permissionOverrideId';
    public const SCOPES_WITH_ALL_DESCENDANT_KEY = 'scopesWithAllDescendants';

    public const USER_ROLE_CACHE_KEY_PREFIX = 'user:role:cache:';

    /**
     * Returns the user role cache key
     * for a user model
     *
     * @param \App\Models\User|\Illuminate\Contracts\Auth\Authenticatable $user
     * @return string
     */
    public static function getRoleCacheKeyForUser($user): string {
        return static::USER_ROLE_CACHE_KEY_PREFIX . $user?->id;
    }

    /**
     * Check if the current date range
     * is between the current date and time
     *
     * @param string $startsAt
     * @param string|null $endsAt
     *
     * @return bool
     */
    public static function isGivenDateActive($startsAt, $endsAt): bool {
        $currentTime = Carbon::now();
        return $currentTime->gt($startsAt) && ($endsAt == null || $currentTime->lte($endsAt));
    }

    /**
     * This class computes the recursive
     * scopes of a UserRoleBinding and UserPermissionOverride
     *
     * @param array $scopes
     * @param array $scopesWithAllDescendants
     * @param \App\Models\Role\UserRoleBinding|\App\Models\Role\UserRoleBindingDescendant|\App\Models\Role\UserPermissionOverride|\App\Models\Role\UserPermissionOverrideDescendant $model
     * @param string $startsAt
     * @param string|null $endsAt
     *
     * @return void
     */
    protected static function computeRoleBindingAndOverrideCache(&$scopes, &$scopesWithAllDescendants, $model, $startsAt, $endsAt): void {
        $scopeType = $model->scope_type;
        if ($model instanceof UserRoleBindingDescendant || $model instanceof UserPermissionOverrideDescendant) {
            $scopeType = $model->scope;
        }

        $scopeId = $model->scope_id;
        $scope = Scope::find($scopeType);

        if ($scope::hasModel()) {
            $scopes[$scopeType] ??= [];
        }

        if ($scopeId != null) {
            array_push($scopes[$scopeType], $scopeId);
        }

        if ($model->include_descendants == false || !$scope::hasDescendants()) {
            return;
        }

        $descendants = UserRoleBindingDescendant::query();
        if ($model instanceof UserRoleBinding || $model instanceof UserRoleBindingDescendant) {
            $descendants = UserRoleBindingDescendant::query()
                ->where('user_role_binding_id', $model->id)
                ->whereNull('user_role_binding_descendant_id');

            if ($model instanceof UserRoleBindingDescendant) {
                $descendants = UserRoleBindingDescendant::query()
                    ->where('user_role_binding_descendant_id', $model->id)
                    ->where('user_role_binding_id', $model->user_role_binding_id);
            }
        }

        if ($model instanceof UserPermissionOverride || $model instanceof UserPermissionOverrideDescendant) {
            $descendants = UserPermissionOverrideDescendant::query()
                ->where('user_permission_override_id', $model->id)
                ->whereNull('user_permission_override_descendant_id');

            if ($model instanceof UserPermissionOverrideDescendant) {
                $descendants = UserPermissionOverrideDescendant::query()
                    ->where('user_permission_override_descendant_id', $model->id)
                    ->where('user_permission_override_id', $model->user_permission_override_id);
            }
        }

        $descendants = $descendants->get();
        if (count($descendants) == 0) {
            $scopesWithAllDescendants[$scopeType] ??= [];

            if (!$scopeId) {
                $scopesWithAllDescendants[$scopeType] = true;
            } else {
                array_push($scopesWithAllDescendants[$scopeType], $scopeId);
            }

            return;
        }

        foreach ($descendants as $descendant) {
            static::computeRoleBindingAndOverrideCache($scopes, $scopesWithAllDescendants, $descendant, $startsAt, $endsAt);
        }
    }

    /**
     * Returns the user Cache data
     *
     * @param \App\Models\User|\Illuminate\Contracts\Auth\Authenticatable $user
     * @return array
     */
    public static function getUserCache($user): array {
        $userCache = [
            'role' => [],
            'permission' => [],
        ];

        $cacheKey = static::getRoleCacheKeyForUser($user);
        if (Cache::has($cacheKey)) {
            $userCache = Cache::get($cacheKey);
        }

        if (!isset($userCache['role'])) {
            $userCache['role'] = [];
        }

        if (!isset($userCache['permission'])) {
            $userCache['permission'] = [];
        }

        return $userCache;
    }

    /**
     * Returns the Cache data based on the key
     *
     * @param string $cacheKey
     * @return array
     */
    public static function getCacheUsingKey($cacheKey): array {
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        return [];
    }

    /**
     * Sets the user Cache data
     *
     * @param \App\Models\User|\Illuminate\Contracts\Auth\Authenticatable $user
     * @param array $roleCaches
     * @param array $permissionCaches
     *
     * @return void
     */
    protected static function setUserCache($user, $roleCaches = null, $permissionCaches = null): void {
        $cacheKey = static::getRoleCacheKeyForUser($user);
        $userCache = static::getUserCache($user);

        if ($roleCaches !== null) {
            $userCache['role'] = $roleCaches;
        }

        if ($permissionCaches !== null) {
            $userCache['permission'] = $permissionCaches;
        }

        Cache::put($cacheKey, $userCache);
    }

    /**
     * Updates the user role binding cache
     *
     * @param \App\Models\User|\Illuminate\Contracts\Auth\Authenticatable $user
     * @param \App\Models\Role\UserRoleBinding|Illuminate\Support\Collection|\Illuminate\Database\Eloquent\Collection|array $userRoleBindings
     *
     * @return array
     */
    protected static function updateUserRoleBindingCache($user, $userRoleBindings): void {
        if ($userRoleBindings instanceof UserRoleBinding) {
            $userRoleBindings = [$userRoleBindings];
        }

        $userRoleBindingIds = collect($userRoleBindings)
            ->map(fn (UserRoleBinding $binding) => $binding->id)
            ->toArray();

        $userCache = static::getUserCache($user);
        $roleCaches = collect($userCache['role'])
            ->filter(fn ($role) => !in_array($role[static::ROLE_BINDING_ID_KEY], $userRoleBindingIds))
            ->toArray();

        foreach ($userRoleBindings as $userRoleBinding) {
            $scopes = [];
            $scopesWithAllDescendants = [];
            $endsAt = $userRoleBinding->ends_at;
            $startsAt = $userRoleBinding->starts_at;
            static::computeRoleBindingAndOverrideCache($scopes, $scopesWithAllDescendants, $userRoleBinding, $startsAt, $endsAt);

            $scopeProperty = [
                static::SCOPES_KEY => $scopes,
                static::SCOPES_WITH_ALL_DESCENDANT_KEY => $scopesWithAllDescendants,

                static::STARTS_AT_KEY => $startsAt,
                static::ROLE_ID_KEY => $userRoleBinding->role_id,
                static::ROLE_BINDING_ID_KEY => $userRoleBinding->id,
            ];

            if ($endsAt != null) {
                $scopeProperty[static::ENDS_AT_KEY] = $endsAt;
            }

            array_push($roleCaches, $scopeProperty);
        }

        static::setUserCache($user, roleCaches: $roleCaches);
    }

    /**
     * Updates the user Permission Override cache
     *
     * @param \App\Models\User|\Illuminate\Contracts\Auth\Authenticatable $user
     * @param \App\Models\Role\UserPermissionOverride|Illuminate\Support\Collection|\Illuminate\Database\Eloquent\Collection|array $userPermissionOverrides
     *
     * @return array
     */
    protected static function updateUserPermissionOverrideCache($user, $userPermissionOverrides): void {
        if ($userPermissionOverrides instanceof UserPermissionOverride) {
            $userPermissionOverrides = [$userPermissionOverrides];
        }

        $userPermissionOverrideIds = collect($userPermissionOverrides)
            ->map(fn (UserPermissionOverride $override) => $override->id)
            ->toArray();

        $userCache = static::getUserCache($user);
        $permissionCaches = $userCache['permission'];
        $allowedPermissionCaches = collect($permissionCaches['allowed'] ?? [])
            ->filter(fn ($permission) => !in_array($permission[static::PERMISSION_OVERRIDE_ID_KEY], $userPermissionOverrideIds))
            ->toArray();

        $disallowedPermissionCaches = collect($permissionCaches['disallowed'] ?? [])
            ->filter(fn ($permission) => !in_array($permission[static::PERMISSION_OVERRIDE_ID_KEY], $userPermissionOverrideIds))
            ->toArray();

        foreach ($userPermissionOverrides as $userPermissionOverride) {
            $scopes = [];
            $scopesWithAllDescendants = [];
            $endsAt = $userPermissionOverride->ends_at;
            $startsAt = $userPermissionOverride->starts_at;
            static::computeRoleBindingAndOverrideCache($scopes, $scopesWithAllDescendants, $userPermissionOverride, $startsAt, $endsAt);

            $scopeProperty = [
                static::SCOPES_KEY => $scopes,
                static::SCOPES_WITH_ALL_DESCENDANT_KEY => $scopesWithAllDescendants,

                static::STARTS_AT_KEY => $startsAt,
                static::PERMISSION_OVERRIDE_ID_KEY => $userPermissionOverride->id,
                static::PERMISSION_ID_KEY => $userPermissionOverride->permission->key,
            ];

            if ($endsAt != null) {
                $scopeProperty[static::ENDS_AT_KEY] = $endsAt;
            }

            if ($userPermissionOverride->allow == true) {
                array_push($allowedPermissionCaches, $scopeProperty);
            } else {
                array_push($disallowedPermissionCaches, $scopeProperty);
            }
        }

        $permissionCaches = [
            'allowed' => $allowedPermissionCaches,
            'disallowed' => $disallowedPermissionCaches,
        ];

        static::setUserCache($user, permissionCaches: $permissionCaches);
    }

    /**
     * Revoke a user cache
     *
     * @param \App\Models\User|\Illuminate\Contracts\Auth\Authenticatable|array $users
     * @return void
     */
    public static function revokeUserCache($users): void {
        if (!is_array($users) && !($users instanceof Collection) && !($users instanceof EloquentCollection)) {
            $users = [$users];
        }

        foreach ($users as $user) {
            $cacheKey = static::getRoleCacheKeyForUser($user);
            Cache::forget($cacheKey);
        }
    }

    /**
     * Revoke a user role binding cache
     *
     * @param \App\Models\Role\UserRoleBinding $userRoleBinding
     * @return void
     */
    public static function revokeUserRoleBindingCache($userRoleBinding): void {
        $user = $userRoleBinding->user;
        $userCache = static::getUserCache($user);
        $roleCaches = collect($userCache['role'])
            ->filter(fn ($role) => $role[static::ROLE_BINDING_ID_KEY] != $userRoleBinding->id)
            ->toArray();

        static::setUserCache($user, roleCaches: $roleCaches);
    }

    /**
     * Revoke a user permission override cache
     *
     * @param \App\Models\Role\UserPermissionOverride $userPermissionOverride
     * @return void
     */
    public static function revokeUserPermissionOverrideCache($userPermissionOverride): void {
        $user = $userPermissionOverride->user;
        $userCache = static::getUserCache($user);

        $permissionCaches = $userCache['permission'];
        $allowedPermissionCaches = collect($permissionCaches['allowed'] ?? [])
            ->filter(fn ($permission) => $permission[static::PERMISSION_OVERRIDE_ID_KEY] != $userPermissionOverride->id)
            ->toArray();

        $disallowedPermissionCaches = collect($permissionCaches['disallowed'] ?? [])
            ->filter(fn ($permission) => $permission[static::PERMISSION_OVERRIDE_ID_KEY] != $userPermissionOverride->id)
            ->toArray();

        $permissionCaches = [
            'allowed' => $allowedPermissionCaches,
            'disallowed' => $disallowedPermissionCaches,
        ];

        static::setUserCache($user, permissionCaches: $permissionCaches);
    }

    /**
     * Updates the users role and
     * all permission caches
     *
     * @param \App\Models\User|\Illuminate\Contracts\Auth\Authenticatable|array $users
     * @return void
     */
    public static function updateUserCache($users): void {
        if (!is_array($users) && !($users instanceof Collection) && !($users instanceof EloquentCollection)) {
            $users = [$users];
        }

        foreach ($users as $user) {
            static::setUserCache($user, roleCaches: [], permissionCaches: []);

            $userRoleBindings = UserRoleBinding::query()
                ->where('user_id', $user->id)
                ->whereEndDateIsAfterToday()
                ->get();

            $userPermissionOverrides = UserPermissionOverride::query()
                ->with('permission')
                ->where('user_id', $user->id)
                ->whereEndDateIsAfterToday()
                ->get();

            static::updateUserRoleBindingCache($user, $userRoleBindings);
            static::updateUserPermissionOverrideCache($user, $userPermissionOverrides);
        }
    }

    /**
     * Updates the user role and
     * permission caches from UserPermissionOverride
     *
     * @param \App\Models\Role\UserRoleBinding|Illuminate\Support\Collection|\Illuminate\Database\Eloquent\Collection|array $userRoleBindings
     * @return void
     */
    public static function updateUserCacheFromBinding($userRoleBindings): void {
        if (!is_array($userRoleBindings) && !($userRoleBindings instanceof Collection) && !($userRoleBindings instanceof EloquentCollection)) {
            $userRoleBindings = [$userRoleBindings];
        }

        foreach ($userRoleBindings as $userRoleBinding) {
            static::updateUserRoleBindingCache($userRoleBinding->user, $userRoleBinding);
        }
    }

    /**
     * Updates the user role and
     * permission caches from UserPermissionOverride
     *
     * @param \App\Models\Role\UserPermissionOverride|Illuminate\Support\Collection|\Illuminate\Database\Eloquent\Collection|array $userPermissionOverrides
     * @return void
     */
    public static function updateUserCacheFromOverride($userPermissionOverrides): void {
        if (!is_array($userPermissionOverrides) && !($userPermissionOverrides instanceof Collection) && !($userPermissionOverrides instanceof EloquentCollection)) {
            $userPermissionOverrides = [$userPermissionOverrides];
        }

        foreach ($userPermissionOverrides as $userPermissionOverride) {
            static::updateUserPermissionOverrideCache($userPermissionOverride->user, $userPermissionOverride);
        }
    }

    /**
     * Returns the allowed
     * role caches
     *
     * @param array $userCache
     * @param mixed $scopeType
     * @param mixed $scopeId
     * @param bool $strictScopes
     * @param mixed $permissionKey
     * @param bool $strictPermissions
     * @param bool $allowLowerScopes
     * @param bool $forMaxScope
     * @param bool $skipDescendants
     *
     * @return \Illuminate\Support\Collection
     */
    public static function allowedRoleCaches(
        $userCache,
        $scopeType = null,
        $scopeId = null,
        $strictScopes = false,
        $permissionKey = null,
        $strictPermissions = false,
        $allowLowerScopes = false,
        $forMaxScope = false,
        $skipDescendants = false,
    ): Collection {
        [$scopeType, $scopeId] = static::resolveScopeTypeAndID(
            scopeType: $scopeType,
            scopeId: $scopeId
        );

        return collect($userCache['role'])
            ->map(function ($roleCache) use ($forMaxScope, $scopeType, $scopeId, $allowLowerScopes, $skipDescendants) {
                $isRoleActive = static::isGivenDateActive($roleCache[static::STARTS_AT_KEY], $roleCache[static::ENDS_AT_KEY] ?? null);
                if ($isRoleActive && $forMaxScope == false) {
                    $roleCache[static::SCOPES_KEY] = static::getScopeListFromCaches(
                        scopeCaches: $roleCache,
                        scopeType: $scopeType,
                        scopeId: $scopeId,
                        allowLowerScopes: $allowLowerScopes,
                        skipDescendants: $skipDescendants,
                    );
                }

                if ($forMaxScope) {
                    $roleCache[static::SCOPES_KEY] = [
                        ...array_keys($roleCache[static::SCOPES_KEY]),
                        ...array_keys($roleCache[static::SCOPES_WITH_ALL_DESCENDANT_KEY]),
                    ];
                }

                $roleCache[static::IS_ACTIVE_KEY] = $isRoleActive;
                return $roleCache;
            })
            ->filter(function ($roleCache) use ($scopeId, $strictScopes, $permissionKey, $strictPermissions, $forMaxScope) {
                if (!$roleCache[static::IS_ACTIVE_KEY]) {
                    return false;
                }

                if ($forMaxScope) {
                    return true;
                }

                if ($permissionKey) {
                    $permissions = PermissionCacheHandler::getRolePermissionKeys($roleCache[static::ROLE_ID_KEY]);
                    $hasOneOfThePermissions = false;
                    foreach ($permissionKey as $permissionId) {
                        $permissionFound = in_array($permissionId, $permissions);
                        if (!$permissionFound && $strictPermissions == true) {
                            return false;
                        }

                        $hasOneOfThePermissions = $hasOneOfThePermissions || $permissionFound;
                    }

                    if (!$hasOneOfThePermissions) {
                        return false;
                    }
                }

                $scopes = $roleCache[static::SCOPES_KEY];
                if ($scopeId) {
                    $hasOneOfTheScopes = false;
                    foreach ($scopeId as $innerScopeType => $scopeList) {
                        $someFound = count(array_intersect($scopeList, $scopes[$innerScopeType] ?? [])) != 0;
                        if ($someFound && $strictScopes == true) {
                            return false;
                        }

                        $hasOneOfTheScopes = $hasOneOfTheScopes || $someFound;
                    }

                    if (!$hasOneOfTheScopes) {
                        return false;
                    }
                }

                return true;
            });
    }

    /**
     * Returns the allowed and disallowed
     * permission caches
     *
     * @param array $permissionCaches
     * @param mixed $scopeType
     * @param mixed $scopeId
     * @param bool $strictScopes
     * @param mixed $permissionKey
     * @param bool $allowLowerScopes
     * @param bool $allowed
     * @param bool $forMaxScope
     * @param bool $skipDescendants
     *
     * @return \Illuminate\Support\Collection
     */
    public static function getResolvedPermissionCaches(
        $permissionCaches,
        $scopeType = null,
        $scopeId = null,
        $strictScopes = false,
        $permissionKey = null,
        $allowLowerScopes = false,
        $allowed = true,
        $forMaxScope = false,
        $skipDescendants = false,
    ): Collection {
        [$scopeType, $scopeId] = static::resolveScopeTypeAndID(
            scopeType: $scopeType,
            scopeId: $scopeId
        );

        $permissionCaches = $allowed
            ? $permissionCaches['allowed'] ?? []
            : $permissionCaches['disallowed'] ?? [];


        $permissionKey = $permissionKey ? (is_array($permissionKey) ? $permissionKey : [$permissionKey]) : null;
        return collect($permissionCaches)
            ->map(function ($permissionCache) use ($permissionKey, $forMaxScope, $scopeType, $scopeId, $allowLowerScopes, $skipDescendants) {
                $isPermissionActive = (
                    ($permissionKey == null || in_array($permissionCache[static::PERMISSION_ID_KEY], $permissionKey)) &&
                    static::isGivenDateActive($permissionCache[static::STARTS_AT_KEY], $permissionCache[static::ENDS_AT_KEY] ?? null)
                );

                if ($isPermissionActive && $forMaxScope == false) {
                    $permissionCache[static::SCOPES_KEY] = static::getScopeListFromCaches(
                        scopeCaches: $permissionCache,
                        scopeType: $scopeType,
                        scopeId: $scopeId,
                        allowLowerScopes: $allowLowerScopes,
                        skipDescendants: $skipDescendants,
                    );
                }

                if ($forMaxScope) {
                    $permissionCache[static::SCOPES_KEY] = [
                        ...array_keys($permissionCache[static::SCOPES_KEY]),
                        ...array_keys($permissionCache[static::SCOPES_WITH_ALL_DESCENDANT_KEY]),
                    ];
                }

                $permissionCache[static::IS_ACTIVE_KEY] = $isPermissionActive;
                return $permissionCache;
            })
            ->filter(function ($permissionCache) use ($scopeId, $strictScopes, $forMaxScope) {
                if (!$permissionCache[static::IS_ACTIVE_KEY]) {
                    return false;
                }

                if ($forMaxScope) {
                    return true;
                }

                $scopes = $permissionCache[static::SCOPES_KEY];
                if ($scopeId !== null) {
                    $hasOneOfTheScopes = false;
                    foreach ($scopeId as $innerScopeType => $scopeList) {
                        $someFound = count(array_intersect($scopeList, $scopes[$innerScopeType] ?? [])) != 0;
                        if (!$someFound && $strictScopes == true) {
                            return false;
                        }

                        $hasOneOfTheScopes = $hasOneOfTheScopes || $someFound;
                    }

                    if (!$hasOneOfTheScopes) {
                        return false;
                    }
                }

                return true;
            });
    }

    /**
     * Returns filtered scopes based on
     * the user provided scopes and available scopes
     *
     * @param array $scopes
     * @param array|null $userProvidedScopes
     *
     * @return array
     */
    public static function getFilteredScopes($scopes, $userProvidedScopes): array {
        $filteredScopes = $scopes;
        if ($userProvidedScopes) {
            $filteredScopes = [];

            $scopeTypes = [
                ...array_keys($userProvidedScopes),
                ...array_keys($scopes),
            ];

            foreach ($scopeTypes as $scpType) {
                if (isset($scopes[$scpType]) && isset($userProvidedScopes[$scpType])) {
                    $filteredScopes[$scpType] = array_intersect(
                        $scopes[$scpType] ?? [],
                        $scopes[$scpType] ?? [],
                    );

                    continue;
                }

                if (isset($scopes[$scpType])) {
                    $filteredScopes[$scpType] = $scopes[$scpType] ?? [];
                }

                if (isset($userProvidedScopes[$scpType])) {
                    $filteredScopes[$scpType] = $userProvidedScopes[$scpType] ?? [];
                }
            }
        }

        return $filteredScopes;
    }

    /**
     * Returns the scopes that may
     * have descendants that are not
     * listed in the current scope
     * caches
     *
     * @param array $scopeCaches
     * @param array|null $scopeType
     * @param mixed $scopeId
     * @param bool $allowLowerScopes
     * @param bool $skipDescendants
     *
     * @return array
     */
    public static function getScopeListFromCaches(
        $scopeCaches,
        $scopeType = null,
        $scopeId = null,
        $allowLowerScopes = false,
        $skipDescendants = false,
    ): array {
        [$scopeType, $scopeId] = static::resolveScopeTypeAndID(
            scopeType: $scopeType,
            scopeId: $scopeId
        );

        $scopes = $scopeCaches[static::SCOPES_KEY] ?? [];
        $scopesWithAllDescendants = $scopeCaches[static::SCOPES_WITH_ALL_DESCENDANT_KEY] ?? [];

        ksort($scopes);
        ksort($scopesWithAllDescendants);

        $higherScope = null;
        foreach ($scopesWithAllDescendants as $scopeKey => $scopeList) {
            $higherScope = $higherScope === null || $scopeKey < $higherScope
                ? $scopeKey
                : $higherScope;
        }

        if ($higherScope != null) {
            $scope = Scope::find($higherScope);
            if (!$scope::hasModel()) {
                $scopes[$higherScope] = [null];
            }

            $descendants = $scope::getDescendants();
            foreach ($descendants as $descendant) {
                if (!$descendant::hasModel()) {
                    $scopes[$descendant::id()] = [null];
                }
            }
        }

        $filterScopes = null;
        if ($scopeId) {
            $leastScopeType = $scopeType
                ? max($scopeType)
                : null;

            $filterScopes = [
                $leastScopeType => $scopeId[$leastScopeType],
            ];

            if ($allowLowerScopes) {
                $minScopeType = min($scopeType);
                $minScope = Scope::find($minScopeType);
                $minScopeDescendants = $minScope::getDescendants();
                foreach ($minScopeDescendants as $minScopeDescendant) {
                    $filterScopes[$minScopeDescendant::id()] = null;
                }
            }
        }

        if ($filterScopes !== null) {
            $innerScope = [];
            foreach ($scopes as $scopeKey => $scopeList) {
                if (!in_array($scopeKey, array_keys($filterScopes))) {
                    continue;
                }

                $innerScope[$scopeKey] = $scopeList;
            }

            $scopes = $innerScope;
        }

        foreach ($scopesWithAllDescendants as $scopeKey => $scopeList) {
            $scope = Scope::find($scopeKey);
            $curScopeList = !$scope::hasModel()
                ? null
                : $scopeList;

            if ($skipDescendants === false) {
                $newScopes = AdminCacheHandler::getScopeCache(
                    scopeType: $scopeKey,
                    scopeIds: $curScopeList,
                    filterScopes: $filterScopes,
                );

                foreach ($newScopes as $innerScopeKey => $scopeList) {
                    if (
                        $filterScopes !== null &&
                        !in_array($innerScopeKey, array_keys($filterScopes))
                    ) {
                        continue;
                    }

                    $scopes[$innerScopeKey] = array_unique([
                        ...($scopes[$innerScopeKey] ?? []),
                        ...$scopeList,
                    ]);
                }
            }

            if (
                $curScopeList &&
                (
                    $filterScopes === null ||
                    ($filterScopes !== null && in_array($scopeKey, array_keys($filterScopes)))
                )
            ) {
                if ($scopeId[$scopeKey] ?? null) {
                    $curScopeList = array_intersect(
                        $scopeId[$scopeKey],
                        $curScopeList,
                    );
                }

                $scopes[$scopeKey] = array_unique([
                    ...($scopes[$scopeKey] ?? []),
                    ...$curScopeList,
                ]);
            }
        }

        return $scopes;
    }

    /**
     * Returns the allowed scopes
     * based on the passed permission
     * keys by aggrigating the
     * allowed, disallowed and role caches
     *
     * @param mixed $permissionKey
     * @param \App\Models\User|\Illuminate\Contracts\Auth\Authenticatable|null $user
     * @param array|null $scopeType
     * @param mixed $scopeId
     * @param mixed $allowLowerScopes
     * @param bool $skipDescendants
     * @param bool $combined
     *
     * @return array
     */
    public static function getAllowedScopeId(
        $permissionKey = null,
        $user = null,
        $scopeType = null,
        $scopeId = null,
        $allowLowerScopes = false,
        $skipDescendants = false,
        $combined = false,
    ): array {
        [$scopeType, $scopeId] = static::resolveScopeTypeAndID(
            scopeType: $scopeType,
            scopeId: $scopeId
        );

        $user ??= Auth::user();

        $cacheKey = static::getRoleCacheKeyForUser($user);
        if (!Cache::has($cacheKey)) {
            return [];
        }

        $userCache = Cache::get($cacheKey);
        if ($permissionKey && !is_array($permissionKey)) {
            $permissionKey = [$permissionKey];
        }

        $allowedPermissions = [];
        $disallowedPermissions = [];
        $permissionCaches = $userCache['permission'];
        $allowedRoleCaches = static::allowedRoleCaches(
            $userCache,
            permissionKey: $permissionKey,
            scopeType: $scopeType,
            scopeId: $scopeId,
            allowLowerScopes: $allowLowerScopes,
            skipDescendants: $skipDescendants,
        );

        if ($permissionKey || $combined == true) {
            $allowedPermissions = static::getResolvedPermissionCaches(
                permissionCaches: $permissionCaches,
                permissionKey: $permissionKey,
                scopeType: $scopeType,
                scopeId: $scopeId,
                allowLowerScopes: $allowLowerScopes,
                skipDescendants: $skipDescendants,
                allowed: true,
            );

            $disallowedPermissions = static::getResolvedPermissionCaches(
                permissionCaches: $permissionCaches,
                permissionKey: $permissionKey,
                scopeType: $scopeType,
                scopeId: $scopeId,
                allowLowerScopes: $allowLowerScopes,
                skipDescendants: $skipDescendants,
                allowed: false,
            );
        }

        $allowedScopes = [];
        $disallowedScopes = [];
        foreach ($allowedRoleCaches as $roleCache) {
            $scopes = $roleCache[static::SCOPES_KEY];
            foreach ($scopes as $scopeKey => $scopeList) {
                $allowedScopes[$scopeKey] ??= [];
                $allowedScopes[$scopeKey] = array_unique([
                    ...$allowedScopes[$scopeKey],
                    ...$scopeList,
                ]);
            }
        }

        foreach ($allowedPermissions as $permissionCache) {
            $scopes = $permissionCache[static::SCOPES_KEY];
            foreach ($scopes as $scopeKey => $scopeList) {
                $allowedScopes[$scopeKey] ??= [];
                $allowedScopes[$scopeKey] = array_unique([
                    ...$allowedScopes[$scopeKey],
                    ...$scopeList,
                ]);
            }
        }

        foreach ($disallowedPermissions as $permissionCache) {
            $scopes = $permissionCache[static::SCOPES_KEY];
            foreach ($scopes as $scopeKey => $scopeList) {
                $disallowedScopes[$scopeKey] ??= [];
                $disallowedScopes[$scopeKey] = array_unique([
                    ...$disallowedScopes[$scopeKey],
                    ...$scopeList,
                ]);
            }
        }

        $finalScopeList = [];
        foreach ($allowedScopes as $scopeKey => $scopeList) {
            if (isset($disallowedScopes[$scopeKey])) {
                $notAllowed = $disallowedScopes[$scopeKey];
                $scopeList = collect($scopeList)
                    ->filter(fn ($singleScopeId) => !in_array($singleScopeId, $notAllowed))
                    ->toArray();
            }

            $finalScopeList[$scopeKey] = $scopeList;
        }

        return $finalScopeList;
    }

    /**
     * Returns the allowed scope types for
     * the provided user
     *
     * @param \App\Models\User|\Illuminate\Contracts\Auth\Authenticatable|string|null $user
     * @param mixed $permission
     * @param bool $skipDescendants
     * @param bool $combined
     *
     * @return array
     */
    public static function getUserScopeTypes($user = null, $permission = null, $skipDescendants = false, $combined = false): array {
        $user ??= Auth::user();

        $cacheKey = static::getRoleCacheKeyForUser($user);
        if (!Cache::has($cacheKey)) {
            return [];
        }

        $userCache = Cache::get($cacheKey);
        $permissionCaches = $userCache['permission'];
        $allowedRoleCaches = static::allowedRoleCaches(
            userCache: $userCache,
            permissionKey: $permission,
            forMaxScope: true,
            skipDescendants: $skipDescendants,
        );

        if ($permission || $combined == true) {
            $allowedPermissions = static::getResolvedPermissionCaches(
                permissionCaches: $permissionCaches,
                permissionKey: $permission,
                skipDescendants: $skipDescendants,
                allowed: true,
            );
        }

        $allowedScopes = [
            ...$allowedRoleCaches,
            ...($allowedPermissions ?? []),
        ];

        $scopeTypes = [];
        foreach ($allowedScopes as $allowedScope) {
            $scopeTypes = [
                ...$scopeTypes,
                ...$allowedScope[static::SCOPES_KEY],
            ];
        }

        return array_unique($scopeTypes);
    }

    /**
     * Returns the current user
     * maximum scope type
     *
     * @param \App\Models\User|\Illuminate\Contracts\Auth\Authenticatable|string|null $user
     * @param mixed $permission
     * @param bool $skipDescendants
     * @param bool $combined
     *
     * @return int|null
     */
    public static function getMaximumScopeType($user = null, $permission = null, $skipDescendants = false, $combined = false): int|null {
        $scopeTypes = static::getUserScopeTypes(
            user: $user,
            permission: $permission,
            skipDescendants: $skipDescendants,
            combined: $combined,
        );

        return count($scopeTypes) == 0
            ? null
            : min($scopeTypes);
    }

    /**
     * Format the scope type and scope id
     *
     * @param mixed $scopeType
     * @param mixed $scopeId
     *
     * @return array
     */
    public static function resolveScopeTypeAndID($scopeType, $scopeId): array {
        if ($scopeId && !is_array($scopeId)) {
            $scopeId = [$scopeId];
        }

        if ($scopeType && !is_array($scopeType)) {
            if ($scopeId && !Arr::isAssoc($scopeId)) {
                $scopeId = [$scopeType => $scopeId];
            }

            $scopeType = [$scopeType];
        }

        if (!is_array($scopeType)) {
            $scopeType = $scopeType
                ? [$scopeType]
                : [];
        }

        if (!is_array($scopeId)) {
            $scopeId = $scopeId
                ? [$scopeId]
                : [];
        }

        if (Arr::isAssoc($scopeId)) {
            $scopeType = array_unique([
                ...$scopeType,
                ...array_keys($scopeId),
            ]);
        }

        if (count($scopeType) == 0) {
            $scopeType = null;
        }

        if (count($scopeId) == 0) {
            $scopeId = null;
        }

        if ($scopeId !== null) {
            foreach ($scopeId as $scopeKey => $scopeList) {
                $scopeId[$scopeKey] = !is_array($scopeList)
                    ? [$scopeList]
                    : $scopeList;
            }
        }

        return [$scopeType, $scopeId];
    }
}

<?php

namespace Helper\Permission;

use Helper\Cache\AdminCacheHandler;
use Helper\Cache\PermissionCacheHandler;
use Helper\Cache\RoleCacheHandler;
use Helper\Type\Scope\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait ScopeBasedQueryForUser {

    /**
     * A scope that can be called to apply the
     * roleBasedQueryForScopes() to the current model
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param \App\Models\User|\Illuminate\Contracts\Auth\Authenticatable|string|null $user
     * @param string|null $currenUserPermission
     * @param string|array|null $otherUserPermission
     * @param bool $includeMaxScope
     * @param bool $excludeCurrent
     * @param \Closure|null $roleBindingQuery
     * @param \Closure|null $permissionOverrideQuery
     * @param array|null $scopeType
     * @param mixed $scopeId
     * @param bool $skipDescendants
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeApplyRoleBasedQuery(
        Builder $query,
        $user = null,
        $currentUserPermission = null,
        $otherUserPermission = null,
        $includeMaxScope = false,
        $excludeCurrent = true,
        $roleBindingQuery = null,
        $permissionOverrideQuery = null,
        $scopeType = null,
        $scopeId = null,
        $skipDescendants = false,
    ) {
        if (is_string($user)) {
            $otherUserPermission = $currentUserPermission;
            $currentUserPermission = $user;
            $user = null;
        }

        if ($otherUserPermission !== null && !is_array($otherUserPermission)) {
            $otherUserPermission = [$otherUserPermission];
        }

        if ($user == null) {
            $user = Auth::user();
        }

        if ($excludeCurrent) {
            $query->whereNot('id', $user->id);
        }

        [$scopeType, $scopeId] = RoleCacheHandler::resolveScopeTypeAndID(
            scopeType: $scopeType,
            scopeId: $scopeId
        );

        $maxScopeType = RoleCacheHandler::getMaximumScopeType(
            user: $user,
            permission: $currentUserPermission,
            skipDescendants: $skipDescendants,
        );

        $scope = Scope::find($maxScopeType);
        $descendants = $scope::getDescendants();

        if ($includeMaxScope) {
            $descendants = [
                $scope,
                ...$descendants,
            ];
        }

        $allowedScopeIds = [];
        $hasHigherScopes = false;
        $allAllowedScopes = RoleCacheHandler::getAllowedScopeId(
            permissionKey: $currentUserPermission,
            user: $user,
            skipDescendants: $skipDescendants,
        );

        $allowedScopeTypes = [];
        foreach ($allAllowedScopes as $allowedScopeType => $allowedScopeList) {
            if (
                ($includeMaxScope && $allowedScopeType < $maxScopeType) ||
                (!$includeMaxScope && $allowedScopeType <= $maxScopeType)
            ) {
                continue;
            }

            $filteredScopeList = $allowedScopeList;
            if (isset($scopeId[$allowedScopeType])) {
                $filterScopeIds = $scopeId[$allowedScopeType];
                if (!is_array($filterScopeIds)) {
                    $filterScopeIds = [$filterScopeIds];
                }

                $filteredScopeList = array_intersect($allowedScopeList, $filterScopeIds);
            }

            $allowedScope = Scope::find($allowedScopeType);
            if (!$allowedScope::hasModel()) {
                $hasHigherScopes = true;
                continue;
            }

            $allScopes = AdminCacheHandler::getCacheFromScope($allowedScopeType);
            $commonScopeList = array_intersect($filteredScopeList, $allScopes);

            array_push($allowedScopeTypes, $allowedScopeType);
            if (count($commonScopeList) == count($allScopes)) {
                continue;
            }

            $allowedScopeIds[$allowedScopeType] = $filteredScopeList;
        }

        $commonQuery = function ($query) use ($descendants, $allowedScopeIds, $allowedScopeTypes) {
            $queryApplied = false;
            $query
                ->where(function ($query) use (&$queryApplied, $descendants, $allowedScopeIds, $allowedScopeTypes) {
                    foreach ($descendants as $descendant) {
                        $descendantId = $descendant::id();
                        $descendantModel = $descendant::getModel();
                        if (
                            $descendantModel &&
                            (
                                (isset($allowedScopeIds[$descendantId]) && count($allowedScopeIds[$descendantId]) == 0) ||
                                (!isset($allowedScopeIds[$descendantId]) && !in_array($descendant::id(), $allowedScopeTypes))
                            )
                        ) {
                            continue;
                        }

                        $queryApplied = true;
                        $query
                            ->orWhere(function ($query) use ($descendantId, $allowedScopeIds) {
                                $query->where('scope_type', $descendantId);

                                if (!isset($allowedScopeIds[$descendantId])) {
                                    return;
                                }

                                $query->whereIn('scope_id', $allowedScopeIds[$descendantId]);
                            });
                    }
                });

            if (!$queryApplied) {
                $query->whereNull('id');
            }
        };

        $allowedRoleIds = [];
        if ($otherUserPermission !== null) {
            $roleCaches = PermissionCacheHandler::getRoleIdsCache();
            foreach ($roleCaches as $roleId) {
                $permissions = PermissionCacheHandler::getRolePermissionKeys($roleId);
                $foundPermission = array_intersect($otherUserPermission, $permissions);

                if (count($foundPermission) == 0) {
                    continue;
                }

                array_push($allowedRoleIds, $roleId);
            }

            if (count($allowedRoleIds) == 0) {
                return $query->whereNull('id');
            }
        }

        return $query
            ->where(function ($query) use ($commonQuery, $otherUserPermission, $allowedRoleIds, $roleBindingQuery, $permissionOverrideQuery, $hasHigherScopes) {
                if ($hasHigherScopes) {
                    $query
                        ->orWhere(function ($query) use ($otherUserPermission) {
                            $query
                                ->whereDoesntHave('userRoleBindings', function ($query) {
                                    $query->withInActiveDateRange();
                                });

                            if ($otherUserPermission) {
                                $query
                                    ->whereDoesntHave('userPermissionOverrides', function ($query) {
                                        $query->withInActiveDateRange();
                                    });
                            }
                        });
                }

                $query
                    ->orWhereHas('userRoleBindings', function ($query) use ($commonQuery, $otherUserPermission, $allowedRoleIds, $roleBindingQuery) {
                        if ($otherUserPermission) {
                            $query->whereIn('role_id', $allowedRoleIds);
                        }

                        if ($roleBindingQuery) {
                            $query->where($roleBindingQuery);
                        }

                        $query
                            ->withInActiveDateRange()
                            ->where($commonQuery);
                    });

                if ($otherUserPermission !== null) {
                    $query
                        ->orWhereHas('userPermissionOverrides', function ($query) use ($commonQuery, $otherUserPermission, $permissionOverrideQuery) {
                            if ($otherUserPermission) {
                                $query->whereIn('permission_id', $otherUserPermission);
                            }

                            if ($permissionOverrideQuery) {
                                $query->where($permissionOverrideQuery);
                            }

                            $query
                                ->where('allow', true)
                                ->withInActiveDateRange()
                                ->where($commonQuery);
                        });
                }
            });
    }
}
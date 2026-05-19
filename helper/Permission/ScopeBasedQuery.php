<?php

namespace Helper\Permission;

use Helper\Cache\AdminCacheHandler;
use Helper\Cache\RoleCacheHandler;
use Helper\Type\Scope\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

trait ScopeBasedQuery {

    /**
     * The scope type column that will
     * be used when applying the
     * scope based query
     *
     * @var string|null $scopeTypeColumn
     *
     * The scope id column that will
     * be used when applying the
     * scope based query
     *
     * @var string|array $scopeIdColumn
     */

    /**
     * Applies scope based query on the tables
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param mixed $permissionKey
     * @param array|null $scopeType
     * @param mixed $scopeId
     * @param \App\Models\User|\Illuminate\Contracts\Auth\Authenticatable|null $user
     * @param bool|array $includeUpperScopes
     * @param \Closure|null $whereCallback
     * @param \Closure|null $orWhereCallback
     * @param bool $allowLowerScopes
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeApplyRoleBasedQuery(
        Builder $query,
        $permissionKey = null,
        $scopeType = null,
        $scopeId = null,
        $user = null,
        $includeUpperScopes = false,
        $allowLowerScopes = false,
        $skipDescendants = false,
        $whereCallback = null,
        $orWhereCallback = null,
    ): Builder {
        /**
         * $this->scope refers to the
         * SCOPE_BUSINESS_GROUP, SCOPE_ORGANIZATION, SCOPE_BRANCH and SCOPE_BRANCH_SHOP
         * models
         */
        if ($scopeType === null && isset($this->scope) && $scopeId !== null && !Arr::isAssoc($scopeId)) {
            $scopeId[$this->scope] = $scopeId;
        }

        [$scopeType, $scopeId] = RoleCacheHandler::resolveScopeTypeAndID(
            scopeType: $scopeType,
            scopeId: $scopeId
        );

        $filteredScopes = RoleCacheHandler::getAllowedScopeId(
            permissionKey: $permissionKey,
            user: $user,
            scopeType: $scopeType,
            scopeId: $scopeId,
            allowLowerScopes: $allowLowerScopes,
            skipDescendants: $skipDescendants,
        );

        if (count($filteredScopes) == 0) {
            return $query->whereNull('id');
        }

        if (isset($this->scope)) {
            $scopeList = $filteredScopes[$this->scope] ?? [];
            if ($includeUpperScopes) {
                foreach ($filteredScopes as $scopeKey => $scopeListInner) {
                    $newUpperScopeLists = AdminCacheHandler::getUpperScopeIds($scopeKey, $scopeListInner);

                    foreach ($newUpperScopeLists as $scopeTypeInner => $newScopeList) {
                        if ($scopeTypeInner !== $this->scope) {
                            continue;
                        }

                        $scopeList = array_unique([
                            ...$scopeList,
                            ...$newScopeList,
                        ]);
                    }
                }
            }

            if (count($scopeList) == 0) {
                return $query->whereNull('id');
            }

            // Applies filter based on their parent scope
            if ($scopeId !== null && Arr::isAssoc($scopeId)) {
                $scope = Scope::find($this->scope);
                $parentScope = $scope::getParentScope();
                if ($parentScope && isset($scopeId[$parentScope::id()])) {
                    $parentScopeIds = $scopeId[$parentScope::id()];
                    if (!is_array($parentScopeIds)) {
                        $parentScopeIds = [$parentScopeIds];
                    }

                    $parentRelationKey = $scope::parentModelRelationKey();
                    if ($parentRelationKey) {
                        $query->whereIn($parentRelationKey, $parentScopeIds);
                    }
                }
            }

            return $query->whereIn('id', $scopeList);
        }

        $scopeTypeColumn = 'scope';
        $scopeIdColumn = 'scope_id';
        if (isset($this->scopeTypeColumn)) {
            $scopeTypeColumn = $this->scopeTypeColumn;
        }

        if (isset($this->scopeIdColumn)) {
            $scopeIdColumn = $this->scopeIdColumn;
        }

        $queryApplied = false;
        if ($whereCallback) {
            $query->where($whereCallback);
        }

        $query
            ->where(function ($query) use ($filteredScopes, $scopeTypeColumn, $scopeIdColumn, &$queryApplied, $includeUpperScopes, $orWhereCallback) {
                if ($orWhereCallback) {
                    $query->orWhere($orWhereCallback);
                }

                if (is_array($scopeIdColumn)) {
                    $scopeTypeColumn = null;
                    $allowedScopeKeys = array_keys($scopeIdColumn);
                }

                $filteredScopesIncludingUpperScopes = [];
                foreach ($filteredScopes as $scopeKey => $scopeList) {
                    if (is_array($scopeIdColumn) && !in_array($scopeKey, $allowedScopeKeys)) {
                        continue;
                    }

                    $filteredScopesIncludingUpperScopes[$scopeKey] = $scopeList;
                    if (
                        (is_bool($includeUpperScopes) && $includeUpperScopes === true) ||
                        (is_array($includeUpperScopes) && in_array($scopeKey, $includeUpperScopes))
                    ) {
                        $newUpperScopeLists = AdminCacheHandler::getUpperScopeIds($scopeKey, $scopeList);
                        foreach ($newUpperScopeLists as $scopeTypeInner => $newScopeList) {
                            $filteredScopesIncludingUpperScopes[$scopeTypeInner] = array_unique([
                                ...$filteredScopesIncludingUpperScopes[$scopeTypeInner] ?? [],
                                ...$newScopeList,
                            ]);
                        }
                    }
                }

                if (is_array($includeUpperScopes)) {
                    foreach ($includeUpperScopes as $includedUpperScope) {
                        $upperScope = Scope::find($includedUpperScope);
                        if ($upperScope::hasModel()) {
                            continue;
                        }

                        $queryApplied = true;
                        $query
                            ->orWhere(function ($query) use ($upperScope, $scopeIdColumn, $scopeTypeColumn) {
                                $query
                                    ->where($scopeTypeColumn, $upperScope::id())
                                    ->whereNull($scopeIdColumn);
                            });
                    }
                }

                foreach ($filteredScopesIncludingUpperScopes as $scopeKey => $scopeList) {
                    $queryApplied = true;

                    $query
                        ->orWhere(function ($query) use ($scopeKey, $scopeList, $scopeTypeColumn, $scopeIdColumn) {
                            $localScopeIDColumn = $scopeIdColumn;
                            if (is_array($scopeIdColumn)) {
                                $localScopeIDColumn = $scopeIdColumn[$scopeKey];
                            }

                            if ($scopeTypeColumn) {
                                $query->where($scopeTypeColumn, $scopeKey);
                            }

                            $scope = Scope::find($scopeKey);
                            if ($scope::hasModel()) {
                                $query->whereIn($localScopeIDColumn, $scopeList);
                            }
                        });
                }
            });

        if (!$queryApplied) {
            return $query->whereNull('id');
        }

        return $query;
    }
}
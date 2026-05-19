<?php

namespace Helper\Cache;

use App\Models\Scope\BusinessGroup;
use Exception;
use Helper\Type\Scope\Scope;
use Illuminate\Support\Facades\Cache;

class AdminCacheHandler {

    /**
     * The key used to store the
     * Admin structure caches like
     * Business Group, Organization, Branch and Branch Shop
     *
     * @var string CACHE_KEY
     */
    protected const CACHE_KEY = 'admin:structure:cache';

    protected const ALL_ORGANIZATIONS_CACHE = 'admin:structure:organization:all';
    protected const ALL_BRANCHES_CACHE = 'admin:structure:branch:all';
    protected const ALL_BRANCH_SHOPS_CACHE = 'admin:structure:branch:shop:all';
    protected const ALL_BUSINESS_GROUPS_CACHE = 'admin:structure:business:group:all';

    protected const BUSINESS_GROUP_ORGANIZATIONS_CACHE = 'admin:structure:business:group:organizations';
    protected const BUSINESS_GROUP_BRANCHES_CACHE = 'admin:structure:business:group:branches';
    protected const BUSINESS_GROUP_BRANCH_SHOPS_CACHE = 'admin:structure:business:group:branch:shops';

    protected const ORGANIZATION_BRANCHES_CACHE = 'admin:structure:organization:branches';
    protected const ORGANIZATION_BRANCH_SHOPS_CACHE = 'admin:structure:organization:branch:shops';
    protected const BRANCH_BRANCH_SHOPS_CACHE = 'admin:structure:branch:branch:shops';

    protected const BRANCH_SHOP_BRANCH_CACHE = 'admin:structure:branch:shop:branch';
    protected const BRANCH_ORGANIZATION_CACHE = 'admin:structure:branch:organization';
    protected const ORGANIZATION_BUSINESS_GROUP_CACHE = 'admin:structure:organization:business:group';

    protected const SCOPE_CACHE_MAP = [
        SCOPE_ROOT => self::ALL_BUSINESS_GROUPS_CACHE,
        SCOPE_BUSINESS_GROUP => self::BUSINESS_GROUP_ORGANIZATIONS_CACHE,
        SCOPE_ORGANIZATION => self::ORGANIZATION_BRANCHES_CACHE,
        SCOPE_BRANCH => self::BRANCH_BRANCH_SHOPS_CACHE,
    ];

    protected const UPPER_SCOPE_MAP = [
        SCOPE_BRANCH_SHOP => self::BRANCH_SHOP_BRANCH_CACHE,
        SCOPE_BRANCH => self::BRANCH_ORGANIZATION_CACHE,
        SCOPE_ORGANIZATION => self::ORGANIZATION_BUSINESS_GROUP_CACHE,
    ];

    protected const ALL_CACHE_MAP_KEY = [
        SCOPE_BUSINESS_GROUP => self::ALL_BUSINESS_GROUPS_CACHE,
        SCOPE_ORGANIZATION => self::ALL_ORGANIZATIONS_CACHE,
        SCOPE_BRANCH => self::ALL_BRANCHES_CACHE,
        SCOPE_BRANCH_SHOP => self::ALL_BRANCH_SHOPS_CACHE,
    ];

    /**
     * Returns the admin structure
     * cache
     *
     * @param string|null $cacheKey
     * @return array
     */
    public static function getCache($cacheKey = null): array {
        $cacheKey = $cacheKey ?? static::CACHE_KEY;

        if (!Cache::has($cacheKey)) {
            static::updateCache();
        }

        return Cache::get($cacheKey, []);
    }

    /**
     * Returns all the admin structure
     * cache of a scope
     *
     * @param int $scope
     * @return array
     */
    public static function getCacheFromScope($scope): array {
        $cacheKey = static::ALL_CACHE_MAP_KEY[$scope];
        return static::getCache($cacheKey);
    }

    /**
     * Returns the scope cache
     * map for the selected scope
     *
     * @param int $scopeType
     * @return string
     */
    protected static function scopeCacheMap($scopeType): string {
        return static::SCOPE_CACHE_MAP[$scopeType];
    }

    /**
     * Returns the upper scope cache
     * map for the selected scope
     *
     * @param int $scopeType
     * @return array
     */
    protected static function upperScopeCacheMap($scopeType): string {
        return static::UPPER_SCOPE_MAP[$scopeType];
    }

    /**
     * Stores a cache based on their scope
     *
     * @return void
     */
    public static function updateCache(): void {
        $businessGroups = BusinessGroup::query()
            ->with([
                'organizations' => function ($query) {
                    $query
                        ->select('id', 'business_group_id')
                        ->withoutScopeBasedQuery()
                        ->with([
                            'branches' => function ($query) {
                                $query
                                    ->select('id', 'organization_id')
                                    ->withoutScopeBasedQuery()
                                    ->with([
                                        'branchShops' => function ($query) {
                                            $query
                                                ->select('id', 'branch_id')
                                                ->withoutScopeBasedQuery();
                                        },
                                    ]);
                            },
                        ]);
                },
            ])
            ->withoutScopeBasedQuery()
            ->select('id')
            ->get();

        $businessGroupCache = [];

        $businessGroupOrganizations = [];
        $businessGroupBranches = [];
        $businessGroupBranchShops = [];

        $organizationBranches = [];
        $organizationBranchShops = [];

        $branchBranchShops = [];

        $branchShopBranch = [];
        $branchOrganization = [];
        $organizationBusinessGroup = [];

        $allOrganizations = [];
        $allBranches = [];
        $allBranchShops = [];
        foreach ($businessGroups as $businessGroup) {
            $businessGroupBranches[$businessGroup->id] = [];
            $businessGroupBranchShops[$businessGroup->id] = [];

            $organizationIds = [];
            $organizationCache = [];
            foreach ($businessGroup->organizations as $organization) {
                $organizationBusinessGroup[$organization->id] = $businessGroup->id;

                $organizationBranchShops[$organization->id] = [];
                array_push($organizationIds, $organization->id);

                $branchIds = [];
                $branchCache = [];
                foreach ($organization->branches as $branch) {
                    $branchOrganization[$branch->id] = $organization->id;
                    array_push($branchIds, $branch->id);

                    $branchShopIds = [];
                    $branchCache[$branch->id] = [];
                    foreach ($branch->branchShops as $branchShop) {
                        $branchShopBranch[$branchShop->id] = $branch->id;
                        array_push($branchShopIds, $branchShop->id);
                        array_push($branchCache[$branch->id], $branchShop->id);
                    }

                    $branchBranchShops[$branch->id] = $branchShopIds;
                    $allBranchShops = [...$allBranchShops, ...$branchShopIds];
                    $businessGroupBranchShops[$businessGroup->id] = [
                        ...$businessGroupBranchShops[$businessGroup->id],
                        ...$branchShopIds,
                    ];

                    $organizationBranchShops[$organization->id] = [
                        ...$organizationBranchShops[$organization->id],
                        ...$branchShopIds,
                    ];
                }

                $organizationCache[$organization->id] = $branchCache;
                $organizationBranches[$organization->id] = $branchIds;
                $allBranches = [...$allBranches, ...$branchIds];

                $businessGroupBranches[$businessGroup->id] = [
                    ...$businessGroupBranches[$businessGroup->id],
                    ...$branchIds,
                ];
            }

            $businessGroupCache[$businessGroup->id] = $organizationCache;
            $businessGroupOrganizations[$businessGroup->id] = $organizationIds;
            $allOrganizations = [...$allOrganizations, ...$organizationIds];
        }

        Cache::put(static::CACHE_KEY, $businessGroupCache);
        Cache::put(static::BUSINESS_GROUP_ORGANIZATIONS_CACHE, $businessGroupOrganizations);
        Cache::put(static::BUSINESS_GROUP_BRANCHES_CACHE, $businessGroupBranches);
        Cache::put(static::BUSINESS_GROUP_BRANCH_SHOPS_CACHE, $businessGroupBranchShops);

        Cache::put(static::ORGANIZATION_BRANCHES_CACHE, $organizationBranches);
        Cache::put(static::ORGANIZATION_BRANCH_SHOPS_CACHE, $organizationBranchShops);
        Cache::put(static::BRANCH_BRANCH_SHOPS_CACHE, $branchBranchShops);

        Cache::put(static::ALL_ORGANIZATIONS_CACHE, $allOrganizations);
        Cache::put(static::ALL_BRANCHES_CACHE, $allBranches);
        Cache::put(static::ALL_BRANCH_SHOPS_CACHE, $allBranchShops);
        Cache::put(static::ALL_BUSINESS_GROUPS_CACHE, array_keys($businessGroupCache));

        Cache::put(static::BRANCH_SHOP_BRANCH_CACHE, $branchShopBranch);
        Cache::put(static::BRANCH_ORGANIZATION_CACHE, $branchOrganization);
        Cache::put(static::ORGANIZATION_BUSINESS_GROUP_CACHE, $organizationBusinessGroup);
    }

    /**
     * Returns the caches of a specific
     * Scope and its descendants
     * based on the scope type
     * and scope id
     *
     * @param int $scopeType
     * @param int|array|null $scopeIds
     * @param array|null $defaultFilterScopes
     * @param array|null $filterScopes
     * @param array $scopes
     * @param bool $isFirstCall
     *
     * @return array
     */
    public static function getScopeCache($scopeType, $scopeIds = null, $defaultFilterScopes = null, $filterScopes = null, &$scopes = [], $isFirstCall = true): array {
        if ($isFirstCall) {
            $defaultFilterScopes = $filterScopes;
        }

        if ($scopeIds !== null && count($scopeIds) == 0) {
            return [];
        }

        if ($scopeIds !== null && !is_array($scopeIds)) {
            $scopeIds = [$scopeIds];
        }

        if ($scopeIds) {
            $filterScopes ??= [];
            $filterScopes[$scopeType] = array_unique([
                ...($filterScopes[$scopeType] ?? []),
                ...$scopeIds,
            ]);
        }

        $scope = Scope::find($scopeType);
        $descendant = $scope::directDescendantWithModel();
        if (!$descendant) {
            return [];
        }

        if ($scope::hasModel() && $scopeIds === null) {
            throw new Exception('scope id should not be null');
        }

        if (!$scope::hasModel() && $filterScopes === null) {
            foreach (static::ALL_CACHE_MAP_KEY as $scopeKey => $scopeCacheKey) {
                $scopes[$scopeKey] = static::getCache($scopeCacheKey);
            }

            return $scopes;
        }

        $allowedScopeTypes = null;
        if ($defaultFilterScopes !== null) {
            $allowedScopeTypes = array_keys($defaultFilterScopes);
        }

        $scopeCacheMapKey = static::scopeCacheMap($scopeType);
        $scopeList = static::getCache($scopeCacheMapKey);

        $descendantType = $descendant::id();
        if ($scope::hasModel()) {
            if (($filterScopes[$scopeType] ?? null) !== null) {
                $filterKeys = array_flip($filterScopes[$scopeType]);
                $scopeList = array_intersect_key($scopeList, $filterKeys);
            }

            $scopeList = array_values($scopeList);
            $scopeList = array_merge(...$scopeList);
        }

        if (($filterScopes[$descendantType] ?? null) !== null) {
            $scopeList = array_intersect($scopeList, $filterScopes[$descendantType]);
        }

        $scopeList = array_values($scopeList);
        if (
            $defaultFilterScopes === null ||
            (
                $defaultFilterScopes !== null &&
                in_array($descendantType, $allowedScopeTypes)
            )
        ) {
            $scopes[$descendantType] = $scopeList;

            $filterScopes ??= [];
            $filterScopes[$descendantType] = array_unique([
                ...$scopeList,
                ...($filterScopes[$descendantType] ?? []),
            ]);
        }

        $leastScopeType = $defaultFilterScopes !== null
            ? max($allowedScopeTypes)
            : null;

        if (
            $defaultFilterScopes === null ||
            (
                $defaultFilterScopes !== null &&
                $descendantType <= $leastScopeType
            )
        ) {
            static::getScopeCache(
                scopeType: $descendantType,
                scopeIds: $scopeList,
                defaultFilterScopes: $defaultFilterScopes,
                filterScopes: $filterScopes,
                scopes: $scopes,
                isFirstCall: false,
            );
        }

        return $scopes;
    }

    /**
     * Returns the upper scope ids of a specific model
     *
     * @param int $scopeType
     * @param int|array $scopeIds
     * @param array $scopes
     *
     * @return array
     */
    public static function getUpperScopeIds($scopeType, $scopeIds, &$scopes = []): array {
        if (!is_array($scopeIds)) {
            $scopeIds = [$scopeIds];
        }

        $scope = Scope::find($scopeType);
        $parentScope = $scope::getParentScope();
        if (!$scope::hasModel() || !$parentScope || !$parentScope::hasModel()) {
            return $scopes;
        }

        $scopeCacheKey = static::upperScopeCacheMap($scopeType);
        $scopeCache = static::getCache($scopeCacheKey);

        $parentScopeIds = [];
        foreach ($scopeIds as $scopeId) {
            $parentScopeId = $scopeCache[$scopeId] ?? null;
            if (!$parentScopeId) {
                continue;
            }

            $parentScopeIds[$scopeId] = $parentScopeId;
        }

        $scopes[$parentScope::id()] = $parentScopeIds;
        if ($parentScope && $parentScope::hasModel()) {
            return static::getUpperScopeIds($parentScope::id(), $parentScopeIds, $scopes);
        }

        return $scopes;
    }
}
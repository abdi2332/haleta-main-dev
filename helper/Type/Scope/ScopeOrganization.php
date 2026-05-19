<?php

namespace Helper\Type\Scope;

use App\Models\Scope\Organization;

class ScopeOrganization extends Scope {
    public static $id = SCOPE_ORGANIZATION;
    public static $name = 'scopeOrganization';
    public static $model = Organization::class;
    public static $descendants = [
        ScopeBranch::class, ScopeBranchShop::class,
    ];
}
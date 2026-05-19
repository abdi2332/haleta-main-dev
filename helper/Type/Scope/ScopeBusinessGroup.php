<?php

namespace Helper\Type\Scope;

use App\Models\Scope\BusinessGroup;

class ScopeBusinessGroup extends Scope {
    public static $id = SCOPE_BUSINESS_GROUP;
    public static $name = 'scopeBusinessGroup';
    public static $model = BusinessGroup::class;
    public static $descendants = [
        ScopeOrganization::class, ScopeBranch::class,
        ScopeBranchShop::class,
    ];
}
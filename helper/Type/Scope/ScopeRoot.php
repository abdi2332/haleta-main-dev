<?php

namespace Helper\Type\Scope;

class ScopeRoot extends Scope {
    public static $id = SCOPE_ROOT;
    public static $name = 'scopeRoot';
    public static $descendants = [
        ScopeBusinessGroup::class, ScopeOrganization::class,
        ScopeBranch::class, ScopeBranchShop::class,
    ];
}
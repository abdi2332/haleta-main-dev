<?php

namespace Helper\Type\Scope;

use App\Models\Scope\BranchShop;

class ScopeBranchShop extends Scope {
    public static $id = SCOPE_BRANCH_SHOP;
    public static $model = BranchShop::class;
    public static $name = 'scopeBranchShop';
}
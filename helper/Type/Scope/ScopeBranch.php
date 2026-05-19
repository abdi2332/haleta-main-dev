<?php

namespace Helper\Type\Scope;

use App\Models\Scope\Branch;

class ScopeBranch extends Scope {
    public static $id = SCOPE_BRANCH;
    public static $name = 'scopeBranch';
    public static $model = Branch::class;
    public static $descendants = [ScopeBranchShop::class];
}
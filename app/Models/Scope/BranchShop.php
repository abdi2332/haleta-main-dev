<?php

namespace App\Models\Scope;

use App\Models\User;
use Helper\Model\ScopedModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchShop extends ScopedModel {

    /**
     * The scope id associated with this class
     *
     * @var int
     */
    public $scope = SCOPE_BRANCH_SHOP;

    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo {
        return $this->belongsTo(Branch::class);
    }
}
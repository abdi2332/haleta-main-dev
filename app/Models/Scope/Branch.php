<?php

namespace App\Models\Scope;

use App\Models\User;
use Helper\Model\ScopedModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends ScopedModel {

    /**
     * The scope id associated with this class
     *
     * @var int
     */
    public $scope = SCOPE_BRANCH;

    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }

    public function organization(): BelongsTo {
        return $this->belongsTo(Organization::class);
    }

    public function branchShops(): HasMany {
        return $this->hasMany(BranchShop::class);
    }
}
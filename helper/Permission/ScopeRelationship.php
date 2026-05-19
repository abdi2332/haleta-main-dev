<?php

namespace Helper\Permission;

use App\Models\Scope\Branch;
use App\Models\Scope\BranchShop;
use App\Models\Scope\BusinessGroup;
use App\Models\Scope\Organization;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait ScopeRelationship {

    /**
     * Scope Relationship with Business Group
     *
     * @return Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function businessGroup(): BelongsTo {
        return $this->belongsTo(BusinessGroup::class, 'scope_id');
    }

    /**
     * Scope Relationship with Organization
     *
     * @return Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function organization(): BelongsTo {
        return $this->belongsTo(Organization::class, 'scope_id');
    }

    /**
     * Scope Relationship with Branch
     *
     * @return Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function branch(): BelongsTo {
        return $this->belongsTo(Branch::class, 'scope_id');
    }

    /**
     * Scope Relationship with Branch Shop
     *
     * @return Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function branchShop(): BelongsTo {
        return $this->belongsTo(BranchShop::class, 'scope_id');
    }
}
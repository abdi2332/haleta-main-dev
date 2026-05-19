<?php

namespace App\Models\Scope;

use App\Models\User;
use Helper\Model\ScopedModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends ScopedModel {

    /**
     * The scope id associated with this class
     *
     * @var int
     */
    public $scope = SCOPE_ORGANIZATION;

    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }

    public function businessGroup(): BelongsTo {
        return $this->belongsTo(BusinessGroup::class);
    }

    public function branches(): HasMany {
        return $this->hasMany(Branch::class);
    }
}
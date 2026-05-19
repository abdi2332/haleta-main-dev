<?php

namespace App\Models\Scope;

use App\Models\User;
use Helper\Model\ScopedModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessGroup extends ScopedModel {

    /**
     * The scope id associated with this class
     *
     * @var int
     */
    public $scope = SCOPE_BUSINESS_GROUP;

    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }

    public function organizations(): HasMany {
        return $this->hasMany(Organization::class);
    }
}
<?php

namespace App\Models\Role;

use App\Models\User;
use Helper\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserRoleBindingDescendant extends Model {
    use SoftDeletes, ModelTrait;


    /**
     * Fillable attributes
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'scope_id', 'scope', 'user_role_binding_id', 'user_id',
        'user_role_binding_descendant_id', 'include_descendants',
    ];

    /**
     * Relationship Section
     */
    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }

    public function userRoleBinding(): BelongsTo {
        return $this->belongsTo(UserRoleBinding::class);
    }

    public function userRoleBindingDescendants(): HasMany {
        return $this->hasMany(UserRoleBindingDescendant::class);
    }

    public function parent(): BelongsTo {
        return $this->belongsTo(UserRoleBindingDescendant::class, 'user_role_binding_descendant_id');
    }
}

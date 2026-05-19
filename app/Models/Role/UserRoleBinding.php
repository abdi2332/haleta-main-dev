<?php

namespace App\Models\Role;

use App\Models\User;
use Helper\Cache\RoleCacheHandler;
use Helper\Permission\ScopeRelationship;
use Helper\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserRoleBinding extends Model {
    use SoftDeletes,
        ModelTrait,
        ScopeRelationship,
        HasFactory;

    /**
     * the attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'conditions' => 'array',
    ];

    /**
     * Fillable attributes
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'role_id',
        'assigned_by',
        'scope_type',
        'scope_id',
        'include_descendants',
        'conditions',
        'starts_at',
        'ends_at',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void {
        static::created(fn ($roleBinding) => RoleCacheHandler::updateUserCacheFromBinding($roleBinding));
        static::updated(fn ($roleBinding) => RoleCacheHandler::updateUserCacheFromBinding($roleBinding));
        static::deleted(fn ($roleBinding) => RoleCacheHandler::revokeUserRoleBindingCache($roleBinding));
        static::restored(fn ($roleBinding) => RoleCacheHandler::updateUserCacheFromBinding($roleBinding));

        parent::booted();
    }

    /**
     * Relationship Section
     */
    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }

    public function role(): BelongsTo {
        return $this->belongsTo(Role::class);
    }

    public function assignedBy(): BelongsTo {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function userRoleBindingDescendants(): HasMany {
        return $this->hasMany(UserRoleBindingDescendant::class);
    }
    public function rootUserRoleBindingDescendants(): HasMany {
        return $this->hasMany(UserRoleBindingDescendant::class)->whereNull('user_role_binding_descendant_id');
    }
    public function scopeWithInActiveDateRange(Builder $query): Builder {
        $currentTime = date(DATETIME_FORMAT);
        return $query
            ->whereEndDateIsAFterToday()
            ->where('starts_at', '<=', $currentTime);
    }

    public function scopeWhereEndDateIsAfterToday(Builder $query): Builder {
        $currentTime = date(DATETIME_FORMAT);
        return $query
            ->where(function ($query) use ($currentTime) {
                $query
                    ->orWhere('ends_at', '=', null)
                    ->orWhere('ends_at', '>', $currentTime);
            });
    }
}

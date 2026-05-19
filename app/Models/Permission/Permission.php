<?php

namespace App\Models\Permission;

use App\Models\Module\Module;
use App\Models\Role\RolePermission;
use App\Models\Role\UserPermissionOverride;
use App\Models\User;
use Helper\Cache\PermissionCacheHandler;
use Helper\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Permission extends Model {
    use ModelTrait, HasFactory;

    /**
     * the attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'scope' => 'array',
        'allowed_roles' => 'array',
    ];

    /**
     * Fillable attributes
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'key',
        'scope',
        'module_id',
        'name',
        'state',
        'user_id',
        'permission_group_id',
        'unique_per_user',
        'unique_per_scope',
        'allowed_roles',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void {
        static::created(fn ($permission) => PermissionCacheHandler::updateCache());
        static::updated(fn ($permission) => PermissionCacheHandler::updateCache());
        static::deleted(fn ($permission) => PermissionCacheHandler::updateCache());

        parent::booted();
    }

    /**
     * Relationship Section
     */
    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }

    public function module(): BelongsTo {
        return $this->belongsTo(Module::class);
    }

    public function permissionGroup(): BelongsTo {
        return $this->belongsTo(PermissionGroup::class);
    }

    public function rolePermissions(): HasMany {
        return $this->hasMany(RolePermission::class);
    }

    public function userPermissionOverrides(): HasMany {
        return $this->hasMany(UserPermissionOverride::class);
    }
}

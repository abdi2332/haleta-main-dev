<?php

namespace App\Models\Role;

use App\Models\User;
use Helper\Cache\PermissionCacheHandler;
use Helper\Field\Field;
use Helper\Model\BaseModel;
use Helper\Type\Scope\Scope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Role extends BaseModel {
    use HasFactory,SoftDeletes;
    /**
     * the attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'scope' => 'array',
    ];

    /**
     * Fillable attributes
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'scope',
        'is_system',
        'state',
        'user_id',
        'unique_per_user',
        'unique_per_scope',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void {
        static::created(fn ($role) => PermissionCacheHandler::updateRoleCache());
        static::updated(fn ($role) => PermissionCacheHandler::updateRoleCache());
        static::deleted(fn ($role) => PermissionCacheHandler::updateRoleCache());

        parent::booted();
    }

    /**
     * Relationship Section
     */
    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }

    public function rolePermissions(): HasMany {
        return $this->hasMany(RolePermission::class);
    }

    public function userRoleBindings(): HasMany {
        return $this->hasMany(UserRoleBinding::class);
    }

    public function indexFields(): array {
        return [
            Field::id(),
            Field::name(),
            Field::scope(),
            Field::state(),
            Field::isSystem(),
            Field::uniquePerUser(),
            Field::uniquePerScope(),
            Field::permissionsCount(fn ($role) => $role->rolePermissions()->count()),
            Field::scope_(fn ($role) => implode(', ', array_values(Scope::typeNames((array) $role->scope)))),
        ];
    }
}

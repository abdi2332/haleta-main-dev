<?php

namespace App\Models\Permission;

use App\Models\User;
use Helper\Field\Field;
use Helper\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PermissionGroup extends Model {
    use ModelTrait, HasFactory;

    /**
     * Fillable attributes
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'code',
        'level',
        'user_id',
        'permission_group_id',
    ];

    /**
     * Relationship Section
     */
    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }

    public function permissionGroup(): BelongsTo {
        return $this->belongsTo(PermissionGroup::class);
    }

    public function permissions(): HasMany {
        return $this->hasMany(Permission::class);
    }

    public function permissionGroups(): HasMany {
        return $this->hasMany(PermissionGroup::class);
    }

    public function indexFields(): array {
        return [
            Field::id(),
            Field::name(),
            Field::level(),
            Field::code(),
            Field::permissionGroupId(),
            Field::parent(function ($data) {
                $parent = $data->permissionGroup;
                if (!$parent) {
                    return null;
                }

                $fields = [
                    Field::id(),
                    Field::name(),
                    Field::level(),
                ];

                return $parent->resource($fields);
            }),
        ];
    }

    public function dropdown(): array {
        return [
            Field::id(),
            Field::name(),
        ];
    }
}

<?php

namespace App\Models\Role;

use App\Models\Permission\Permission;
use App\Models\User;
use Helper\Cache\RoleCacheHandler;
use Helper\Field\Field;
use Helper\Permission\ScopeRelationship;
use Helper\Traits\ModelTrait;
use Helper\Type\Scope\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserPermissionOverride extends Model {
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
        'permission_id',
        'assigned_by',
        'scope_type',
        'scope_id',
        'include_descendants',
        'conditions',
        'starts_at',
        'ends_at',
        'allow',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void {
        static::created(fn ($permissionOverride) => RoleCacheHandler::updateUserCacheFromOverride($permissionOverride));
        static::updated(fn ($permissionOverride) => RoleCacheHandler::updateUserCacheFromOverride($permissionOverride));
        static::deleted(fn ($permissionOverride) => RoleCacheHandler::revokeUserPermissionOverrideCache($permissionOverride));
        static::restored(fn ($permissionOverride) => RoleCacheHandler::updateUserCacheFromOverride($permissionOverride));

        parent::booted();
    }

    /**
     * Relationship Section
     */
    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }

    public function permission(): BelongsTo {
        return $this->belongsTo(Permission::class);
    }

    public function assignedBy(): BelongsTo {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function userPermissionOverrideDescendants(): HasMany {
        return $this->hasMany(UserPermissionOverrideDescendant::class);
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

    /**
     * Get only root level descendants
     */
    public function rootDescendants(): HasMany {
        return $this->hasMany(UserPermissionOverrideDescendant::class)
            ->whereNull('user_permission_override_descendant_id');
    }

    /**
     * Build tree structure recursively for descendants
     */
    private function buildDescendantTree($descendants, $parentKey = null): array {
        return $descendants->map(function ($descendant, $index) use ($parentKey) {
            $currentKey = $parentKey ? "{$parentKey}-{$index}" : "{$descendant->user_permission_override_id}-{$index}";
            $scopeDetails = getScopeIdAndName(scope: $descendant->scope, scopeId: $descendant->scope_id);

            // Get only direct children of this descendant
            $childDescendants = $descendant->userPermissionOverrideDescendants;
            $hasChildren = $childDescendants->isNotEmpty();

            $node = [
                'id' => $descendant->id,
                'key' => $currentKey,
                'name' => $scopeDetails['name'] ?? "Scope {$descendant->scope_id}",
                'isParent' => $hasChildren,
                'scope' => $descendant->scope,
                'scope_name' => Scope::typeNames($descendant->scope),
                'scope_id' => $descendant->scope_id,
                'scope_details' => $scopeDetails,
                'include_descendants' => $descendant->include_descendants,
                'user_permission_override_id' => $descendant->user_permission_override_id,
                'user_permission_override_descendant_id' => $descendant->user_permission_override_descendant_id,
            ];

            if ($hasChildren) {
                $node['children'] = $this->buildDescendantTree($childDescendants, $currentKey);
            }

            return $node;
        })->toArray();
    }

    /**
     * Fields that will be use when
     * Returning data to the browser
     *
     * @return array
     */
    public function indexFields(): array {
        return [
            Field::id(),
            Field::allow(),
            Field::endsAt(),
            Field::startsAt(),
            Field::conditions(),
            Field::permissionId(),
            Field::includeDescendants(),
            Field::permission(fn ($data) => $data->permission->name),
            Field::scopeType(fn ($data) => Scope::typeNames($data->scope_type)),
            Field::make('children', fn ($data) => $this->buildDescendantTree($data->rootDescendants)),
            Field::make('scope_id', fn ($data) => getScopeIdAndName(scope: $data->scope_type, scopeId: $data->scope_id)),
            Field::make('assigned_by', fn ($data) => $data->assignedBy ? $data->assignedBy->getFullNameAttribute() : null),
        ];
    }
}

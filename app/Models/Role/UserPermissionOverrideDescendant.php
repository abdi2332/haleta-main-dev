<?php

namespace App\Models\Role;

use App\Models\User;
use Helper\Field\Field;
use Helper\Traits\ModelTrait;
use Helper\Type\Scope\Scope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserPermissionOverrideDescendant extends Model {
    use SoftDeletes, ModelTrait;

    /**
     * Fillable attributes
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'scope_id',
        'scope',
        'user_permission_override_id',
        'user_id',
        'user_permission_override_descendant_id',
        'include_descendants',
    ];

    /**
     * Relationship Section
     */
    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }

    public function userPermissionOverride(): BelongsTo {
        return $this->belongsTo(UserPermissionOverride::class);
    }

    public function userPermissionOverrideDescendants(): HasMany {
        return $this->hasMany(UserPermissionOverrideDescendant::class);
    }

    /**
     * Get parent descendant
     */
    public function parentDescendant(): BelongsTo {
        return $this->belongsTo(UserPermissionOverrideDescendant::class, 'user_permission_override_descendant_id');
    }

    /**
     * Build tree structure recursively for descendants
     */
    private function buildDescendantTree($descendants, $parentKey): array {
        return $descendants->map(function ($descendant, $index) use ($parentKey) {
            $currentKey = "{$parentKey}-{$index}";
            $scopeDetails = getScopeIdAndName(scope: $descendant->scope, scopeId: $descendant->scope_id);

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
        $childDescendants = $this->userPermissionOverrideDescendants;
        $hasChildren = $childDescendants->isNotEmpty();

        $fields = [
            Field::id(),
            Field::includeDescendants(),
            Field::user_permission_override_id(),
            Field::user_permission_override_descendant_id(),
            Field::make('isParent', fn ($data) => $hasChildren),
            Field::make('scope', fn ($data) => Scope::typeNames($data->scope)),
            Field::make('scope_id', fn ($data) => getScopeIdAndName(scope: $data->scope, scopeId: $data->scope_id)),
        ];

        if ($hasChildren) {
            $fields[] = Field::make('children', function ($data) {
                return $this->buildDescendantTree($data->userPermissionOverrideDescendants, (string) $data->id);
            });
        }

        return $fields;
    }
}

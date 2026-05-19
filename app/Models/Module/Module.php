<?php

namespace App\Models\Module;

use App\Models\Permission\Permission;
use App\Models\User;
use Helper\Field\Field;
use Helper\Model\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Module extends BaseModel {

    /**
     * Fillable attributes
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'code',
        'user_id',
    ];

    /**
     * Relationship Section
     */
    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }

    public function permissions(): HasMany {
        return $this->hasMany(Permission::class);
    }

    public function indexFields(): array {
        return [
            Field::id(),
            Field::make('name'),
            Field::make('code'),
        ];
    }
    public function idAndNameFields(): array {
        return [
            Field::id(),
            Field::make('name'),
        ];
    }
}

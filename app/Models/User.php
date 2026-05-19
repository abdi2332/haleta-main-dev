<?php

namespace App\Models;

use App\Models\Role\UserPermissionOverride;
use App\Models\Role\UserRoleBinding;
use App\Models\User\UserDetail;
use App\Models\User\UserFieldsTrait;
use Helper\Model\UserModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends UserModel {
    use UserFieldsTrait;

    /**
     * Get the attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'full_name' => 'array',
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    /**
     * Fillable attributes
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'full_name',
        'phone',
        'email',
        'photo',

        'state',
        'user_id',
        'user_detail_id',
    ];

    /**
     * Relationship Section
     */
    public function user(): BelongsTo {
        return $this->belongsTo(User::class);
    }

    public function userDetail(): BelongsTo {
        return $this->belongsTo(UserDetail::class);
    }

    public function userRoleBindings(): HasMany {
        return $this->hasMany(UserRoleBinding::class);
    }

    public function userPermissionOverrides(): HasMany {
        return $this->hasMany(UserPermissionOverride::class);
    }

    public function isLoggedIn(): bool {
        return $this->tokens()
            ->where('revoked', false)
            ->where('expires_at', '>', now())
            ->exists();
    }
}

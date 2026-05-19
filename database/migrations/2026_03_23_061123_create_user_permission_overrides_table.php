<?php

use App\Models\Permission\Permission;
use App\Models\Role\UserPermissionOverride;
use App\Models\Role\UserPermissionOverrideDescendant;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::create(UserPermissionOverride::getTableName(), function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('scope_type');
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->boolean('include_descendants')->default(true);
            $table->json('conditions')->nullable();
            $table->boolean('allow');
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->unsignedBigInteger('no_scope_id')->storedAs("CASE WHEN scope_id IS NULL THEN 0 ELSE scope_id END");
            $table->smallInteger('not_deleted')->nullable()->storedAs("CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END");

            $table->unique(USER_PERMISSION_UNIQUE_COLUMN, USER_PERMISSION_UNIQUE_KEY);
            $table->index(['scope_type', 'scope_id'], 'permission_override_scope_index');

            $table->foreignId('user_id')->constrained(User::getTableName())->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained(User::getTableName())->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('permission_id')->constrained(Permission::getTableName())->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create(UserPermissionOverrideDescendant::getTableName(), function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('scope');
            $table->unsignedBigInteger('scope_id');
            $table->boolean('include_descendants')->default(true);
            $table->smallInteger('not_deleted')->nullable()->storedAs("CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END");
            $table->softDeletes();
            $table->timestamps();

            $table->index(['scope', 'scope_id'], 'permission_override_descendant_scope_index');
            $table->unique(USER_PERMISSION_OVERRIDE_DESCENDANT_UNIQUE_COLUMN, 'override_binding_scope_unique');

            $table->foreignId('user_id')->constrained(User::getTableName())->restrictOnUpdate()->restrictOnDelete();
            $table
                ->foreignId('user_permission_override_id')
                ->constrained(UserPermissionOverride::getTableName(), null, 'permission_override_foreign')
                ->restrictOnUpdate()->restrictOnDelete();
            $table
                ->foreignId('user_permission_override_descendant_id')->nullable()
                ->constrained(UserPermissionOverrideDescendant::getTableName(), null, 'permission_override_descendant_foreign')
                ->restrictOnUpdate()->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists(UserPermissionOverrideDescendant::getTableName());
        Schema::dropIfExists(UserPermissionOverride::getTableName());
    }
};

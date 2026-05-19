<?php

use App\Models\Role\Role;
use App\Models\Role\UserRoleBinding;
use App\Models\Role\UserRoleBindingDescendant;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::create(UserRoleBinding::getTableName(), function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('scope_type');
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->boolean('include_descendants')->default(true);
            $table->json('conditions')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();

            $table->unsignedBigInteger('no_scope_id')->storedAs("CASE WHEN scope_id IS NULL THEN 0 ELSE scope_id END");
            $table->smallInteger('not_deleted')->nullable()->storedAs("CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END");

            $table->softDeletes();
            $table->timestamps();

            $table->unique(USER_ROLE_UNIQUE_COLUMN, USER_ROLE_UNIQUE_KEY);
            $table->index(['scope_type', 'scope_id'], 'role_binding_scope_index');

            $table->foreignId('user_id')->constrained(User::getTableName())->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('role_id')->constrained(Role::getTableName())->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained(User::getTableName())->restrictOnUpdate()->restrictOnDelete();
        });

        Schema::create(UserRoleBindingDescendant::getTableName(), function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('scope');
            $table->unsignedBigInteger('scope_id');
            $table->boolean('include_descendants')->default(true);
            $table->smallInteger('not_deleted')->nullable()->storedAs("CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END");
            $table->softDeletes();
            $table->timestamps();

            $table->index(['scope', 'scope_id'], 'role_binding_descendant_scope_index');
            $table->unique(USER_ROLE_BINDING_DESCENDANT_UNIQUE_COLUMN, 'binding_scope_unique');

            $table->foreignId('user_id')->constrained(User::getTableName())->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('user_role_binding_id')->constrained(UserRoleBinding::getTableName())->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('user_role_binding_descendant_id')->nullable()->constrained(UserRoleBindingDescendant::getTableName())->restrictOnUpdate()->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists(UserRoleBindingDescendant::getTableName());
        Schema::dropIfExists(UserRoleBinding::getTableName());
    }
};

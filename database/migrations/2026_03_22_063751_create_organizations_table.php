<?php

use App\Models\Scope\BusinessGroup;
use App\Models\Scope\Organization;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::create(Organization::getTableName(), function (Blueprint $table) {
            $table->id();
            $table->jsonb('name')->unique();
            $table->string('code')->unique();
            $table->softDeletes();
            $table->timestamps();

            $table->foreignId('user_id')->constrained(User::getTableName())->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('business_group_id')->constrained(BusinessGroup::getTableName())->restrictOnUpdate()->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists(Organization::getTableName());
    }
};

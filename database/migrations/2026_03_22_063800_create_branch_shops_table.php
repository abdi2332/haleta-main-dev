<?php

use App\Models\Scope\Branch;
use App\Models\Scope\BranchShop;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::create(BranchShop::getTableName(), function (Blueprint $table) {
            $table->id();
            $table->jsonb('name')->unique();
            $table->string('code')->unique();
            $table->softDeletes();
            $table->timestamps();

            $table->foreignId('user_id')->constrained(User::getTableName())->restrictOnUpdate()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained(Branch::getTableName())->restrictOnUpdate()->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists(BranchShop::getTableName());
    }
};

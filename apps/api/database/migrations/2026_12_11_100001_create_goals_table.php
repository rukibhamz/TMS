<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goals', function (Blueprint $table) {
            $table->id();
            $table->string('level');
            $table->foreignId('parent_goal_id')->nullable()->constrained('goals')->nullOnDelete();
            $table->foreignId('period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('owner_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('target_value', 12, 2)->nullable();
            $table->string('unit')->nullable();
            $table->decimal('current_value', 12, 2)->default(0);
            $table->decimal('weight', 8, 4)->default(1);
            $table->string('status')->default('active');
            $table->decimal('progress_override', 8, 4)->nullable();
            $table->text('progress_override_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['period_id', 'level']);
            $table->index('department_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goals');
    }
};
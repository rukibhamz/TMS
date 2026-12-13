<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appraisal_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('status')->default('draft');
            $table->date('opens_on')->nullable();
            $table->date('closes_on')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('appraisal_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cycle_id')->constrained('appraisal_cycles')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('weight', 8, 2);
            $table->timestamps();
        });

        Schema::create('appraisals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cycle_id')->constrained('appraisal_cycles')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appraiser_id')->constrained('users')->cascadeOnDelete();
            $table->string('status')->default('draft');
            $table->decimal('total_score', 8, 2)->nullable();
            $table->text('summary')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('disputed_at')->nullable();
            $table->text('dispute_reason')->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['cycle_id', 'user_id']);
        });

        Schema::create('appraisal_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appraisal_id')->constrained('appraisals')->cascadeOnDelete();
            $table->foreignId('criterion_id')->constrained('appraisal_criteria')->cascadeOnDelete();
            $table->decimal('score', 3, 1);
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['appraisal_id', 'criterion_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appraisal_scores');
        Schema::dropIfExists('appraisals');
        Schema::dropIfExists('appraisal_criteria');
        Schema::dropIfExists('appraisal_cycles');
    }
};
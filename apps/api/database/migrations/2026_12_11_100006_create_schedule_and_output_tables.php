<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->text('description')->nullable();
            $table->string('status')->default('planned');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'date', 'start_time']);
            $table->index(['user_id', 'date']);
        });

        Schema::create('schedule_templates', function (Blueprint $table) {
            $table->id();
            $table->string('role');
            $table->unsignedTinyInteger('day_of_week');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('activity');
            $table->string('expected_output')->nullable();
            $table->timestamps();

            $table->index(['role', 'day_of_week']);
        });

        Schema::create('output_targets', function (Blueprint $table) {
            $table->id();
            $table->string('role');
            $table->unsignedTinyInteger('day_of_week');
            $table->string('metric_key');
            $table->decimal('target', 12, 2);
            $table->timestamps();

            $table->unique(['role', 'day_of_week', 'metric_key'], 'output_targets_role_day_metric_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('output_targets');
        Schema::dropIfExists('schedule_templates');
        Schema::dropIfExists('schedule_items');
    }
};
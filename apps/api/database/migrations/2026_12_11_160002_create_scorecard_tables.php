<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scorecard_definitions', function (Blueprint $table) {
            $table->id();
            $table->string('role');
            $table->string('scoring_style');
            $table->string('name');
            $table->unsignedInteger('version')->default(1);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('scorecard_measures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('definition_id')->constrained('scorecard_definitions')->cascadeOnDelete();
            $table->string('name');
            $table->decimal('weight', 8, 2)->nullable();
            $table->decimal('target', 8, 2)->nullable();
            $table->string('source_type');
            $table->string('metric_key')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('scorecard_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('definition_id')->constrained('scorecard_definitions')->cascadeOnDelete();
            $table->date('week_ending');
            $table->json('values');
            $table->decimal('score', 8, 2);
            $table->string('rag')->nullable();
            $table->boolean('serious_failure')->default(false);
            $table->foreignId('entered_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'definition_id', 'week_ending']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scorecard_entries');
        Schema::dropIfExists('scorecard_measures');
        Schema::dropIfExists('scorecard_definitions');
    }
};
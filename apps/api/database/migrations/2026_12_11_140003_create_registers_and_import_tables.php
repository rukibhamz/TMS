<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programme_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('area_key')->nullable();
            $table->string('rating');
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('mitigation')->nullable();
            $table->date('deadline')->nullable();
            $table->text('trigger')->nullable();
            $table->text('escalation_route')->nullable();
            $table->string('status')->default('open');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['programme_id', 'rating', 'status']);
        });

        Schema::create('commitments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programme_id')->constrained()->cascadeOnDelete();
            $table->string('outcome_type');
            $table->string('counterparty')->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('next_action')->nullable();
            $table->date('deadline')->nullable();
            $table->string('status')->default('open');
            $table->string('pathway_stage')->nullable();
            $table->string('proof_data')->nullable();
            $table->string('proof_testimony')->nullable();
            $table->string('proof_artefact')->nullable();
            $table->string('proof_story')->nullable();
            $table->string('system_record_ref')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['programme_id', 'status']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programme_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('review_type');
            $table->date('due_date');
            $table->string('status')->default('scheduled');
            $table->string('decision')->nullable();
            $table->date('held_on')->nullable();
            $table->text('question')->nullable();
            $table->text('outcome_summary')->nullable();
            $table->string('proof_link')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['programme_id', 'review_type']);
        });

        Schema::create('import_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('source_type');
            $table->string('file_name');
            $table->string('stored_path');
            $table->json('mapping')->nullable();
            $table->string('status')->default('uploaded');
            $table->json('report')->nullable();
            $table->timestamps();

            $table->index(['department_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_jobs');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('commitments');
        Schema::dropIfExists('risks');
    }
};

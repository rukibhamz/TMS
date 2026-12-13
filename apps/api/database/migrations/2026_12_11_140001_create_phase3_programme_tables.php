<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lookup_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->string('list_key');
            $table->json('options');
            $table->timestamps();

            $table->unique(['department_id', 'list_key']);
        });

        Schema::create('programme_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type')->default('event');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('template_phases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('programme_templates')->cascadeOnDelete();
            $table->unsignedSmallInteger('phase_no');
            $table->string('name');
            $table->integer('window_start_days');
            $table->integer('window_end_days');
            $table->string('day_band')->nullable();
            $table->timestamps();

            $table->unique(['template_id', 'phase_no']);
        });

        Schema::create('template_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('programme_templates')->cascadeOnDelete();
            $table->foreignId('phase_id')->constrained('template_phases')->cascadeOnDelete();
            $table->string('ref');
            $table->string('title');
            $table->string('area_key')->nullable();
            $table->string('owner_role')->nullable();
            $table->integer('offset_days')->default(0);
            $table->timestamps();

            $table->unique(['template_id', 'ref']);
        });

        Schema::create('programmes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('programme_templates')->nullOnDelete();
            $table->string('type')->default('event');
            $table->string('name');
            $table->string('location')->nullable();
            $table->string('tier')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status')->default('planned');
            $table->string('date_status')->default('date_to_be_set');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['department_id', 'status']);
        });

        Schema::create('readiness_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('days_to_go_max');
            $table->decimal('target', 5, 2);
            $table->timestamps();

            $table->unique(['department_id', 'days_to_go_max']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('readiness_targets');
        Schema::dropIfExists('programmes');
        Schema::dropIfExists('template_items');
        Schema::dropIfExists('template_phases');
        Schema::dropIfExists('programme_templates');
        Schema::dropIfExists('lookup_lists');
    }
};

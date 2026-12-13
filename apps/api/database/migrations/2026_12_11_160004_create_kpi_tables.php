<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpi_configs', function (Blueprint $table) {
            $table->id();
            $table->string('scope');
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->foreignId('period_id')->constrained()->cascadeOnDelete();
            $table->json('weights');
            $table->date('effective_from');
            $table->timestamps();
        });

        Schema::create('kpi_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type');
            $table->unsignedBigInteger('entity_id');
            $table->foreignId('period_id')->constrained()->cascadeOnDelete();
            $table->json('metrics');
            $table->decimal('score', 8, 2);
            $table->timestamp('computed_at');
            $table->timestamps();

            $table->unique(['entity_type', 'entity_id', 'period_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_snapshots');
        Schema::dropIfExists('kpi_configs');
    }
};
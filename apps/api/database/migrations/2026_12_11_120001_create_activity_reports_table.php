<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('generated_by')->constrained('users')->cascadeOnDelete();
            $table->string('range_type'); // daily, weekly, monthly
            $table->date('period_start');
            $table->date('period_end');
            $table->json('summary');
            $table->timestamp('generated_at');
            $table->timestamps();

            $table->index(['user_id', 'range_type', 'period_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_reports');
    }
};

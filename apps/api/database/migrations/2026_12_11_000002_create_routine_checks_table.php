<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routine_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('routine_templates')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('occurrence_on');
            $table->string('status')->default('pending');
            $table->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('done_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['template_id', 'occurrence_on', 'user_id']);
            $table->index(['user_id', 'occurrence_on']);
            $table->index(['template_id', 'occurrence_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('routine_checks');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_buckets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->string('name');
            $table->string('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['department_id', 'name']);
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->foreignId('bucket_id')
                ->nullable()
                ->after('owner_role')
                ->constrained('task_buckets')
                ->nullOnDelete();
            $table->index('bucket_id');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('bucket_id');
        });

        Schema::dropIfExists('task_buckets');
    }
};

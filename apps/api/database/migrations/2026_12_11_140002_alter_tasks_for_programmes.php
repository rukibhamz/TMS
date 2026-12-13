<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('goal_id')->nullable()->change();
            $table->foreignId('assignee_id')->nullable()->change();

            $table->foreignId('programme_id')->nullable()->after('goal_id')->constrained()->nullOnDelete();
            $table->foreignId('template_item_id')->nullable()->after('programme_id')->constrained('template_items')->nullOnDelete();
            $table->string('ref')->nullable()->after('template_item_id');
            $table->foreignId('phase_id')->nullable()->after('ref')->constrained('template_phases')->nullOnDelete();
            $table->string('area_key')->nullable()->after('phase_id');
            $table->string('owner_role')->nullable()->after('area_key');

            $table->index(['programme_id', 'status', 'due_date']);
            $table->unique(['programme_id', 'ref']);
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropUnique(['programme_id', 'ref']);
            $table->dropIndex(['programme_id', 'status', 'due_date']);
            $table->dropConstrainedForeignId('phase_id');
            $table->dropConstrainedForeignId('template_item_id');
            $table->dropConstrainedForeignId('programme_id');
            $table->dropColumn(['ref', 'area_key', 'owner_role']);
            $table->foreignId('goal_id')->nullable(false)->change();
            $table->foreignId('assignee_id')->nullable(false)->change();
        });
    }
};

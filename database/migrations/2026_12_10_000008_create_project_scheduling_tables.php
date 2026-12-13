<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyek_id')->constrained('proyeks')->cascadeOnDelete();
            $table->foreignId('wbs_item_id')->nullable()->constrained('wbs_items')->nullOnDelete();
            $table->string('nama', 180);
            $table->date('planned_start');
            $table->date('planned_end');
            $table->date('actual_start')->nullable();
            $table->date('actual_end')->nullable();
            $table->decimal('bobot_rencana', 5, 2)->default(0);
            $table->decimal('progress_persen', 5, 2)->default(0);
            $table->enum('status', ['planned', 'in_progress', 'completed', 'delayed'])->default('planned');
            $table->timestamps();
        });

        Schema::create('project_task_dependencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('project_tasks')->cascadeOnDelete();
            $table->foreignId('predecessor_task_id')->constrained('project_tasks')->cascadeOnDelete();
            $table->enum('type', ['FS', 'SS', 'FF'])->default('FS');

            $table->unique(['task_id', 'predecessor_task_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_task_dependencies');
        Schema::dropIfExists('project_tasks');
    }
};

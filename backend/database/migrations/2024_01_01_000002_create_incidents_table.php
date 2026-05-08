<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->text('description');
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->enum('status', ['open', 'in_progress', 'resolved', 'closed', 'cancelled'])->default('open');
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_date')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Indexes for performance with large datasets
            $table->index('status');
            $table->index('priority');
            $table->index('assigned_to');
            $table->index('due_date');
            $table->index(['status', 'priority']);
            $table->index(['assigned_to', 'status']);
            $table->index('created_at');
        });

        // Fulltext index (MySQL)
        if (config('database.default') === 'mysql') {
            \DB::statement('ALTER TABLE incidents ADD FULLTEXT incidents_fulltext_idx (title, description)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('incidents');
    }
};

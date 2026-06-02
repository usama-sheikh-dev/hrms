<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Training module per developer guide: programs → sessions → enrollments.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('hrms_training_enrollments');
        Schema::dropIfExists('hrms_training_sessions');
        Schema::dropIfExists('hrms_training_programs');
        Schema::dropIfExists('hrms_training_courses');

        Schema::enableForeignKeyConstraints();

        Schema::create('hrms_training_programs', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('durationHours')->nullable();
            $table->foreignId('trainerId')
                ->nullable()
                ->constrained('hrms_employees')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->index('status');
        });

        Schema::create('hrms_training_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('trainingId')
                ->constrained('hrms_training_programs')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->date('sessionDate');
            $table->time('startTime');
            $table->time('endTime');
            $table->string('location', 255)->nullable();
            $table->foreignId('trainerId')
                ->nullable()
                ->constrained('hrms_employees')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->enum('status', ['scheduled', 'completed', 'cancelled'])->default('scheduled');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->index(['trainingId', 'sessionDate']);
            $table->index(['status', 'sessionDate']);
        });

        Schema::create('hrms_training_enrollments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('trainingId')
                ->constrained('hrms_training_programs')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('employeeId')
                ->constrained('hrms_employees')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->enum('status', ['assigned', 'in_progress', 'completed', 'dropped'])->default('assigned');
            $table->timestamp('completedAt')->nullable();
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['trainingId', 'employeeId']);
            $table->index(['employeeId', 'status']);
        });
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('hrms_training_enrollments');
        Schema::dropIfExists('hrms_training_sessions');
        Schema::dropIfExists('hrms_training_programs');
        Schema::enableForeignKeyConstraints();
    }
};

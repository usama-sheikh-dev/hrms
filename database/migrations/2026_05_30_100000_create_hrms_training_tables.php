<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_training_courses')) {
            Schema::create('hrms_training_courses', function (Blueprint $table): void {
                $table->id();
                $table->string('externalCode', 40)->nullable()->unique();
                $table->string('title', 200);
                $table->string('provider', 150);
                $table->unsignedSmallInteger('durationDays')->default(1);
                $table->unsignedSmallInteger('capacity')->default(20);
                $table->enum('status', ['open', 'full', 'closed'])->default('open');
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('hrms_training_enrollments')) {
            Schema::create('hrms_training_enrollments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('employeeId')
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->foreignId('courseId')
                    ->constrained('hrms_training_courses')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->enum('status', ['nominated', 'approved', 'completed', 'cancelled'])->default('nominated');
                $table->date('nominatedAt');
                $table->date('scheduledStart')->nullable();
                $table->date('scheduledEnd')->nullable();
                $table->date('completedAt')->nullable();
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

                $table->index(['employeeId', 'status']);
                $table->index(['courseId', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_training_enrollments');
        Schema::dropIfExists('hrms_training_courses');
    }
};

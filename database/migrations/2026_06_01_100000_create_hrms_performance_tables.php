<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Performance module: goals, reviews, feedback (simple functional version).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hrms_performance_goals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employeeId')
                ->constrained('hrms_employees')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('targetValue', 100)->nullable();
            $table->date('deadline')->nullable();
            $table->enum('status', ['active', 'achieved', 'missed', 'cancelled'])->default('active');
            $table->integer('createdBy')->nullable()->comment('login.loginId');
            $table->foreign('createdBy')
                ->references('loginId')
                ->on('login')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->index(['employeeId', 'status']);
        });

        Schema::create('hrms_performance_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employeeId')
                ->constrained('hrms_employees')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('reviewerId')
                ->constrained('hrms_employees')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('reviewPeriod', 50);
            $table->decimal('score', 4, 2)->nullable();
            $table->text('comments')->nullable();
            $table->enum('status', ['draft', 'submitted', 'acknowledged'])->default('draft');
            $table->date('reviewedAt')->nullable();
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->index(['employeeId', 'status']);
            $table->index(['reviewerId', 'reviewPeriod']);
        });

        Schema::create('hrms_performance_feedback', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employeeId')
                ->constrained('hrms_employees')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('givenBy')
                ->constrained('hrms_employees')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->enum('type', ['manager', 'peer', 'self']);
            $table->text('content');
            $table->boolean('isAnonymous')->default(false);
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->index(['employeeId', 'createdAt']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_performance_feedback');
        Schema::dropIfExists('hrms_performance_reviews');
        Schema::dropIfExists('hrms_performance_goals');
    }
};

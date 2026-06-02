<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_jobs')) {
            Schema::create('hrms_jobs', function (Blueprint $table): void {
                $table->id();
                $table->string('title', 150);
                $table->foreignId('departmentId')
                    ->constrained('hrms_departments')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->text('description')->nullable();
                $table->text('requirements')->nullable();
                $table->string('experienceLevel', 50)->nullable();
                $table->unsignedInteger('positionsCount')->default(1);
                $table->enum('status', ['draft', 'open', 'closed', 'on_hold'])->default('draft');
                $table->integer('postedBy')->nullable()->comment('login.loginId');
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });

            if (Schema::hasTable('login')) {
                Schema::table('hrms_jobs', function (Blueprint $table): void {
                    $table->foreign('postedBy')
                        ->references('loginId')
                        ->on('login')
                        ->nullOnDelete()
                        ->cascadeOnUpdate();
                });
            }
        }

        if (! Schema::hasTable('hrms_candidates')) {
            Schema::create('hrms_candidates', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 150);
                $table->string('email', 150)->nullable();
                $table->string('phone', 20)->nullable();
                $table->string('resumePath', 500)->nullable();
                $table->timestamp('createdAt')->useCurrent();
            });
        }

        if (! Schema::hasTable('hrms_job_applications')) {
            Schema::create('hrms_job_applications', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('candidateId')
                    ->constrained('hrms_candidates')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->foreignId('jobId')
                    ->constrained('hrms_jobs')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->enum('stage', ['applied', 'shortlisted', 'interview', 'selected', 'rejected'])->default('applied');
                $table->text('notes')->nullable();
                $table->timestamp('appliedAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

                $table->unique(['candidateId', 'jobId']);
            });
        }

        if (! Schema::hasTable('hrms_interviews')) {
            Schema::create('hrms_interviews', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('applicationId')
                    ->constrained('hrms_job_applications')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->dateTime('scheduledAt');
                $table->string('location', 255)->nullable();
                $table->foreignId('interviewerId')
                    ->constrained('hrms_employees')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->enum('status', ['scheduled', 'completed', 'cancelled', 'no_show'])->default('scheduled');
                $table->text('feedback')->nullable();
                $table->unsignedTinyInteger('score')->nullable();
                $table->timestamp('createdAt')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_interviews');
        Schema::dropIfExists('hrms_job_applications');
        Schema::dropIfExists('hrms_candidates');
        Schema::dropIfExists('hrms_jobs');
    }
};

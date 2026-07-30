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
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_jobs');
    }
};

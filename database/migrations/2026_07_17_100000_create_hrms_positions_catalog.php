<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_position_projects')) {
            Schema::create('hrms_position_projects', function (Blueprint $table) {
                $table->id();
                $table->string('code', 80)->unique();
                $table->string('name', 255);
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('hrms_positions')) {
            Schema::create('hrms_positions', function (Blueprint $table) {
                $table->id();
                $table->string('sourceKey', 64)->unique();
                $table->string('name', 255);
                $table->string('category', 50);
                $table->foreignId('projectId')
                    ->nullable()
                    ->constrained('hrms_position_projects')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->string('payScaleLabel', 50)->nullable();
                $table->boolean('allowsTimeScale')->default(false);
                $table->unsignedInteger('sortOrder')->default(0);
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->string('sourceSheet', 100)->nullable();
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

                $table->index(['category', 'status']);
                $table->index(['projectId', 'status']);
            });
        }

        if (! Schema::hasTable('hrms_position_employee_types')) {
            Schema::create('hrms_position_employee_types', function (Blueprint $table) {
                $table->foreignId('positionId')
                    ->constrained('hrms_positions')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->foreignId('employeeTypeId')
                    ->constrained('hrms_employee_types')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();

                $table->primary(['positionId', 'employeeTypeId']);
            });
        }

        if (! Schema::hasTable('hrms_quotas')) {
            Schema::create('hrms_quotas', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->unsignedInteger('sortOrder')->default(0);
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasTable('hrms_posting_slots')) {
            Schema::create('hrms_posting_slots', function (Blueprint $table) {
                $table->id();
                $table->foreignId('positionId')
                    ->nullable()
                    ->constrained('hrms_positions')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->string('sourceDesignation', 255);
                $table->string('placeOfPosting', 150);
                $table->string('wingStation', 150)->nullable();
                $table->string('section', 150)->nullable();
                $table->string('furtherPostedIn', 150)->nullable();
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

                $table->index(['positionId', 'status']);
                $table->index(['placeOfPosting', 'wingStation']);
            });
        }

        if (Schema::hasTable('hrms_designations') && ! Schema::hasColumn('hrms_designations', 'positionId')) {
            Schema::table('hrms_designations', function (Blueprint $table) {
                $table->foreignId('positionId')
                    ->nullable()
                    ->after('id')
                    ->constrained('hrms_positions')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('hrms_employees') && ! Schema::hasColumn('hrms_employees', 'positionId')) {
            Schema::table('hrms_employees', function (Blueprint $table) {
                $table->foreignId('positionProjectId')
                    ->nullable()
                    ->after('employeeTypeId')
                    ->constrained('hrms_position_projects')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('positionId')
                    ->nullable()
                    ->after('positionProjectId')
                    ->constrained('hrms_positions')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('hrms_employees') && Schema::hasColumn('hrms_employees', 'designationId')) {
            Schema::table('hrms_employees', function (Blueprint $table) {
                $table->foreignId('designationId')->nullable()->change();
            });
        }

        if (Schema::hasTable('hrms_employee_postings') && ! Schema::hasColumn('hrms_employee_postings', 'positionId')) {
            Schema::table('hrms_employee_postings', function (Blueprint $table) {
                $table->foreignId('positionId')
                    ->nullable()
                    ->after('employeeId')
                    ->constrained('hrms_positions')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
                $table->foreignId('postingSlotId')
                    ->nullable()
                    ->after('positionId')
                    ->constrained('hrms_posting_slots')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hrms_employee_postings')) {
            Schema::table('hrms_employee_postings', function (Blueprint $table) {
                if (Schema::hasColumn('hrms_employee_postings', 'postingSlotId')) {
                    $table->dropConstrainedForeignId('postingSlotId');
                }
                if (Schema::hasColumn('hrms_employee_postings', 'positionId')) {
                    $table->dropConstrainedForeignId('positionId');
                }
            });
        }

        if (Schema::hasTable('hrms_employees') && Schema::hasColumn('hrms_employees', 'positionId')) {
            Schema::table('hrms_employees', function (Blueprint $table) {
                $table->dropConstrainedForeignId('positionId');
                $table->dropConstrainedForeignId('positionProjectId');
            });
        }

        if (Schema::hasTable('hrms_designations') && Schema::hasColumn('hrms_designations', 'positionId')) {
            Schema::table('hrms_designations', fn (Blueprint $table) => $table->dropConstrainedForeignId('positionId'));
        }

        Schema::dropIfExists('hrms_posting_slots');
        Schema::dropIfExists('hrms_quotas');
        Schema::dropIfExists('hrms_position_employee_types');
        Schema::dropIfExists('hrms_positions');
        Schema::dropIfExists('hrms_position_projects');
    }
};

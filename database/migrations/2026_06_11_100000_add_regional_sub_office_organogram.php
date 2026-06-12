<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hrms_org_regional_offices', function (Blueprint $table) {
            $table->id();
            $table->string('externalId', 64)->unique();
            $table->foreignId('headId')
                ->constrained('hrms_org_heads')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name', 150);
            $table->unsignedSmallInteger('sortOrder')->default(0);
            $table->boolean('isFixed')->default(false);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['headId', 'code']);
            $table->index(['headId', 'status']);
        });

        Schema::create('hrms_org_sub_offices', function (Blueprint $table) {
            $table->id();
            $table->string('externalId', 64)->unique();
            $table->foreignId('regionalOfficeId')
                ->constrained('hrms_org_regional_offices')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('code', 40);
            $table->string('name', 150);
            $table->unsignedSmallInteger('sortOrder')->default(0);
            $table->boolean('isFixed')->default(false);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['regionalOfficeId', 'code']);
            $table->index(['regionalOfficeId', 'status']);
        });

        Schema::table('hrms_org_wings', function (Blueprint $table) {
            $table->dropForeign(['headId']);
        });

        Schema::table('hrms_org_wings', function (Blueprint $table) {
            $table->unsignedBigInteger('headId')->nullable()->change();
            $table->foreignId('regionalOfficeId')
                ->nullable()
                ->after('headId')
                ->constrained('hrms_org_regional_offices')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->foreignId('subOfficeId')
                ->nullable()
                ->after('regionalOfficeId')
                ->constrained('hrms_org_sub_offices')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->enum('officeScope', ['head_office', 'regional_office', 'sub_office'])
                ->default('head_office')
                ->after('subOfficeId');

            $table->foreign('headId')
                ->references('id')
                ->on('hrms_org_heads')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });

        foreach (['hrms_org_sections', 'hrms_org_section_1', 'hrms_org_section_2'] as $tierTable) {
            if (Schema::hasTable($tierTable) && ! Schema::hasColumn($tierTable, 'officeScope')) {
                Schema::table($tierTable, function (Blueprint $table) {
                    $table->enum('officeScope', ['head_office', 'regional_office', 'sub_office'])
                        ->default('head_office')
                        ->after('name');
                });
            }
        }

        if (Schema::hasTable('hrms_org_units') && ! Schema::hasColumn('hrms_org_units', 'officeScope')) {
            Schema::table('hrms_org_units', function (Blueprint $table) {
                $table->enum('officeScope', ['head_office', 'regional_office', 'sub_office'])
                    ->nullable()
                    ->after('level');
            });
        }

        DB::statement("ALTER TABLE hrms_org_units MODIFY COLUMN level ENUM(
            'head',
            'regional_office',
            'sub_office',
            'wing',
            'section',
            'sub_section_1',
            'sub_section_2'
        ) NOT NULL");

        DB::statement("ALTER TABLE hrms_org_unit_tier_map MODIFY COLUMN level ENUM(
            'head',
            'regional_office',
            'sub_office',
            'wing',
            'section',
            'sub_section_1',
            'sub_section_2'
        ) NOT NULL");

        foreach (['hrms_employees', 'hrms_designations'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (! Schema::hasColumn($tableName, 'orgRegionalOfficeId')) {
                    $table->unsignedBigInteger('orgRegionalOfficeId')->nullable()->after('orgHeadId');
                }
                if (! Schema::hasColumn($tableName, 'orgSubOfficeId')) {
                    $table->unsignedBigInteger('orgSubOfficeId')->nullable()->after('orgRegionalOfficeId');
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['hrms_designations', 'hrms_employees'] as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    if (Schema::hasColumn($tableName, 'orgSubOfficeId')) {
                        $table->dropColumn('orgSubOfficeId');
                    }
                    if (Schema::hasColumn($tableName, 'orgRegionalOfficeId')) {
                        $table->dropColumn('orgRegionalOfficeId');
                    }
                });
            }
        }

        if (Schema::hasTable('hrms_org_units')) {
            Schema::table('hrms_org_units', function (Blueprint $table) {
                if (Schema::hasColumn('hrms_org_units', 'officeScope')) {
                    $table->dropColumn('officeScope');
                }
            });
        }

        foreach (['hrms_org_section_2', 'hrms_org_section_1', 'hrms_org_sections'] as $tierTable) {
            if (Schema::hasTable($tierTable) && Schema::hasColumn($tierTable, 'officeScope')) {
                Schema::table($tierTable, function (Blueprint $table) {
                    $table->dropColumn('officeScope');
                });
            }
        }

        if (Schema::hasTable('hrms_org_wings')) {
            Schema::table('hrms_org_wings', function (Blueprint $table) {
                $table->dropForeign(['regionalOfficeId']);
                $table->dropForeign(['subOfficeId']);
                $table->dropColumn(['regionalOfficeId', 'subOfficeId', 'officeScope']);
            });
        }

        Schema::dropIfExists('hrms_org_sub_offices');
        Schema::dropIfExists('hrms_org_regional_offices');
    }
};

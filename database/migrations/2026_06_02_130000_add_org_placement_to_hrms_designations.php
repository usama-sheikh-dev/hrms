<?php

declare(strict_types=1);

use App\Support\HrmsOrganogram;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_designations')) {
            return;
        }

        Schema::table('hrms_designations', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_designations', 'roleLevelCode')) {
                $table->string('roleLevelCode', 20)->nullable()->after('name');
            }
            foreach ([
                'orgHeadId',
                'orgWingId',
                'orgSectionId',
                'orgSubSection1Id',
                'orgSubSection2Id',
            ] as $column) {
                if (! Schema::hasColumn('hrms_designations', $column)) {
                    $table->unsignedBigInteger($column)->nullable();
                }
            }
        });

        if (HrmsOrganogram::usesTierTables()) {
            Schema::table('hrms_designations', function (Blueprint $table): void {
                $table->foreign('orgHeadId')
                    ->references('id')->on('hrms_org_heads')
                    ->cascadeOnUpdate()->nullOnDelete();
                $table->foreign('orgWingId')
                    ->references('id')->on('hrms_org_wings')
                    ->cascadeOnUpdate()->nullOnDelete();
                $table->foreign('orgSectionId')
                    ->references('id')->on('hrms_org_sections')
                    ->cascadeOnUpdate()->nullOnDelete();
                $table->foreign('orgSubSection1Id')
                    ->references('id')->on('hrms_org_section_1')
                    ->cascadeOnUpdate()->nullOnDelete();
                $table->foreign('orgSubSection2Id')
                    ->references('id')->on('hrms_org_section_2')
                    ->cascadeOnUpdate()->nullOnDelete();
            });
        } else {
            Schema::table('hrms_designations', function (Blueprint $table): void {
                foreach (['orgHeadId', 'orgWingId', 'orgSectionId', 'orgSubSection1Id', 'orgSubSection2Id'] as $col) {
                    if (Schema::hasColumn('hrms_designations', $col)) {
                        $table->foreign($col)
                            ->references('id')->on('hrms_org_units')
                            ->cascadeOnUpdate()
                            ->nullOnDelete();
                    }
                }
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_designations')) {
            return;
        }

        Schema::table('hrms_designations', function (Blueprint $table): void {
            foreach (['orgHeadId', 'orgWingId', 'orgSectionId', 'orgSubSection1Id', 'orgSubSection2Id'] as $col) {
                if (Schema::hasColumn('hrms_designations', $col)) {
                    try {
                        $table->dropForeign([$col]);
                    } catch (\Throwable) {
                        // FK name may differ per environment.
                    }
                }
            }
            if (Schema::hasColumn('hrms_designations', 'roleLevelCode')) {
                $table->dropColumn('roleLevelCode');
            }
            $table->dropColumn([
                'orgHeadId',
                'orgWingId',
                'orgSectionId',
                'orgSubSection1Id',
                'orgSubSection2Id',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hrms_employees', function (Blueprint $table) {
            $table->foreignId('orgHeadId')
                ->nullable()
                ->after('departmentId')
                ->constrained('hrms_org_units')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->foreignId('orgWingId')
                ->nullable()
                ->after('orgHeadId')
                ->constrained('hrms_org_units')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->foreignId('orgSectionId')
                ->nullable()
                ->after('orgWingId')
                ->constrained('hrms_org_units')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->foreignId('orgSubSection1Id')
                ->nullable()
                ->after('orgSectionId')
                ->constrained('hrms_org_units')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->foreignId('orgSubSection2Id')
                ->nullable()
                ->after('orgSubSection1Id')
                ->constrained('hrms_org_units')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('hrms_employees', function (Blueprint $table) {
            $table->dropForeign(['orgHeadId']);
            $table->dropForeign(['orgWingId']);
            $table->dropForeign(['orgSectionId']);
            $table->dropForeign(['orgSubSection1Id']);
            $table->dropForeign(['orgSubSection2Id']);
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

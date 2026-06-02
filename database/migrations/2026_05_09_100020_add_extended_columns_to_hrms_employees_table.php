<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hrms_employees', function (Blueprint $table) {
            if (! Schema::hasColumn('hrms_employees', 'empNumber')) {
                $table->string('empNumber', 50)->nullable()->unique('hrms_employees_empNumber_unique')->after('id')
                    ->comment('Official emp # if different from employeeCode');
            }
            if (! Schema::hasColumn('hrms_employees', 'projectId')) {
                $table->unsignedBigInteger('projectId')->nullable()->after('designationId')
                    ->comment('ERD: optional project assignment');
            }
            if (! Schema::hasColumn('hrms_employees', 'specialization')) {
                $table->string('specialization', 255)->nullable()->after('status');
            }
            if (! Schema::hasColumn('hrms_employees', 'dateOfRetirement')) {
                $table->date('dateOfRetirement')->nullable()->after('specialization');
            }
            if (! Schema::hasColumn('hrms_employees', 'domicileProvinceId')) {
                $table->integer('domicileProvinceId')->nullable()->after('dateOfRetirement');
            }
            if (! Schema::hasColumn('hrms_employees', 'qualificationId')) {
                $table->integer('qualificationId')->nullable()->after('domicileProvinceId');
            }
        });

        $this->tryAddForeign(function (Blueprint $table) {
            $table->foreign('projectId')
                ->references('id')
                ->on('hrms_projects')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });

        $this->tryAddForeign(function (Blueprint $table) {
            $table->foreign('domicileProvinceId')
                ->references('provinceId')
                ->on('tbl_ref_province')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });

        $this->tryAddForeign(function (Blueprint $table) {
            $table->foreign('qualificationId')
                ->references('id')
                ->on('ams_hr_qualifications')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    private function tryAddForeign(\Closure $blueprintCallback): void
    {
        try {
            Schema::table('hrms_employees', $blueprintCallback);
        } catch (\Throwable) {
            // FK may already exist (e.g. DB imported from navttc_hrms_standalone.sql).
        }
    }

    public function down(): void
    {
        Schema::table('hrms_employees', function (Blueprint $table) {
            foreach (['projectId', 'domicileProvinceId', 'qualificationId'] as $col) {
                try {
                    $table->dropForeign([$col]);
                } catch (\Throwable) {
                }
            }
        });

        Schema::table('hrms_employees', function (Blueprint $table) {
            try {
                $table->dropUnique('hrms_employees_empNumber_unique');
            } catch (\Throwable) {
            }
        });

        $drops = [];
        foreach (['empNumber', 'projectId', 'specialization', 'dateOfRetirement', 'domicileProvinceId', 'qualificationId'] as $col) {
            if (Schema::hasColumn('hrms_employees', $col)) {
                $drops[] = $col;
            }
        }
        if ($drops !== []) {
            Schema::table('hrms_employees', function (Blueprint $table) use ($drops) {
                $table->dropColumn($drops);
            });
        }
    }
};

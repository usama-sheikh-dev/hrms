<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hrms_employees', function (Blueprint $table) {
            if (! Schema::hasColumn('hrms_employees', 'emp_number')) {
                $table->string('emp_number', 50)->nullable()->unique('hrms_employees_emp_number_unique')->after('id')
                    ->comment('Official emp # if different from employee_code');
            }
            if (! Schema::hasColumn('hrms_employees', 'project_id')) {
                $table->unsignedBigInteger('project_id')->nullable()->after('designation_id')
                    ->comment('ERD: optional project assignment');
            }
            if (! Schema::hasColumn('hrms_employees', 'specialization')) {
                $table->string('specialization', 255)->nullable()->after('status');
            }
            if (! Schema::hasColumn('hrms_employees', 'date_of_retirement')) {
                $table->date('date_of_retirement')->nullable()->after('specialization');
            }
            if (! Schema::hasColumn('hrms_employees', 'domicile_province_id')) {
                $table->integer('domicile_province_id')->nullable()->after('date_of_retirement');
            }
            if (! Schema::hasColumn('hrms_employees', 'qualification_id')) {
                $table->integer('qualification_id')->nullable()->after('domicile_province_id');
            }
        });

        $this->tryAddForeign(function (Blueprint $table) {
            $table->foreign('project_id')
                ->references('id')
                ->on('hrms_projects')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });

        $this->tryAddForeign(function (Blueprint $table) {
            $table->foreign('domicile_province_id')
                ->references('provinceId')
                ->on('tbl_ref_province')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });

        $this->tryAddForeign(function (Blueprint $table) {
            $table->foreign('qualification_id')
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
            foreach (['project_id', 'domicile_province_id', 'qualification_id'] as $col) {
                try {
                    $table->dropForeign([$col]);
                } catch (\Throwable) {
                }
            }
        });

        Schema::table('hrms_employees', function (Blueprint $table) {
            try {
                $table->dropUnique('hrms_employees_emp_number_unique');
            } catch (\Throwable) {
            }
        });

        $drops = [];
        foreach (['emp_number', 'project_id', 'specialization', 'date_of_retirement', 'domicile_province_id', 'qualification_id'] as $col) {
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

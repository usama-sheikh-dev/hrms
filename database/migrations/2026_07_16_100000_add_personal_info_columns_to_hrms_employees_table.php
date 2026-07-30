<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hrms_employees', function (Blueprint $table) {
            if (! Schema::hasColumn('hrms_employees', 'fullName')) {
                $table->string('fullName', 200)->nullable()->after('employeeCode');
            }
            if (! Schema::hasColumn('hrms_employees', 'fatherName')) {
                $table->string('fatherName', 150)->nullable()->after('lastName');
            }
            if (! Schema::hasColumn('hrms_employees', 'maritalStatus')) {
                $table->enum('maritalStatus', ['single', 'married'])->nullable()->after('fatherName');
            }
            if (! Schema::hasColumn('hrms_employees', 'spouseName')) {
                $table->string('spouseName', 150)->nullable()->after('maritalStatus');
            }
            if (! Schema::hasColumn('hrms_employees', 'spouseInService')) {
                $table->enum('spouseInService', ['yes', 'no'])->nullable()->after('spouseName');
            }
            if (! Schema::hasColumn('hrms_employees', 'spouseDepartment')) {
                $table->string('spouseDepartment', 150)->nullable()->after('spouseInService');
            }
            if (! Schema::hasColumn('hrms_employees', 'spouseCity')) {
                $table->string('spouseCity', 100)->nullable()->after('spouseDepartment');
            }
            if (! Schema::hasColumn('hrms_employees', 'officePhone')) {
                $table->string('officePhone', 20)->nullable()->after('phone');
            }
            if (! Schema::hasColumn('hrms_employees', 'emergencyContactNumber')) {
                $table->string('emergencyContactNumber', 20)->nullable()->after('officePhone');
            }
            if (! Schema::hasColumn('hrms_employees', 'emergencyContactName')) {
                $table->string('emergencyContactName', 150)->nullable()->after('emergencyContactNumber');
            }
            if (! Schema::hasColumn('hrms_employees', 'emergencyContactRelationship')) {
                $table->string('emergencyContactRelationship', 100)->nullable()->after('emergencyContactName');
            }
            if (! Schema::hasColumn('hrms_employees', 'dualNationality')) {
                $table->enum('dualNationality', ['yes', 'no'])->nullable()->after('emergencyContactRelationship');
            }
            if (! Schema::hasColumn('hrms_employees', 'dualNationalityCountry')) {
                $table->string('dualNationalityCountry', 100)->nullable()->after('dualNationality');
            }
            if (! Schema::hasColumn('hrms_employees', 'passportNo')) {
                $table->string('passportNo', 50)->nullable()->after('cnic');
            }
            if (! Schema::hasColumn('hrms_employees', 'domicileDistrictId')) {
                $table->integer('domicileDistrictId')->nullable()->after('domicileProvinceId');
            }
            if (! Schema::hasColumn('hrms_employees', 'placeOfBirth')) {
                $table->string('placeOfBirth', 150)->nullable()->after('domicileDistrictId');
            }
            if (! Schema::hasColumn('hrms_employees', 'bloodGroup')) {
                $table->string('bloodGroup', 10)->nullable()->after('gender');
            }
            if (! Schema::hasColumn('hrms_employees', 'permanentAddress')) {
                $table->text('permanentAddress')->nullable()->after('address');
            }
            if (! Schema::hasColumn('hrms_employees', 'bankBranchName')) {
                $table->string('bankBranchName', 255)->nullable()->after('permanentAddress');
            }
            if (! Schema::hasColumn('hrms_employees', 'accountTitle')) {
                $table->string('accountTitle', 150)->nullable()->after('bankBranchName');
            }
            if (! Schema::hasColumn('hrms_employees', 'accountNumberIban')) {
                $table->string('accountNumberIban', 50)->nullable()->after('accountTitle');
            }
        });

        if (Schema::hasColumn('hrms_employees', 'fullName')) {
            DB::table('hrms_employees')
                ->whereNull('fullName')
                ->update([
                    'fullName' => DB::raw("TRIM(CONCAT(COALESCE(firstName, ''), ' ', COALESCE(lastName, '')))"),
                ]);
        }

        $this->tryAddForeign(function (Blueprint $table) {
            $table->foreign('domicileDistrictId')
                ->references('districtId')
                ->on('tbl_ref_district')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    private function tryAddForeign(\Closure $blueprintCallback): void
    {
        try {
            Schema::table('hrms_employees', $blueprintCallback);
        } catch (\Throwable) {
            // FK may already exist.
        }
    }

    public function down(): void
    {
        Schema::table('hrms_employees', function (Blueprint $table) {
            try {
                $table->dropForeign(['domicileDistrictId']);
            } catch (\Throwable) {
            }
        });

        $drops = [];
        foreach ([
            'fullName',
            'fatherName',
            'maritalStatus',
            'spouseName',
            'spouseInService',
            'spouseDepartment',
            'spouseCity',
            'officePhone',
            'emergencyContactNumber',
            'emergencyContactName',
            'emergencyContactRelationship',
            'dualNationality',
            'dualNationalityCountry',
            'passportNo',
            'domicileDistrictId',
            'placeOfBirth',
            'bloodGroup',
            'permanentAddress',
            'bankBranchName',
            'accountTitle',
            'accountNumberIban',
        ] as $col) {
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

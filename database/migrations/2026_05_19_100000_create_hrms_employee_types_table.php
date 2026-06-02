<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hrms_employee_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 100);
            $table->unsignedSmallInteger('sortOrder')->default(0);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
        });

        $now = now();
        $types = [
            ['code' => 'full_time', 'name' => 'Full time', 'sortOrder' => 1],
            ['code' => 'part_time', 'name' => 'Part time', 'sortOrder' => 2],
            ['code' => 'contract', 'name' => 'Contract', 'sortOrder' => 3],
            ['code' => 'intern', 'name' => 'Intern', 'sortOrder' => 4],
        ];

        foreach ($types as $type) {
            DB::table('hrms_employee_types')->insert([
                ...$type,
                'status' => 'active',
                'createdAt' => $now,
                'updatedAt' => $now,
            ]);
        }

        if (! Schema::hasColumn('hrms_employees', 'employmentType')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table) {
            $table->foreignId('employeeTypeId')
                ->nullable()
                ->after('managerId')
                ->constrained('hrms_employee_types')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });

        $codeToId = DB::table('hrms_employee_types')->pluck('id', 'code');

        foreach ($codeToId as $code => $id) {
            DB::table('hrms_employees')
                ->where('employmentType', $code)
                ->update(['employeeTypeId' => $id]);
        }

        $defaultId = $codeToId['full_time'] ?? $codeToId->first();

        DB::table('hrms_employees')
            ->whereNull('employeeTypeId')
            ->update(['employeeTypeId' => $defaultId]);

        Schema::table('hrms_employees', function (Blueprint $table) {
            $table->dropColumn('employmentType');
        });

        Schema::table('hrms_employees', function (Blueprint $table) {
            $table->unsignedBigInteger('employeeTypeId')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('hrms_employees', 'employeeTypeId')) {
            Schema::table('hrms_employees', function (Blueprint $table) {
                $table->enum('employmentType', ['full_time', 'part_time', 'contract', 'intern'])
                    ->default('full_time')
                    ->after('managerId');
            });

            $idToCode = DB::table('hrms_employee_types')->pluck('code', 'id');

            foreach ($idToCode as $id => $code) {
                DB::table('hrms_employees')
                    ->where('employeeTypeId', $id)
                    ->update(['employmentType' => $code]);
            }

            Schema::table('hrms_employees', function (Blueprint $table) {
                $table->dropForeign(['employeeTypeId']);
                $table->dropColumn('employeeTypeId');
            });
        }

        Schema::dropIfExists('hrms_employee_types');
    }
};

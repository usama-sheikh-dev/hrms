<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = [
        'hrms_employees',
        'hrms_employee_regular',
        'hrms_employee_contract_spps',
        'hrms_employee_contract_psdp',
        'hrms_employee_short_term',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'payScaleGrade')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropColumn('payScaleGrade');
                });
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'payScaleGrade')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->string('payScaleGrade', 100)->nullable();
                });
            }
        }
    }
};

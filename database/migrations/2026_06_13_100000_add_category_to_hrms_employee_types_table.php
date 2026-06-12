<?php

declare(strict_types=1);

use App\Support\HrmsAppointmentTypeCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_types')) {
            return;
        }

        Schema::table('hrms_employee_types', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_employee_types', 'category')) {
                $table->string('category', 50)->nullable()->after('name');
            }
        });

        if (! Schema::hasColumn('hrms_employee_types', 'category')) {
            return;
        }

        foreach (DB::table('hrms_employee_types')->select(['id', 'code'])->orderBy('id')->get() as $row) {
            DB::table('hrms_employee_types')
                ->where('id', $row->id)
                ->update([
                    'category' => HrmsAppointmentTypeCatalog::categoryForCode((string) $row->code),
                ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_types')) {
            return;
        }

        Schema::table('hrms_employee_types', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_employee_types', 'category')) {
                $table->dropColumn('category');
            }
        });
    }
};

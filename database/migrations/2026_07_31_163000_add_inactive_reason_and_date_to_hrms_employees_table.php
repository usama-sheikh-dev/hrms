<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_employees', 'inactiveReason')) {
                $table->text('inactiveReason')->nullable()->after('status');
            }
            if (! Schema::hasColumn('hrms_employees', 'inactiveDate')) {
                $table->date('inactiveDate')->nullable()->after('inactiveReason');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_employees', 'inactiveDate')) {
                $table->dropColumn('inactiveDate');
            }
            if (Schema::hasColumn('hrms_employees', 'inactiveReason')) {
                $table->dropColumn('inactiveReason');
            }
        });
    }
};

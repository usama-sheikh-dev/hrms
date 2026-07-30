<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_leave_types')) {
            Schema::table('hrms_leave_types', function (Blueprint $table): void {
                if (! Schema::hasColumn('hrms_leave_types', 'code')) {
                    $table->string('code', 50)->nullable()->unique()->after('name');
                }
                if (! Schema::hasColumn('hrms_leave_types', 'sortOrder')) {
                    $table->unsignedSmallInteger('sortOrder')->default(0)->after('code');
                }
            });
        }

        if (Schema::hasTable('hrms_leave_requests')) {
            Schema::table('hrms_leave_requests', function (Blueprint $table): void {
                if (! Schema::hasColumn('hrms_leave_requests', 'lfpSubType')) {
                    $table->string('lfpSubType', 32)->nullable()->after('leaveTypeId');
                }
                if (! Schema::hasColumn('hrms_leave_requests', 'lfpOtherDetail')) {
                    $table->text('lfpOtherDetail')->nullable()->after('lfpSubType');
                }
                if (! Schema::hasColumn('hrms_leave_requests', 'exPakistanPurpose')) {
                    $table->text('exPakistanPurpose')->nullable()->after('lfpOtherDetail');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hrms_leave_requests')) {
            Schema::table('hrms_leave_requests', function (Blueprint $table): void {
                foreach (['exPakistanPurpose', 'lfpOtherDetail', 'lfpSubType'] as $column) {
                    if (Schema::hasColumn('hrms_leave_requests', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('hrms_leave_types')) {
            Schema::table('hrms_leave_types', function (Blueprint $table): void {
                foreach (['sortOrder', 'code'] as $column) {
                    if (Schema::hasColumn('hrms_leave_types', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_leave_requests')) {
            return;
        }

        Schema::table('hrms_leave_requests', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_leave_requests', 'attachmentFileName')) {
                $table->string('attachmentFileName', 255)->nullable()->after('reason');
            }
            if (! Schema::hasColumn('hrms_leave_requests', 'recordedByName')) {
                $table->string('recordedByName', 150)->nullable()->after('attachmentFileName');
            }
            if (! Schema::hasColumn('hrms_leave_requests', 'entrySource')) {
                $table->string('entrySource', 20)->default('request')->after('recordedByName');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_leave_requests')) {
            return;
        }

        Schema::table('hrms_leave_requests', function (Blueprint $table): void {
            foreach (['attachmentFileName', 'recordedByName', 'entrySource'] as $col) {
                if (Schema::hasColumn('hrms_leave_requests', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

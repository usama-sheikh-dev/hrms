<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hrms_leave_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('hrms_leave_requests', 'attachmentFilePath')) {
                $table->string('attachmentFilePath', 500)->nullable()->after('attachmentFileName');
            }
        });
    }

    public function down(): void
    {
        Schema::table('hrms_leave_requests', function (Blueprint $table) {
            if (Schema::hasColumn('hrms_leave_requests', 'attachmentFilePath')) {
                $table->dropColumn('attachmentFilePath');
            }
        });
    }
};

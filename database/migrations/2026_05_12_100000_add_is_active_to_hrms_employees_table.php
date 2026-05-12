<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('hrms_employees', 'is_active')) {
            Schema::table('hrms_employees', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('status');
            });
        }

        if (Schema::hasColumn('hrms_employees', 'is_active')) {
            DB::table('hrms_employees')->update(['is_active' => true]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('hrms_employees', 'is_active')) {
            Schema::table('hrms_employees', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};

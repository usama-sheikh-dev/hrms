<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('hrms_employees', 'isActive')) {
            Schema::table('hrms_employees', function (Blueprint $table) {
                $table->boolean('isActive')->default(true)->after('status');
            });
        }

        if (Schema::hasColumn('hrms_employees', 'isActive')) {
            DB::table('hrms_employees')->update(['isActive' => true]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('hrms_employees', 'isActive')) {
            Schema::table('hrms_employees', function (Blueprint $table) {
                $table->dropColumn('isActive');
            });
        }
    }
};

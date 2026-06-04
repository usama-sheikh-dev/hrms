<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_employees') && ! Schema::hasColumn('hrms_employees', 'duration')) {
            Schema::table('hrms_employees', function (Blueprint $table): void {
                $table->string('duration', 100)->nullable()->after('gender');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hrms_employees') && Schema::hasColumn('hrms_employees', 'duration')) {
            Schema::table('hrms_employees', function (Blueprint $table): void {
                $table->dropColumn('duration');
            });
        }
    }
};

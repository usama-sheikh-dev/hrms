<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hrms_employees', function (Blueprint $table) {
            $table->string('roleLevelCode', 20)
                ->nullable()
                ->after('departmentId')
                ->comment('NAVTTC HQ hierarchy role code, e.g. role-2 for Executive Director');
        });
    }

    public function down(): void
    {
        Schema::table('hrms_employees', function (Blueprint $table) {
            $table->dropColumn('roleLevelCode');
        });
    }
};

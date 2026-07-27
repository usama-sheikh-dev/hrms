<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hrms_employees', function (Blueprint $table) {
            if (! Schema::hasColumn('hrms_employees', 'officialEmail')) {
                $table->string('officialEmail', 150)->nullable()->after('email');
            }
        });
    }

    public function down(): void
    {
        Schema::table('hrms_employees', function (Blueprint $table) {
            if (Schema::hasColumn('hrms_employees', 'officialEmail')) {
                $table->dropColumn('officialEmail');
            }
        });
    }
};

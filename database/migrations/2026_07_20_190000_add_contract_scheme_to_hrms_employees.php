<?php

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

        Schema::table('hrms_employees', function (Blueprint $table) {
            if (! Schema::hasColumn('hrms_employees', 'contractScheme')) {
                $table->string('contractScheme', 20)->nullable()->after('positionProjectId');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table) {
            if (Schema::hasColumn('hrms_employees', 'contractScheme')) {
                $table->dropColumn('contractScheme');
            }
        });
    }
};

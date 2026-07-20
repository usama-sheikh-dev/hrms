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
            if (! Schema::hasColumn('hrms_employees', 'resourcePersonTermDays')) {
                $table->unsignedSmallInteger('resourcePersonTermDays')->nullable()->after('contractExpiryDate');
            }
            if (! Schema::hasColumn('hrms_employees', 'resourcePersonExpiryDate')) {
                $table->date('resourcePersonExpiryDate')->nullable()->after('resourcePersonTermDays');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table) {
            $drop = array_values(array_filter([
                Schema::hasColumn('hrms_employees', 'resourcePersonTermDays') ? 'resourcePersonTermDays' : null,
                Schema::hasColumn('hrms_employees', 'resourcePersonExpiryDate') ? 'resourcePersonExpiryDate' : null,
            ]));
            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};

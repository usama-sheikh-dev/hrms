<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employees') || ! Schema::hasColumn('hrms_employees', 'gender')) {
            return;
        }

        // Allow values from tbl_ref_gender (e.g. transgender) beyond the old enum.
        Schema::table('hrms_employees', function (Blueprint $table) {
            $table->string('gender', 50)->nullable()->change();
        });

        DB::table('hrms_employees')
            ->whereRaw('LOWER(TRIM(COALESCE(gender, ""))) = ?', ['other'])
            ->update(['gender' => 'transgender']);
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employees') || ! Schema::hasColumn('hrms_employees', 'gender')) {
            return;
        }

        DB::table('hrms_employees')
            ->whereRaw('LOWER(TRIM(COALESCE(gender, ""))) = ?', ['transgender'])
            ->update(['gender' => 'other']);

        Schema::table('hrms_employees', function (Blueprint $table) {
            $table->enum('gender', ['male', 'female', 'other'])->nullable()->change();
        });
    }
};

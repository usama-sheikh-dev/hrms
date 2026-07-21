<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('hrms_employees', 'maritalStatus')) {
            return;
        }

        DB::table('hrms_employees')
            ->where('maritalStatus', 'yes')
            ->update(['maritalStatus' => 'married']);

        DB::table('hrms_employees')
            ->where('maritalStatus', 'no')
            ->update(['maritalStatus' => 'single']);

        DB::statement("ALTER TABLE hrms_employees MODIFY maritalStatus ENUM('single', 'married') NULL");
    }

    public function down(): void
    {
        if (! Schema::hasColumn('hrms_employees', 'maritalStatus')) {
            return;
        }

        DB::table('hrms_employees')
            ->where('maritalStatus', 'married')
            ->update(['maritalStatus' => 'yes']);

        DB::table('hrms_employees')
            ->where('maritalStatus', 'single')
            ->update(['maritalStatus' => 'no']);

        DB::statement("ALTER TABLE hrms_employees MODIFY maritalStatus ENUM('yes', 'no') NULL");
    }
};

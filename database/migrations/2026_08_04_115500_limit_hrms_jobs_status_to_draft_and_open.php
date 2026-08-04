<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Job postings use only draft | open (Published). Remove closed / on_hold.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_jobs')) {
            return;
        }

        DB::table('hrms_jobs')
            ->whereIn('status', ['on_hold', 'closed'])
            ->update(['status' => 'draft']);

        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE hrms_jobs MODIFY COLUMN status ENUM('draft', 'open') NOT NULL DEFAULT 'draft'");
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_jobs')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE hrms_jobs MODIFY COLUMN status ENUM('draft', 'open', 'closed', 'on_hold') NOT NULL DEFAULT 'draft'");
        }
    }
};

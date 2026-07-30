<?php

declare(strict_types=1);

use Database\Seeders\HrmsLeaveTypesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_leave_types')) {
            return;
        }

        (new HrmsLeaveTypesSeeder)->run();
    }

    public function down(): void
    {
        // Data migration is not reversed; legacy types remain inactive.
    }
};

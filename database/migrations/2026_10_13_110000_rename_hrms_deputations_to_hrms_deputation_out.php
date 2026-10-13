<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            Schema::hasTable('hrms_deputations')
            && ! Schema::hasTable('hrms_deputation_out')
        ) {
            Schema::rename('hrms_deputations', 'hrms_deputation_out');
        }
    }

    public function down(): void
    {
        if (
            Schema::hasTable('hrms_deputation_out')
            && ! Schema::hasTable('hrms_deputations')
        ) {
            Schema::rename('hrms_deputation_out', 'hrms_deputations');
        }
    }
};

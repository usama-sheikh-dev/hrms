<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_offices')) {
            return;
        }

        Schema::disableForeignKeyConstraints();

        foreach (['hrms_posts', 'hrms_employee_postings'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'centreId')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint): void {
                try {
                    $blueprint->dropForeign(['centreId']);
                } catch (\Throwable) {
                    //
                }
            });
        }

        if (Schema::hasTable('hrms_centres')) {
            Schema::rename('hrms_centres', 'hrms_offices');
        } elseif (Schema::hasTable('hrms_centers')) {
            Schema::rename('hrms_centers', 'hrms_offices');
        }

        foreach (['hrms_posts', 'hrms_employee_postings'] as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'centreId')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->foreign('centreId')
                    ->references('id')
                    ->on('hrms_offices')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        //
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Office type catalog does not need province; drop leftover provinceId FK/column.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_offices') || ! Schema::hasColumn('hrms_offices', 'provinceId')) {
            return;
        }

        Schema::table('hrms_offices', function (Blueprint $table): void {
            $table->dropForeign(['provinceId']);
        });

        Schema::table('hrms_offices', function (Blueprint $table): void {
            $table->dropColumn('provinceId');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_offices') || Schema::hasColumn('hrms_offices', 'provinceId')) {
            return;
        }

        Schema::table('hrms_offices', function (Blueprint $table): void {
            $table->integer('provinceId')->nullable()->after('type');
            $table->foreign('provinceId')
                ->references('provinceId')
                ->on('tbl_ref_province');
        });
    }
};

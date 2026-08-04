<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_inactive_reasons')) {
            return;
        }

        if (Schema::hasColumn('hrms_inactive_reasons', 'code')) {
            Schema::table('hrms_inactive_reasons', function (Blueprint $table): void {
                $table->dropColumn('code');
            });
        }

        $indexes = collect(DB::select('SHOW INDEX FROM hrms_inactive_reasons'))
            ->pluck('Key_name')
            ->unique()
            ->all();

        if (! in_array('hrms_inactive_reasons_name_unique', $indexes, true)) {
            Schema::table('hrms_inactive_reasons', function (Blueprint $table): void {
                $table->unique('name');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_inactive_reasons')) {
            return;
        }

        if (! Schema::hasColumn('hrms_inactive_reasons', 'code')) {
            Schema::table('hrms_inactive_reasons', function (Blueprint $table): void {
                $table->string('code', 50)->nullable()->after('id');
            });
        }
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Parent sync history tracks Laravel batch id + chunk progress for UI.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_access_sync_histories')) {
            return;
        }

        Schema::table('hrms_access_sync_histories', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_access_sync_histories', 'batchId')) {
                $table->string('batchId', 64)->nullable()->after('triggeredBy');
            }
            if (! Schema::hasColumn('hrms_access_sync_histories', 'chunkTotal')) {
                $table->unsignedInteger('chunkTotal')->default(0)->after('batchId');
            }
            if (! Schema::hasColumn('hrms_access_sync_histories', 'chunkCompleted')) {
                $table->unsignedInteger('chunkCompleted')->default(0)->after('chunkTotal');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_access_sync_histories')) {
            return;
        }

        Schema::table('hrms_access_sync_histories', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_access_sync_histories', 'chunkCompleted')) {
                $table->dropColumn('chunkCompleted');
            }
            if (Schema::hasColumn('hrms_access_sync_histories', 'chunkTotal')) {
                $table->dropColumn('chunkTotal');
            }
            if (Schema::hasColumn('hrms_access_sync_histories', 'batchId')) {
                $table->dropColumn('batchId');
            }
        });
    }
};

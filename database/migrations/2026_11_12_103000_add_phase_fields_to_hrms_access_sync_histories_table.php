<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Two-phase sync: fetching (Access→JSON) then seeding (JSON→MySQL).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_access_sync_histories')) {
            return;
        }

        Schema::table('hrms_access_sync_histories', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_access_sync_histories', 'phase')) {
                $table->string('phase', 20)->default('fetching')->after('status');
            }
            if (! Schema::hasColumn('hrms_access_sync_histories', 'fetchChunkTotal')) {
                $table->unsignedInteger('fetchChunkTotal')->default(0)->after('chunkCompleted');
            }
            if (! Schema::hasColumn('hrms_access_sync_histories', 'fetchChunkCompleted')) {
                $table->unsignedInteger('fetchChunkCompleted')->default(0)->after('fetchChunkTotal');
            }
            if (! Schema::hasColumn('hrms_access_sync_histories', 'seedChunkTotal')) {
                $table->unsignedInteger('seedChunkTotal')->default(0)->after('fetchChunkCompleted');
            }
            if (! Schema::hasColumn('hrms_access_sync_histories', 'seedChunkCompleted')) {
                $table->unsignedInteger('seedChunkCompleted')->default(0)->after('seedChunkTotal');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_access_sync_histories')) {
            return;
        }

        Schema::table('hrms_access_sync_histories', function (Blueprint $table): void {
            foreach (['seedChunkCompleted', 'seedChunkTotal', 'fetchChunkCompleted', 'fetchChunkTotal', 'phase'] as $column) {
                if (Schema::hasColumn('hrms_access_sync_histories', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

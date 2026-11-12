<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only audit of Access → MySQL biometric sync runs (JSON payload + counts).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_access_sync_histories')) {
            return;
        }

        Schema::create('hrms_access_sync_histories', function (Blueprint $table): void {
            $table->id();
            $table->timestamp('syncedAt')->nullable();
            $table->string('syncType', 32)->default('incremental');
            $table->unsignedInteger('badgeFilterCount')->default(0);
            $table->unsignedInteger('employeeCount')->default(0);
            $table->unsignedInteger('insertedCount')->default(0);
            $table->unsignedInteger('updatedCount')->default(0);
            $table->unsignedInteger('skippedCount')->default(0);
            $table->string('status', 20)->default('running');
            $table->text('errorMessage')->nullable();
            $table->longText('payloadJson')->nullable();
            $table->unsignedInteger('triggeredBy')->nullable()->comment('login.loginId');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->index(['status', 'id'], 'hrms_access_sync_histories_status_id_idx');
            $table->index(['syncedAt'], 'hrms_access_sync_histories_synced_at_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_access_sync_histories');
    }
};

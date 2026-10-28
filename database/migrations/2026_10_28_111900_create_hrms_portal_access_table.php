<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * OPS portal allowlist (Option A): role alone does not open Admin/Director/AD shells.
 * Only logins with an active row here may use the operations portal for that role.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_portal_access')) {
            return;
        }

        Schema::create('hrms_portal_access', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('loginId');
            // sys_roles.roleId (same pattern as sys_user_roles) — not roleCode.
            $table->unsignedBigInteger('roleId');
            $table->unsignedTinyInteger('isActive')->default(1);
            $table->unsignedBigInteger('grantedBy')->nullable();
            $table->timestamp('grantedAt')->nullable();
            $table->unsignedBigInteger('revokedBy')->nullable();
            $table->timestamp('revokedAt')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['loginId', 'roleId'], 'hrms_portal_access_login_role_uq');
            $table->index(['loginId', 'isActive'], 'hrms_portal_access_login_active_idx');
            $table->index(['roleId', 'isActive'], 'hrms_portal_access_role_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_portal_access');
    }
};

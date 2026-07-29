<?php

declare(strict_types=1);

/**
 * Rename hrms_employees.userId → uid (FK to login.loginId).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        if (! Schema::hasColumn('hrms_employees', 'userId') || Schema::hasColumn('hrms_employees', 'uid')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table): void {
            try {
                $table->dropForeign(['userId']);
            } catch (\Throwable) {
                // FK name may differ across environments.
            }
        });

        Schema::table('hrms_employees', function (Blueprint $table): void {
            $table->renameColumn('userId', 'uid');
        });

        Schema::table('hrms_employees', function (Blueprint $table): void {
            $table->foreign('uid')
                ->references('loginId')
                ->on('login')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        if (! Schema::hasColumn('hrms_employees', 'uid') || Schema::hasColumn('hrms_employees', 'userId')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table): void {
            try {
                $table->dropForeign(['uid']);
            } catch (\Throwable) {
                // Ignore.
            }
        });

        Schema::table('hrms_employees', function (Blueprint $table): void {
            $table->renameColumn('uid', 'userId');
        });

        Schema::table('hrms_employees', function (Blueprint $table): void {
            $table->foreign('userId')
                ->references('loginId')
                ->on('login')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }
};

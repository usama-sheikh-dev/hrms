<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * hrms_offices is an id/type catalog; centreId FKs already use id.
 * Drop legacy code / externalId alternate keys.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_offices')) {
            return;
        }

        Schema::table('hrms_offices', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_offices', 'code')) {
                $table->dropColumn('code');
            }
            if (Schema::hasColumn('hrms_offices', 'externalId')) {
                $table->dropColumn('externalId');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_offices')) {
            return;
        }

        Schema::table('hrms_offices', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_offices', 'code')) {
                $table->string('code', 30)->nullable()->after('id');
            }
            if (! Schema::hasColumn('hrms_offices', 'externalId')) {
                $table->string('externalId', 64)->nullable()->after('code');
            }
        });
    }
};

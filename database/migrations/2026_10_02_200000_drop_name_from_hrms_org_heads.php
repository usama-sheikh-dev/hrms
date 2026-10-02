<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Head display name comes from departmentId → hrms_org_departements.name.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_org_heads') || ! Schema::hasColumn('hrms_org_heads', 'name')) {
            return;
        }

        Schema::table('hrms_org_heads', function (Blueprint $table): void {
            $table->dropColumn('name');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_org_heads') || Schema::hasColumn('hrms_org_heads', 'name')) {
            return;
        }

        Schema::table('hrms_org_heads', function (Blueprint $table): void {
            $table->string('name', 150)->nullable()->after('id');
        });
    }
};

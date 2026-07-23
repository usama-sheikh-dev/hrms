<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_position_projects')) {
            return;
        }

        if (! Schema::hasColumn('hrms_position_projects', 'category')) {
            Schema::table('hrms_position_projects', function (Blueprint $table): void {
                $table->string('category', 30)->default('psdp')->after('name');
                $table->index('category');
            });
        }

        // Existing PSDP sheet projects: SDP → Contract PSDP, PMYSDP → Short Term.
        DB::table('hrms_position_projects')
            ->where('code', 'SDP')
            ->update(['category' => 'psdp']);

        DB::table('hrms_position_projects')
            ->where('code', 'PMYSDP')
            ->update(['category' => 'short_term']);

        DB::table('hrms_position_projects')
            ->whereNull('category')
            ->orWhere('category', '')
            ->update(['category' => 'psdp']);
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_position_projects')) {
            return;
        }

        if (Schema::hasColumn('hrms_position_projects', 'category')) {
            Schema::table('hrms_position_projects', function (Blueprint $table): void {
                $table->dropIndex(['category']);
                $table->dropColumn('category');
            });
        }
    }
};

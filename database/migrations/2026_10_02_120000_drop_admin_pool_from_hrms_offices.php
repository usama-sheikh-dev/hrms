<?php

declare(strict_types=1);

use App\Support\HrmsOfficeScope;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Remove Admin Pool from the hrms_offices catalog (Head / Regional / Sub only).
 * Remaps any FK references to Head Office before deleting the row.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_offices')) {
            return;
        }

        $adminIds = DB::table('hrms_offices')
            ->where(function ($q): void {
                $q->where('type', HrmsOfficeScope::ADMIN_POOL)
                    ->orWhere('name', 'Admin Pool');
            })
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($adminIds === []) {
            return;
        }

        $headId = DB::table('hrms_offices')
            ->where('type', HrmsOfficeScope::HEAD_OFFICE)
            ->value('id');
        $headId = $headId !== null ? (int) $headId : null;

        if ($headId !== null) {
            if (Schema::hasTable('hrms_posts') && Schema::hasColumn('hrms_posts', 'centreId')) {
                DB::table('hrms_posts')
                    ->whereIn('centreId', $adminIds)
                    ->update(['centreId' => $headId]);
            }

            if (Schema::hasTable('hrms_employee_postings') && Schema::hasColumn('hrms_employee_postings', 'centreId')) {
                DB::table('hrms_employee_postings')
                    ->whereIn('centreId', $adminIds)
                    ->update(['centreId' => $headId]);
            }

            if (Schema::hasTable('hrms_sanctioned_strength_office_quotas')
                && Schema::hasColumn('hrms_sanctioned_strength_office_quotas', 'centreId')
            ) {
                DB::table('hrms_sanctioned_strength_office_quotas')
                    ->whereIn('centreId', $adminIds)
                    ->update(['centreId' => $headId]);
            }

            foreach ([
                'hrms_org_units',
                'hrms_org_wings',
                'hrms_org_directors',
                'hrms_org_deputy_directors',
                'hrms_org_assistant_directors',
            ] as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'officeId')) {
                    DB::table($table)
                        ->whereIn('officeId', $adminIds)
                        ->update(['officeId' => $headId]);
                }
            }
        }

        if (Schema::hasColumn('hrms_offices', 'parentId')) {
            DB::table('hrms_offices')
                ->whereIn('parentId', $adminIds)
                ->update(['parentId' => null]);
        }

        DB::table('hrms_offices')->whereIn('id', $adminIds)->delete();
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_offices')) {
            return;
        }

        $exists = DB::table('hrms_offices')
            ->where('type', HrmsOfficeScope::ADMIN_POOL)
            ->exists();

        if ($exists) {
            return;
        }

        DB::table('hrms_offices')->insert([
            'name' => 'Admin Pool',
            'type' => HrmsOfficeScope::ADMIN_POOL,
            'sortOrder' => 4,
            'isActive' => 1,
            'status' => 'active',
            'isFixed' => 1,
            'createdAt' => now(),
            'updatedAt' => now(),
        ]);
    }
};

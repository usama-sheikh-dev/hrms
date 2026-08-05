<?php

declare(strict_types=1);

use App\Support\HrmsOfficeScope;
use Database\Seeders\HrmsOfficesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ensure Sub Office + Admin Pool exist in hrms_offices (alongside Head / Regional).
 * Older migrations collapsed the catalog to three types and dropped Admin Pool.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_offices')) {
            return;
        }

        $now = now();

        foreach (HrmsOfficesSeeder::TYPES as $type) {
            $existing = DB::table('hrms_offices')->where('code', $type['code'])->first();

            $payload = [
                'name' => $type['name'],
                'type' => $type['type'],
                'updatedAt' => $now,
            ];

            if (Schema::hasColumn('hrms_offices', 'sortOrder')) {
                $payload['sortOrder'] = $type['sortOrder'];
            }
            if (Schema::hasColumn('hrms_offices', 'isActive')) {
                $payload['isActive'] = 1;
            }
            if (Schema::hasColumn('hrms_offices', 'status')) {
                $payload['status'] = 'active';
            }
            if (Schema::hasColumn('hrms_offices', 'isFixed')) {
                $payload['isFixed'] = 1;
            }

            if ($existing) {
                DB::table('hrms_offices')->where('code', $type['code'])->update($payload);

                continue;
            }

            $insert = array_merge($payload, [
                'code' => $type['code'],
                'createdAt' => $now,
            ]);

            DB::table('hrms_offices')->insert($insert);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_offices')) {
            return;
        }

        // Keep Sub Office (part of the original three-type catalog); only soft-disable Admin Pool.
        $query = DB::table('hrms_offices')->where(function ($q): void {
            $q->where('code', 'ADMIN_POOL')
                ->orWhere('type', HrmsOfficeScope::ADMIN_POOL);
        });

        if (Schema::hasColumn('hrms_offices', 'status')) {
            $query->update(['status' => 'inactive', 'updatedAt' => now()]);
        } elseif (Schema::hasColumn('hrms_offices', 'isActive')) {
            $query->update(['isActive' => 0, 'updatedAt' => now()]);
        }
    }
};

<?php

declare(strict_types=1);

/**
 * Drop legacy hrms_employees.firstName / lastName — app uses fullName only.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        $hasFirst = Schema::hasColumn('hrms_employees', 'firstName');
        $hasLast = Schema::hasColumn('hrms_employees', 'lastName');

        if (! $hasFirst && ! $hasLast) {
            return;
        }

        if (Schema::hasColumn('hrms_employees', 'fullName') && ($hasFirst || $hasLast)) {
            DB::table('hrms_employees')
                ->where(function ($query): void {
                    $query->whereNull('fullName')->orWhere('fullName', '');
                })
                ->update([
                    'fullName' => DB::raw(
                        "TRIM(CONCAT(COALESCE(firstName, ''), ' ', COALESCE(lastName, '')))"
                    ),
                ]);
        }

        Schema::table('hrms_employees', function (Blueprint $table) use ($hasFirst, $hasLast): void {
            $drop = array_values(array_filter([
                $hasFirst ? 'firstName' : null,
                $hasLast ? 'lastName' : null,
            ]));

            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_employees', 'firstName')) {
                $table->string('firstName', 100)->nullable()->after('fullName');
            }
            if (! Schema::hasColumn('hrms_employees', 'lastName')) {
                $after = Schema::hasColumn('hrms_employees', 'firstName') ? 'firstName' : 'fullName';
                $table->string('lastName', 100)->nullable()->after($after);
            }
        });
    }
};

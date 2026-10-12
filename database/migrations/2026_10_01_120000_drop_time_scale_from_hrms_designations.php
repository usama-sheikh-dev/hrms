<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Time scale is no longer configured on designations (employee posting retains its own fields).
 */
return new class extends Migration
{
    /** @var list<string> */
    private const DROP_COLUMNS = [
        'timeScaleDate',
        'timeScaleBps',
        'allowsTimeScale',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('hrms_designations')) {
            return;
        }

        $existing = array_values(array_filter(
            self::DROP_COLUMNS,
            static fn (string $col): bool => Schema::hasColumn('hrms_designations', $col),
        ));

        if ($existing === []) {
            return;
        }

        Schema::table('hrms_designations', function (Blueprint $table) use ($existing): void {
            $table->dropColumn($existing);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_designations')) {
            return;
        }

        Schema::table('hrms_designations', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_designations', 'allowsTimeScale')) {
                $table->boolean('allowsTimeScale')->default(false)->after('payScaleGrade');
            }
            if (! Schema::hasColumn('hrms_designations', 'timeScaleBps')) {
                $table->unsignedSmallInteger('timeScaleBps')->nullable()->after('allowsTimeScale');
            }
            if (! Schema::hasColumn('hrms_designations', 'timeScaleDate')) {
                $table->date('timeScaleDate')->nullable()->after('timeScaleBps');
            }
        });
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Legacy string codes → display names used for backfill.
     *
     * @var array<string, string>
     */
    private const LEGACY_CODE_TO_NAME = [
        'natural' => 'Natural',
        'accidental' => 'Accidental',
        'illness' => 'Illness',
        'in_service' => 'In service / Martyrdom',
        'other' => 'Other',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('hrms_death_cause')) {
            Schema::create('hrms_death_cause', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 150);
                $table->unsignedInteger('sortOrder')->default(0);
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamp('createdAt')->useCurrent();
                $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();
            });
        }

        $this->seedCatalog();

        if (! Schema::hasTable('hrms_employee_death_cases')) {
            return;
        }

        if (! Schema::hasColumn('hrms_employee_death_cases', 'deathCauseId')) {
            Schema::table('hrms_employee_death_cases', function (Blueprint $table): void {
                $table->unsignedBigInteger('deathCauseId')->nullable()->after('placeOfDeath');
            });
        }

        $this->backfillDeathCauseIds();

        if (Schema::hasColumn('hrms_employee_death_cases', 'causeOfDeath')) {
            Schema::table('hrms_employee_death_cases', function (Blueprint $table): void {
                $table->dropColumn('causeOfDeath');
            });
        }

        // Ensure FK after backfill (nullable remains for safety on orphan legacy rows).
        $this->addForeignKeyIfMissing();
    }

    public function down(): void
    {
        if (Schema::hasTable('hrms_employee_death_cases')) {
            if (Schema::hasColumn('hrms_employee_death_cases', 'deathCauseId')) {
                Schema::table('hrms_employee_death_cases', function (Blueprint $table): void {
                    try {
                        $table->dropForeign(['deathCauseId']);
                    } catch (\Throwable) {
                        // Index/FK name may differ across environments.
                    }
                });
            }

            if (! Schema::hasColumn('hrms_employee_death_cases', 'causeOfDeath')) {
                Schema::table('hrms_employee_death_cases', function (Blueprint $table): void {
                    $table->string('causeOfDeath', 50)->nullable()->after('placeOfDeath');
                });
            }

            if (Schema::hasColumn('hrms_employee_death_cases', 'deathCauseId')
                && Schema::hasColumn('hrms_employee_death_cases', 'causeOfDeath')
            ) {
                $idToCode = array_flip(self::LEGACY_CODE_TO_NAME);
                $rows = DB::table('hrms_death_cause')->get(['id', 'name']);
                foreach ($rows as $row) {
                    $code = $idToCode[$row->name] ?? null;
                    if ($code === null) {
                        continue;
                    }
                    DB::table('hrms_employee_death_cases')
                        ->where('deathCauseId', $row->id)
                        ->update(['causeOfDeath' => $code]);
                }

                Schema::table('hrms_employee_death_cases', function (Blueprint $table): void {
                    $table->dropColumn('deathCauseId');
                });
            }
        }

        Schema::dropIfExists('hrms_death_cause');
    }

    private function seedCatalog(): void
    {
        if (! Schema::hasTable('hrms_death_cause')) {
            return;
        }

        $now = now();
        $catalog = [
            ['name' => 'Natural', 'sortOrder' => 1],
            ['name' => 'Accidental', 'sortOrder' => 2],
            ['name' => 'Illness', 'sortOrder' => 3],
            ['name' => 'In service / Martyrdom', 'sortOrder' => 4],
            ['name' => 'Other', 'sortOrder' => 5],
        ];

        foreach ($catalog as $row) {
            $exists = DB::table('hrms_death_cause')->where('name', $row['name'])->exists();
            if ($exists) {
                DB::table('hrms_death_cause')
                    ->where('name', $row['name'])
                    ->update([
                        'sortOrder' => $row['sortOrder'],
                        'status' => 'active',
                        'updatedAt' => $now,
                    ]);
            } else {
                DB::table('hrms_death_cause')->insert([
                    'name' => $row['name'],
                    'sortOrder' => $row['sortOrder'],
                    'status' => 'active',
                    'createdAt' => $now,
                    'updatedAt' => $now,
                ]);
            }
        }
    }

    private function backfillDeathCauseIds(): void
    {
        if (! Schema::hasColumn('hrms_employee_death_cases', 'causeOfDeath')
            || ! Schema::hasColumn('hrms_employee_death_cases', 'deathCauseId')
        ) {
            return;
        }

        $nameToId = DB::table('hrms_death_cause')
            ->pluck('id', 'name')
            ->all();

        foreach (self::LEGACY_CODE_TO_NAME as $code => $name) {
            $id = $nameToId[$name] ?? null;
            if ($id === null) {
                continue;
            }
            DB::table('hrms_employee_death_cases')
                ->where('causeOfDeath', $code)
                ->update(['deathCauseId' => $id]);
        }

        // Also map rows that already stored the display name.
        foreach ($nameToId as $name => $id) {
            DB::table('hrms_employee_death_cases')
                ->whereNull('deathCauseId')
                ->where('causeOfDeath', $name)
                ->update(['deathCauseId' => $id]);
        }
    }

    private function addForeignKeyIfMissing(): void
    {
        if (! Schema::hasColumn('hrms_employee_death_cases', 'deathCauseId')) {
            return;
        }

        try {
            Schema::table('hrms_employee_death_cases', function (Blueprint $table): void {
                $table->foreign('deathCauseId')
                    ->references('id')
                    ->on('hrms_death_cause')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
            });
        } catch (\Throwable) {
            // FK may already exist.
        }
    }
};

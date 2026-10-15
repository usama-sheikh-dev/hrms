<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employee_disciplinary_actions')
            || ! Schema::hasTable('hrms_penalty_types')
            || ! Schema::hasTable('hrms_penalties')
        ) {
            return;
        }

        Schema::table('hrms_employee_disciplinary_actions', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_employee_disciplinary_actions', 'penaltyTypeId')) {
                $table->unsignedBigInteger('penaltyTypeId')->nullable()->after('employeeId');
            }
            if (! Schema::hasColumn('hrms_employee_disciplinary_actions', 'penaltyId')) {
                $table->unsignedBigInteger('penaltyId')->nullable()->after('penaltyTypeId');
            }
        });

        if (! $this->hasForeignKey('hrms_employee_disciplinary_actions', 'hrms_employee_disciplinary_actions_penaltytypeid_foreign')) {
            Schema::table('hrms_employee_disciplinary_actions', function (Blueprint $table): void {
                $table->foreign('penaltyTypeId')
                    ->references('id')
                    ->on('hrms_penalty_types')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }

        if (! $this->hasForeignKey('hrms_employee_disciplinary_actions', 'hrms_employee_disciplinary_actions_penaltyid_foreign')) {
            Schema::table('hrms_employee_disciplinary_actions', function (Blueprint $table): void {
                $table->foreign('penaltyId')
                    ->references('id')
                    ->on('hrms_penalties')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }

        $this->backfillPenaltyIds();
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_disciplinary_actions')) {
            return;
        }

        Schema::table('hrms_employee_disciplinary_actions', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_employee_disciplinary_actions', 'penaltyId')) {
                try {
                    $table->dropForeign(['penaltyId']);
                } catch (\Throwable) {
                    //
                }
            }
            if (Schema::hasColumn('hrms_employee_disciplinary_actions', 'penaltyTypeId')) {
                try {
                    $table->dropForeign(['penaltyTypeId']);
                } catch (\Throwable) {
                    //
                }
            }
        });

        Schema::table('hrms_employee_disciplinary_actions', function (Blueprint $table): void {
            $drops = [];
            if (Schema::hasColumn('hrms_employee_disciplinary_actions', 'penaltyId')) {
                $drops[] = 'penaltyId';
            }
            if (Schema::hasColumn('hrms_employee_disciplinary_actions', 'penaltyTypeId')) {
                $drops[] = 'penaltyTypeId';
            }
            if ($drops !== []) {
                $table->dropColumn($drops);
            }
        });
    }

    private function backfillPenaltyIds(): void
    {
        $typeIdByKey = [];
        foreach (DB::table('hrms_penalty_types')->get(['id', 'name']) as $row) {
            $id = (int) $row->id;
            $name = strtolower(trim((string) $row->name));
            if ($id > 0 && $name !== '') {
                $typeIdByKey[$name] = $id;
            }
        }

        // Legacy severity slugs → lookup names
        if (isset($typeIdByKey['major'])) {
            $typeIdByKey['major'] = $typeIdByKey['major'];
        }
        if (isset($typeIdByKey['minor'])) {
            $typeIdByKey['minor'] = $typeIdByKey['minor'];
        }

        $penaltyIdByTypeAndKey = [];
        foreach (DB::table('hrms_penalties')->get(['id', 'penaltyTypeId', 'name']) as $row) {
            $id = (int) $row->id;
            $typeId = (int) $row->penaltyTypeId;
            $key = $this->normalizePenaltyKey((string) $row->name);
            if ($id > 0 && $typeId > 0 && $key !== '') {
                $penaltyIdByTypeAndKey[$typeId][$key] = $id;
                $penaltyIdByTypeAndKey[0][$key] = $id;
            }
        }

        // Legacy actionType slugs → new names
        $legacyPenaltyMap = [
            'reduction_lower_post' => 'reduction to a lower post',
            'compulsory_retirement' => 'compulsory retirement',
            'removal_from_service' => 'removal from service',
            'dismissal_from_service' => 'dismissal from service',
            'censure' => 'censure',
            'withholding_promotion' => 'withholding of promotion',
            'withholding_increment' => 'withholding of increment',
            'recovery_from_pay' => 'recovery from pay',
            // Removed from catalog; map closest remaining name if present
            'reduction_lower_stage' => 'reduction to a lower post',
        ];

        $rows = DB::table('hrms_employee_disciplinary_actions')
            ->select(['id', 'severity', 'actionType', 'penaltyTypeId', 'penaltyId'])
            ->get();

        foreach ($rows as $row) {
            $typeId = filled($row->penaltyTypeId) ? (int) $row->penaltyTypeId : null;
            $penaltyId = filled($row->penaltyId) ? (int) $row->penaltyId : null;

            if ($typeId === null || $typeId <= 0) {
                $severityKey = strtolower(trim((string) ($row->severity ?? '')));
                $typeId = $typeIdByKey[$severityKey] ?? null;
            }

            if (($penaltyId === null || $penaltyId <= 0) && filled($row->actionType)) {
                $raw = strtolower(trim((string) $row->actionType));
                $key = $legacyPenaltyMap[$raw] ?? $this->normalizePenaltyKey((string) $row->actionType);
                $bucket = $typeId ? ($penaltyIdByTypeAndKey[$typeId] ?? []) : ($penaltyIdByTypeAndKey[0] ?? []);
                $penaltyId = $bucket[$key] ?? ($penaltyIdByTypeAndKey[0][$key] ?? null);

                if ($penaltyId && ($typeId === null || $typeId <= 0)) {
                    $typeId = (int) DB::table('hrms_penalties')->where('id', $penaltyId)->value('penaltyTypeId');
                }
            }

            if ($typeId === null && $penaltyId === null) {
                continue;
            }

            $update = [];
            if ($typeId !== null && $typeId > 0) {
                $update['penaltyTypeId'] = $typeId;
                $typeName = DB::table('hrms_penalty_types')->where('id', $typeId)->value('name');
                if (filled($typeName)) {
                    $update['severity'] = (string) $typeName;
                }
            }
            if ($penaltyId !== null && $penaltyId > 0) {
                $update['penaltyId'] = $penaltyId;
                $penaltyName = DB::table('hrms_penalties')->where('id', $penaltyId)->value('name');
                if (filled($penaltyName)) {
                    $update['actionType'] = (string) $penaltyName;
                }
            }

            if ($update !== []) {
                DB::table('hrms_employee_disciplinary_actions')
                    ->where('id', $row->id)
                    ->update($update);
            }
        }
    }

    private function normalizePenaltyKey(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/\s*\/\s*.*$/', '', $value) ?? $value;
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;

        return $value;
    }

    private function hasForeignKey(string $table, string $name): bool
    {
        try {
            $database = Schema::getConnection()->getDatabaseName();
            $count = DB::table('information_schema.TABLE_CONSTRAINTS')
                ->where('CONSTRAINT_SCHEMA', $database)
                ->where('TABLE_NAME', $table)
                ->where('CONSTRAINT_NAME', $name)
                ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
                ->count();

            return $count > 0;
        } catch (\Throwable) {
            return false;
        }
    }
};

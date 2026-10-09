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
        if (! Schema::hasTable('hrms_employee_family_members')
            || ! Schema::hasColumn('hrms_employee_family_members', 'relationship')
            || ! Schema::hasTable('hrms_relationship')
        ) {
            return;
        }

        $idByKey = $this->relationshipIdByKey();
        if ($idByKey === []) {
            return;
        }

        $knownIds = array_values($idByKey);
        $rows = DB::table('hrms_employee_family_members')->select('id', 'relationship')->get();

        foreach ($rows as $row) {
            $raw = $row->relationship;
            if ($raw === null || $raw === '') {
                continue;
            }

            $newId = null;
            if (is_numeric($raw) && in_array((int) $raw, $knownIds, true)) {
                $newId = (int) $raw;
            } else {
                $key = strtolower(trim((string) $raw));
                $newId = $idByKey[$key] ?? null;
            }

            if ($newId === null) {
                continue;
            }

            DB::table('hrms_employee_family_members')
                ->where('id', $row->id)
                ->update(['relationship' => (string) $newId]);
        }

        Schema::table('hrms_employee_family_members', function (Blueprint $table): void {
            $table->unsignedInteger('relationship')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employee_family_members')
            || ! Schema::hasColumn('hrms_employee_family_members', 'relationship')
            || ! Schema::hasTable('hrms_relationship')
        ) {
            return;
        }

        $nameById = $this->relationshipNameById();

        Schema::table('hrms_employee_family_members', function (Blueprint $table): void {
            $table->string('relationship', 50)->nullable()->change();
        });

        if ($nameById === []) {
            return;
        }

        $rows = DB::table('hrms_employee_family_members')->select('id', 'relationship')->get();
        foreach ($rows as $row) {
            $raw = $row->relationship;
            if ($raw === null || $raw === '' || ! is_numeric($raw)) {
                continue;
            }

            $name = $nameById[(int) $raw] ?? null;
            if ($name === null) {
                continue;
            }

            // Restore legacy lowercase keys used by the old hardcoded options.
            DB::table('hrms_employee_family_members')
                ->where('id', $row->id)
                ->update(['relationship' => strtolower($name)]);
        }
    }

    /**
     * @return array<string, int> lowercase name/key => id
     */
    private function relationshipIdByKey(): array
    {
        $map = [];
        foreach (DB::table('hrms_relationship')->orderBy('sortOrder')->orderBy('id')->get(['id', 'name']) as $row) {
            $id = (int) ($row->id ?? 0);
            $name = strtolower(trim((string) ($row->name ?? '')));
            if ($id <= 0 || $name === '') {
                continue;
            }
            $map[$name] = $id;
        }

        return $map;
    }

    /**
     * @return array<int, string>
     */
    private function relationshipNameById(): array
    {
        $map = [];
        foreach (DB::table('hrms_relationship')->orderBy('id')->get(['id', 'name']) as $row) {
            $id = (int) ($row->id ?? 0);
            $name = trim((string) ($row->name ?? ''));
            if ($id <= 0 || $name === '') {
                continue;
            }
            $map[$id] = $name;
        }

        return $map;
    }
};

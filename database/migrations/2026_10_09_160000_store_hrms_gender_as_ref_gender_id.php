<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $idByName = $this->genderIdByName();

        $this->convertColumnToGenderId('hrms_employees', 'gender', $idByName);
        $this->convertColumnToGenderId('hrms_employee_family_members', 'gender', $idByName);
    }

    public function down(): void
    {
        $nameById = $this->genderNameById();

        $this->convertColumnToGenderName('hrms_employees', 'gender', $nameById);
        $this->convertColumnToGenderName('hrms_employee_family_members', 'gender', $nameById);
    }

    /**
     * @return array<string, int>
     */
    private function genderIdByName(): array
    {
        if (! Schema::hasTable('tbl_ref_gender')) {
            return [];
        }

        $map = [];
        foreach (DB::table('tbl_ref_gender')->orderBy('genderId')->get(['genderId', 'gender']) as $row) {
            $name = strtolower(trim((string) ($row->gender ?? '')));
            $id = (int) ($row->genderId ?? 0);
            if ($name === '' || $id <= 0) {
                continue;
            }
            $map[$name] = $id;
        }

        if (isset($map['transgender']) && ! isset($map['other'])) {
            $map['other'] = $map['transgender'];
        }

        return $map;
    }

    /**
     * @return array<int, string>
     */
    private function genderNameById(): array
    {
        if (! Schema::hasTable('tbl_ref_gender')) {
            return [];
        }

        $map = [];
        foreach (DB::table('tbl_ref_gender')->orderBy('genderId')->get(['genderId', 'gender']) as $row) {
            $id = (int) ($row->genderId ?? 0);
            $name = strtolower(trim((string) ($row->gender ?? '')));
            if ($id <= 0 || $name === '') {
                continue;
            }
            $map[$id] = $name;
        }

        return $map;
    }

    /**
     * @param  array<string, int>  $idByName
     */
    private function convertColumnToGenderId(string $table, string $column, array $idByName): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column) || $idByName === []) {
            return;
        }

        $knownIds = array_values($idByName);
        $rows = DB::table($table)->select('id', $column)->get();
        foreach ($rows as $row) {
            $raw = $row->{$column};
            if ($raw === null || $raw === '') {
                continue;
            }

            $newId = null;
            if (is_numeric($raw) && in_array((int) $raw, $knownIds, true)) {
                $newId = (int) $raw;
            } else {
                $key = strtolower(trim((string) $raw));
                $newId = $idByName[$key] ?? null;
            }

            if ($newId === null) {
                continue;
            }

            DB::table($table)->where('id', $row->id)->update([$column => (string) $newId]);
        }

        Schema::table($table, function (Blueprint $table) use ($column): void {
            $table->unsignedInteger($column)->nullable()->change();
        });
    }

    /**
     * @param  array<int, string>  $nameById
     */
    private function convertColumnToGenderName(string $table, string $column, array $nameById): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column) || $nameById === []) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($column): void {
            $blueprint->string($column, 50)->nullable()->change();
        });

        $rows = DB::table($table)->select('id', $column)->get();
        foreach ($rows as $row) {
            $raw = $row->{$column};
            if ($raw === null || $raw === '') {
                continue;
            }

            if (! is_numeric($raw)) {
                continue;
            }

            $name = $nameById[(int) $raw] ?? null;
            if ($name === null) {
                continue;
            }

            DB::table($table)->where('id', $row->id)->update([$column => $name]);
        }
    }
};

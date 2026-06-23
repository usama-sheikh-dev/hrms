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
        if (! Schema::hasTable('hrms_attendance')) {
            return;
        }

        Schema::disableForeignKeyConstraints();

        DB::table('hrms_attendance')->truncate();

        $this->dropForeignKeyIfExists('hrms_attendance', 'employeeId');
        $this->dropIndexIfExists('hrms_attendance', 'hrms_attendance_employeeid_attendancedate_unique');

        if (! Schema::hasColumn('hrms_attendance', 'employeeName')) {
            Schema::table('hrms_attendance', function (Blueprint $table): void {
                $table->string('employeeName', 200)->nullable()->after('employeeId');
                $table->string('employeeTitle', 150)->nullable()->after('employeeName');
                $table->string('wing', 150)->nullable()->after('employeeTitle');
            });
        }

        DB::statement('ALTER TABLE hrms_attendance MODIFY employeeId BIGINT UNSIGNED NULL');
        DB::statement("ALTER TABLE hrms_attendance MODIFY status VARCHAR(50) NOT NULL DEFAULT 'Absent'");

        if (Schema::hasTable('hrms_employees')) {
            Schema::table('hrms_attendance', function (Blueprint $table): void {
                $table->foreign('employeeId')
                    ->references('id')
                    ->on('hrms_employees')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();
            });
        }

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_attendance')) {
            return;
        }

        Schema::disableForeignKeyConstraints();

        DB::table('hrms_attendance')->truncate();

        $this->dropForeignKeyIfExists('hrms_attendance', 'employeeId');

        if (Schema::hasColumn('hrms_attendance', 'employeeName')) {
            Schema::table('hrms_attendance', function (Blueprint $table): void {
                $table->dropColumn(['employeeName', 'employeeTitle', 'wing']);
            });
        }

        DB::statement('ALTER TABLE hrms_attendance MODIFY employeeId BIGINT UNSIGNED NOT NULL');
        DB::statement("ALTER TABLE hrms_attendance MODIFY status ENUM('present','absent','late','half_day','on_leave') NOT NULL DEFAULT 'present'");

        if (Schema::hasTable('hrms_employees')) {
            Schema::table('hrms_attendance', function (Blueprint $table): void {
                $table->unique(['employeeId', 'attendanceDate']);
                $table->foreign('employeeId')
                    ->references('id')
                    ->on('hrms_employees')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
            });
        }

        Schema::enableForeignKeyConstraints();
    }

    private function dropForeignKeyIfExists(string $table, string $column): void
    {
        $database = DB::getDatabaseName();
        $rows = DB::select(
            'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$database, $table, $column],
        );

        foreach ($rows as $row) {
            $name = (string) ($row->CONSTRAINT_NAME ?? '');
            if ($name !== '') {
                DB::statement('ALTER TABLE `'.$table.'` DROP FOREIGN KEY `'.$name.'`');
            }
        }
    }

    private function dropIndexIfExists(string $table, string $index): void
    {
        $database = DB::getDatabaseName();
        $rows = DB::select(
            'SELECT INDEX_NAME FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
            [$database, $table, $index],
        );

        if ($rows !== []) {
            DB::statement('ALTER TABLE `'.$table.'` DROP INDEX `'.$index.'`');
        }
    }
};

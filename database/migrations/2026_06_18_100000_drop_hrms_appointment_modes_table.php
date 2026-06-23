<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->dropAppointmentModeColumn('hrms_employee_postings');

        Schema::dropIfExists('hrms_appointment_modes');
    }

    public function down(): void
    {
        //
    }

    private function dropAppointmentModeColumn(string $table): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $column = $this->resolveAppointmentModeColumn($table);
        if ($column === null) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($column): void {
            $blueprint->dropForeign([$column]);
            $blueprint->dropColumn($column);
        });
    }

    private function resolveAppointmentModeColumn(string $table): ?string
    {
        if (Schema::hasColumn($table, 'appointmentModeId')) {
            return 'appointmentModeId';
        }

        if (Schema::hasColumn($table, 'appointment_mode_id')) {
            return 'appointment_mode_id';
        }

        return null;
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_charge_types')) {
            return;
        }

        $rules = [
            'additional_charge' => 'current_and_one_up',
            'current_charge' => 'current',
            'acting_charge' => 'current',
            'look_after_charge' => 'current',
        ];

        foreach ($rules as $code => $positionRule) {
            DB::table('hrms_charge_types')
                ->where('code', $code)
                ->update(['positionRule' => $positionRule]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_charge_types')) {
            return;
        }

        $rules = [
            'additional_charge' => 'current',
            'current_charge' => 'one_up',
            'acting_charge' => 'one_up',
            'look_after_charge' => 'one_up',
        ];

        foreach ($rules as $code => $positionRule) {
            DB::table('hrms_charge_types')
                ->where('code', $code)
                ->update(['positionRule' => $positionRule]);
        }
    }
};

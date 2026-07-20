<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsPayScale;
use Illuminate\Database\Seeder;

class HrmsPayScalesSeeder extends Seeder
{
    public function run(): void
    {
        for ($bps = 1; $bps <= 22; $bps++) {
            HrmsPayScale::query()->updateOrCreate(
                ['code' => 'BPS-'.$bps],
                [
                    'label' => 'BPS '.$bps,
                    'numericGrade' => $bps,
                    'scaleType' => 'BPS',
                ],
            );
        }

        for ($pps = 1; $pps <= 12; $pps++) {
            $code = 'PPS-'.str_pad((string) $pps, 2, '0', STR_PAD_LEFT);
            HrmsPayScale::query()->updateOrCreate(
                ['code' => $code],
                [
                    'label' => $code,
                    'numericGrade' => $pps,
                    'scaleType' => 'PPS',
                ],
            );
        }
    }
}

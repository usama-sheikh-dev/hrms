<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsQuota;
use Illuminate\Database\Seeder;

class HrmsQuotasSeeder extends Seeder
{
    /**
     * Official quota types for Regular employee appointments.
     *
     * @var list<string>
     */
    public const QUOTAS = [
        'Merit',
        'Punjab',
        'Sindh (R)',
        'Sindh (U)',
        'KPK',
        'Balochistan',
        'FATA',
        'GB',
        'AJK',
        'Women',
        'Disable',
        'Minorities',
        'ICT',
    ];

    public function run(): void
    {
        foreach (self::QUOTAS as $index => $name) {
            HrmsQuota::query()->updateOrCreate(
                ['name' => $name],
                [
                    'sortOrder' => $index + 1,
                    'status' => 'active',
                ],
            );
        }

        HrmsQuota::query()
            ->whereNotIn('name', self::QUOTAS)
            ->update(['status' => 'inactive']);
    }
}

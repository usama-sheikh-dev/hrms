<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsInactiveReason;
use Illuminate\Database\Seeder;

class HrmsInactiveReasonsSeeder extends Seeder
{
    /**
     * Initial catalog rows for `hrms_inactive_reasons`.
     * Runtime UI never hardcodes these — it always reads from the table.
     *
     * @var list<array{name: string, requiresOtherDetail?: bool, requiresDeputation?: bool}>
     */
    public const REASONS = [
        ['name' => 'Repatriated'],
        [
            'name' => 'Deputation',
            'requiresDeputation' => true,
        ],
        ['name' => 'Appointed'],
        ['name' => 'Resigned'],
        ['name' => 'Terminated'],
        ['name' => 'Long leave'],
        ['name' => 'Contract'],
        ['name' => 'Death'],
        [
            'name' => 'Other',
            'requiresOtherDetail' => true,
        ],
    ];

    public function run(): void
    {
        if (! HrmsInactiveReason::tableReady()) {
            return;
        }

        $names = [];

        foreach (self::REASONS as $index => $reason) {
            $names[] = $reason['name'];

            HrmsInactiveReason::query()->updateOrCreate(
                ['name' => $reason['name']],
                [
                    'requiresOtherDetail' => (bool) ($reason['requiresOtherDetail'] ?? false),
                    'requiresDeputation' => (bool) ($reason['requiresDeputation'] ?? false),
                    'sortOrder' => $index + 1,
                    'status' => 'active',
                ],
            );
        }

        HrmsInactiveReason::query()
            ->whereNotIn('name', $names)
            ->update(['status' => 'inactive']);
    }
}

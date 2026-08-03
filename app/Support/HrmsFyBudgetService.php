<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployeeHouseRequisition;
use App\Models\HrmsEmployeeMedicalReimbursement;
use App\Models\HrmsFyBudget;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Pakistan federal FY (1 Jul – 30 Jun) budget snapshots for Medical / House modules.
 *
 * Balance = Budget allocated + Reappropriation − Expenditure (live claim totals).
 */
final class HrmsFyBudgetService
{
    public const CATEGORY_MEDICAL = HrmsFyBudget::CATEGORY_MEDICAL;

    public const CATEGORY_HOUSE = HrmsFyBudget::CATEGORY_HOUSE;

    /**
     * @return array{start: Carbon, end: Carbon, key: string, label: string}
     */
    public static function pakistanFy(?Carbon $on = null): array
    {
        $on = ($on ?? Carbon::today())->copy()->startOfDay();
        $startMonth = max(1, min(12, (int) config('hrms.fy.start_month', 7)));

        if ((int) $on->month >= $startMonth) {
            $startYear = (int) $on->year;
        } else {
            $startYear = (int) $on->year - 1;
        }

        $start = Carbon::create($startYear, $startMonth, 1)->startOfDay();
        $end = $start->copy()->addYear()->subDay()->endOfDay();
        $endYearShort = substr((string) ($startYear + 1), -2);
        $key = $startYear.'-'.$endYearShort;
        $label = 'FY '.$key;

        return [
            'start' => $start,
            'end' => $end,
            'key' => $key,
            'label' => $label,
        ];
    }

    /**
     * @return array{
     *     category: string,
     *     fyKey: string,
     *     fyLabel: string,
     *     fyStart: string,
     *     fyEnd: string,
     *     budgetAllocatedForTheFy: string,
     *     reappropriation: string,
     *     expenditure: string,
     *     balance: string,
     *     budgetAllocatedRaw: float,
     *     reappropriationRaw: float,
     *     expenditureRaw: float,
     *     balanceRaw: float,
     *     claimCount: int,
     * }
     */
    public static function snapshot(string $category, ?Carbon $on = null): array
    {
        $fy = self::pakistanFy($on);
        $settings = self::resolveSettings($category, $fy);
        $spent = self::expenditureForFy($category, $fy['start'], $fy['end']);
        $computed = HrmsBudgetCalculator::compute([
            'budgetAllocated' => $settings['budgetAllocatedForTheFy'],
            'reappropriation' => $settings['reappropriation'],
            'expenditure' => $spent['total'],
        ]);

        return [
            'category' => $category,
            'fyKey' => $fy['key'],
            'fyLabel' => $fy['label'],
            'fyStart' => $fy['start']->format('d-m-Y'),
            'fyEnd' => $fy['end']->format('d-m-Y'),
            'budgetAllocatedForTheFy' => $computed['budgetAllocated'],
            'reappropriation' => $computed['reappropriation'],
            'expenditure' => $computed['expenditure'],
            'balance' => $computed['balance'],
            'budgetAllocatedRaw' => HrmsBudgetCalculator::toFloat($settings['budgetAllocatedForTheFy']),
            'reappropriationRaw' => HrmsBudgetCalculator::toFloat($settings['reappropriation']),
            'expenditureRaw' => $spent['total'],
            'balanceRaw' => $computed['balanceRaw'],
            'claimCount' => $spent['count'],
        ];
    }

    public static function medicalSnapshot(?Carbon $on = null): array
    {
        return self::snapshot(self::CATEGORY_MEDICAL, $on);
    }

    public static function houseSnapshot(?Carbon $on = null): array
    {
        return self::snapshot(self::CATEGORY_HOUSE, $on);
    }

    /**
     * Persist FY allocation / reappropriation (expenditure stays computed).
     */
    public static function upsertSettings(
        string $category,
        mixed $budgetAllocated,
        mixed $reappropriation,
        ?Carbon $on = null,
    ): void {
        if (! Schema::hasTable('hrms_fy_budgets')) {
            return;
        }

        $fy = self::pakistanFy($on);

        HrmsFyBudget::query()->updateOrCreate(
            [
                'category' => $category,
                'fyKey' => $fy['key'],
            ],
            [
                'fyStartDate' => $fy['start']->toDateString(),
                'fyEndDate' => $fy['end']->toDateString(),
                'budgetAllocatedForTheFy' => HrmsBudgetCalculator::toFloat($budgetAllocated),
                'reappropriation' => HrmsBudgetCalculator::toFloat($reappropriation),
            ],
        );
    }

    /**
     * @param  array{start: Carbon, end: Carbon, key: string, label: string}  $fy
     * @return array{budgetAllocatedForTheFy: float, reappropriation: float}
     */
    private static function resolveSettings(string $category, array $fy): array
    {
        $configKey = $category === self::CATEGORY_HOUSE ? 'house' : 'medical';
        $defaults = [
            'budgetAllocatedForTheFy' => (float) config("hrms.{$configKey}_budget.allocated_for_fy", 0),
            'reappropriation' => (float) config("hrms.{$configKey}_budget.reappropriation", 0),
        ];

        if (! Schema::hasTable('hrms_fy_budgets')) {
            return $defaults;
        }

        $row = HrmsFyBudget::query()
            ->where('category', $category)
            ->where('fyKey', $fy['key'])
            ->first();

        if (! $row) {
            return $defaults;
        }

        return [
            'budgetAllocatedForTheFy' => (float) $row->budgetAllocatedForTheFy,
            'reappropriation' => (float) $row->reappropriation,
        ];
    }

    /**
     * @return array{total: float, count: int}
     */
    private static function expenditureForFy(string $category, Carbon $start, Carbon $end): array
    {
        if ($category === self::CATEGORY_HOUSE) {
            if (! Schema::hasTable('hrms_employee_house_requisitions')) {
                return ['total' => 0.0, 'count' => 0];
            }

            $row = HrmsEmployeeHouseRequisition::query()
                ->whereDate('createdAt', '>=', $start->format('Y-m-d'))
                ->whereDate('createdAt', '<=', $end->format('Y-m-d'))
                ->selectRaw('COUNT(*) as aggregate_count')
                ->selectRaw('COALESCE(SUM(COALESCE(amountPaidForThePeriod, standardRentRatePerMonth, 0)), 0) as total_amount')
                ->first();

            return [
                'total' => (float) ($row->total_amount ?? 0),
                'count' => (int) ($row->aggregate_count ?? 0),
            ];
        }

        if (! Schema::hasTable('hrms_employee_medical_reimbursements')) {
            return ['total' => 0.0, 'count' => 0];
        }

        $row = HrmsEmployeeMedicalReimbursement::query()
            ->whereRaw('DATE(COALESCE(dateOfSanction, createdAt)) >= ?', [$start->format('Y-m-d')])
            ->whereRaw('DATE(COALESCE(dateOfSanction, createdAt)) <= ?', [$end->format('Y-m-d')])
            ->selectRaw('COUNT(*) as aggregate_count')
            ->selectRaw('COALESCE(SUM(reimbursementAmount), 0) as total_amount')
            ->first();

        return [
            'total' => (float) ($row->total_amount ?? 0),
            'count' => (int) ($row->aggregate_count ?? 0),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployeeHouseRequisition;
use App\Models\HrmsEmployeeMedicalReimbursement;
use App\Models\HrmsFyBudget;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pakistan federal FY (1 Jul – 30 Jun) budget snapshots for Medical / House modules.
 *
 * Balance = Budget allocated + Reappropriation − Expenditure (live claim totals).
 * Only one active budget per category; amount applies from effectiveFrom.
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
     *     effectiveFrom: string|null,
     *     budgetAllocatedForTheFy: string,
     *     reappropriation: string,
     *     expenditure: string,
     *     balance: string,
     *     budgetAllocatedRaw: float,
     *     reappropriationRaw: float,
     *     expenditureRaw: float,
     *     balanceRaw: float,
     *     claimCount: int,
     *     isActive: bool,
     *     hasBudgetRecord: bool,
     * }
     */
    public static function snapshot(string $category, ?Carbon $on = null): array
    {
        $on = ($on ?? Carbon::today())->copy()->startOfDay();
        self::syncActiveForCategory($category, $on);
        $fy = self::pakistanFy($on);
        $settings = self::resolveSettings($category, $fy, $on);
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
            'effectiveFrom' => $settings['effectiveFrom'],
            'budgetAllocatedForTheFy' => $computed['budgetAllocated'],
            'reappropriation' => $computed['reappropriation'],
            'expenditure' => $computed['expenditure'],
            'balance' => $computed['balance'],
            'budgetAllocatedRaw' => HrmsBudgetCalculator::toFloat($settings['budgetAllocatedForTheFy']),
            'reappropriationRaw' => HrmsBudgetCalculator::toFloat($settings['reappropriation']),
            'expenditureRaw' => $spent['total'],
            'balanceRaw' => $computed['balanceRaw'],
            'claimCount' => $spent['count'],
            'isActive' => (bool) ($settings['isActive'] ?? false),
            'hasBudgetRecord' => (bool) ($settings['hasRecord'] ?? false),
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
     * Update an existing budget row, then re-sync which row is active for that category.
     */
    public static function updateBudget(
        HrmsFyBudget $budget,
        string $category,
        mixed $budgetAllocated,
        Carbon|string $effectiveFrom,
        mixed $reappropriation = 0,
        ?Carbon $on = null,
    ): HrmsFyBudget {
        $effective = $effectiveFrom instanceof Carbon
            ? $effectiveFrom->copy()->startOfDay()
            : Carbon::parse(self::normalizeDateInput((string) $effectiveFrom))->startOfDay();

        $asOf = ($on ?? Carbon::today())->copy()->startOfDay();
        $fy = self::pakistanFy($effective);
        $amount = HrmsBudgetCalculator::toFloat($budgetAllocated);
        $reapp = HrmsBudgetCalculator::toFloat($reappropriation);
        $previousCategory = (string) $budget->category;

        return DB::transaction(function () use ($budget, $category, $fy, $effective, $amount, $reapp, $asOf, $previousCategory): HrmsFyBudget {
            $payload = [
                'category' => $category,
                'fyKey' => $fy['key'],
                'fyStartDate' => $fy['start']->toDateString(),
                'fyEndDate' => $fy['end']->toDateString(),
                'budgetAllocatedForTheFy' => $amount,
                'reappropriation' => $reapp,
            ];

            if (Schema::hasColumn('hrms_fy_budgets', 'effectiveFrom')) {
                $payload['effectiveFrom'] = $effective->toDateString();
            }

            $budget->fill($payload);
            $budget->save();

            self::syncActiveForCategory($category, $asOf);
            if ($previousCategory !== $category) {
                self::syncActiveForCategory($previousCategory, $asOf);
            }

            return $budget->fresh() ?? $budget;
        });
    }

    /**
     * Create a budget for a category. The previous budget is deactivated only once
     * this row's effectiveFrom date has arrived (latest applicable wins).
     */
    public static function activateBudget(
        string $category,
        mixed $budgetAllocated,
        Carbon|string $effectiveFrom,
        mixed $reappropriation = 0,
        ?Carbon $on = null,
    ): HrmsFyBudget {
        $effective = $effectiveFrom instanceof Carbon
            ? $effectiveFrom->copy()->startOfDay()
            : Carbon::parse(self::normalizeDateInput((string) $effectiveFrom))->startOfDay();

        $asOf = ($on ?? Carbon::today())->copy()->startOfDay();
        $fy = self::pakistanFy($asOf);
        $amount = HrmsBudgetCalculator::toFloat($budgetAllocated);
        $reapp = HrmsBudgetCalculator::toFloat($reappropriation);

        return DB::transaction(function () use ($category, $fy, $effective, $amount, $reapp, $asOf): HrmsFyBudget {
            $payload = [
                'category' => $category,
                'fyKey' => $fy['key'],
                'fyStartDate' => $fy['start']->toDateString(),
                'fyEndDate' => $fy['end']->toDateString(),
                'budgetAllocatedForTheFy' => $amount,
                'reappropriation' => $reapp,
            ];

            if (Schema::hasColumn('hrms_fy_budgets', 'effectiveFrom')) {
                $payload['effectiveFrom'] = $effective->toDateString();
            }
            if (Schema::hasColumn('hrms_fy_budgets', 'isActive')) {
                // Pending until effectiveFrom arrives; sync may activate immediately if date is today/past.
                $payload['isActive'] = false;
            }

            $row = HrmsFyBudget::query()->create($payload);
            self::syncActiveForCategory($category, $asOf);

            return $row->fresh() ?? $row;
        });
    }

    /**
     * Mark the latest budget with effectiveFrom <= as-of as active; deactivate others for the category.
     *
     * @param  list<int>  $excludeIds
     */
    public static function syncActiveForCategory(string $category, ?Carbon $on = null, array $excludeIds = []): void
    {
        if (! Schema::hasTable('hrms_fy_budgets') || ! Schema::hasColumn('hrms_fy_budgets', 'isActive')) {
            return;
        }

        $asOf = ($on ?? Carbon::today())->toDateString();
        $excludeIds = array_values(array_unique(array_map('intval', $excludeIds)));

        $winnerId = null;
        $query = HrmsFyBudget::query()
            ->where('category', $category)
            ->when($excludeIds !== [], fn ($q) => $q->whereNotIn('id', $excludeIds));

        if (Schema::hasColumn('hrms_fy_budgets', 'effectiveFrom')) {
            $winnerId = (clone $query)
                ->where(function ($q) use ($asOf): void {
                    $q->whereNull('effectiveFrom')
                        ->orWhereDate('effectiveFrom', '<=', $asOf);
                })
                ->orderByDesc('effectiveFrom')
                ->orderByDesc('id')
                ->value('id');
        } else {
            $winnerId = $query->orderByDesc('id')->value('id');
        }

        HrmsFyBudget::query()
            ->where('category', $category)
            ->where('isActive', true)
            ->when($winnerId !== null, fn ($q) => $q->where('id', '!=', $winnerId))
            ->update(['isActive' => false]);

        if ($winnerId !== null) {
            HrmsFyBudget::query()->where('id', $winnerId)->update(['isActive' => true]);
        }
    }

    /**
     * Force a budget row active (only one active per category).
     */
    public static function markBudgetActive(HrmsFyBudget $budget): void
    {
        if (! Schema::hasColumn('hrms_fy_budgets', 'isActive')) {
            return;
        }

        DB::transaction(function () use ($budget): void {
            HrmsFyBudget::query()
                ->where('category', $budget->category)
                ->where('id', '!=', $budget->getKey())
                ->where('isActive', true)
                ->update(['isActive' => false]);

            $budget->isActive = true;
            $budget->save();
        });
    }

    /**
     * Mark a budget inactive; activate the next eligible row for the category when possible.
     */
    public static function markBudgetInactive(HrmsFyBudget $budget): void
    {
        if (! Schema::hasColumn('hrms_fy_budgets', 'isActive')) {
            return;
        }

        DB::transaction(function () use ($budget): void {
            $budget->isActive = false;
            $budget->save();

            self::syncActiveForCategory(
                (string) $budget->category,
                null,
                [(int) $budget->getKey()],
            );
        });
    }

    /**
     * Sync active flags for medical and house (e.g. when a scheduled date from arrives).
     */
    public static function syncAllActiveBudgets(?Carbon $on = null): void
    {
        self::syncActiveForCategory(self::CATEGORY_MEDICAL, $on);
        self::syncActiveForCategory(self::CATEGORY_HOUSE, $on);
    }

    /**
     * @deprecated Use activateBudget()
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

        self::activateBudget(
            $category,
            $budgetAllocated,
            ($on ?? Carbon::today())->toDateString(),
            $reappropriation,
            $on,
        );
    }

    /**
     * Designated active row per category (settings UI), plus live FY balance from the amount in force today.
     *
     * @return list<array{category: string, categoryLabel: string, amount: string, effectiveFrom: string|null, isActive: bool, fyLabel: string, balance: string, expenditure: string}>
     */
    public static function activeBudgetsSummary(): array
    {
        $out = [];
        foreach ([self::CATEGORY_MEDICAL, self::CATEGORY_HOUSE] as $category) {
            $snap = self::snapshot($category);
            $active = self::findActiveRow($category);
            $label = $category === self::CATEGORY_HOUSE
                ? 'House Requisition'
                : 'Medical Reimbursement';

            if ($active) {
                $amount = HrmsBudgetCalculator::formatAmount(
                    HrmsBudgetCalculator::toFloat($active->budgetAllocatedForTheFy)
                    + HrmsBudgetCalculator::toFloat($active->reappropriation)
                );
                $out[] = [
                    'category' => $category,
                    'categoryLabel' => $label,
                    'amount' => $amount,
                    'effectiveFrom' => $active->effectiveFrom?->format('d-m-Y'),
                    'isActive' => true,
                    'fyLabel' => $snap['fyLabel'],
                    'balance' => $snap['balance'],
                    'expenditure' => $snap['expenditure'],
                ];
            } else {
                $out[] = [
                    'category' => $category,
                    'categoryLabel' => $label,
                    'amount' => $snap['budgetAllocatedForTheFy'],
                    'effectiveFrom' => $snap['effectiveFrom'],
                    'isActive' => false,
                    'fyLabel' => $snap['fyLabel'],
                    'balance' => $snap['balance'],
                    'expenditure' => $snap['expenditure'],
                ];
            }
        }

        return $out;
    }

    private static function findActiveRow(string $category): ?HrmsFyBudget
    {
        if (! Schema::hasTable('hrms_fy_budgets')) {
            return null;
        }

        $query = HrmsFyBudget::query()->where('category', $category);
        if (Schema::hasColumn('hrms_fy_budgets', 'isActive')) {
            return $query->where('isActive', true)->orderByDesc('id')->first();
        }

        return $query->orderByDesc('id')->first();
    }

    /**
     * Amount in force as of a date: latest row with effectiveFrom <= as-of (history preserved when switching).
     * Allocated amounts come only from Budget Settings (`hrms_fy_budgets`) — never invent config defaults
     * when the dynamic module has no record.
     *
     * @param  array{start: Carbon, end: Carbon, key: string, label: string}  $fy
     * @return array{budgetAllocatedForTheFy: float, reappropriation: float, effectiveFrom: string|null, isActive: bool, hasRecord: bool}
     */
    private static function resolveSettings(string $category, array $fy, ?Carbon $on = null): array
    {
        $empty = [
            'budgetAllocatedForTheFy' => 0.0,
            'reappropriation' => 0.0,
            'effectiveFrom' => null,
            'isActive' => false,
            'hasRecord' => false,
        ];

        if (! Schema::hasTable('hrms_fy_budgets')) {
            return $empty;
        }

        $asOf = ($on ?? Carbon::today())->toDateString();
        $query = HrmsFyBudget::query()->where('category', $category);

        if (Schema::hasColumn('hrms_fy_budgets', 'effectiveFrom')) {
            $row = (clone $query)
                ->where(function ($q) use ($asOf): void {
                    $q->whereNull('effectiveFrom')
                        ->orWhereDate('effectiveFrom', '<=', $asOf);
                })
                ->orderByDesc('effectiveFrom')
                ->orderByDesc('id')
                ->first();
        } else {
            $row = $query->where('fyKey', $fy['key'])->first();
        }

        if (! $row) {
            return $empty;
        }

        return [
            'budgetAllocatedForTheFy' => (float) $row->budgetAllocatedForTheFy,
            'reappropriation' => (float) $row->reappropriation,
            'effectiveFrom' => $row->effectiveFrom?->format('d-m-Y'),
            'isActive' => (bool) ($row->isActive ?? true),
            'hasRecord' => true,
        ];
    }

    private static function normalizeDateInput(string $date): string
    {
        $date = trim($date);
        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $date)) {
            [$d, $m, $y] = explode('-', $date);

            return "{$y}-{$m}-{$d}";
        }

        return $date;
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

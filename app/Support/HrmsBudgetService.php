<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsBudget;
use App\Models\HrmsBudgetReappropriation;
use App\Models\HrmsEmployeeHouseRequisition;
use App\Models\HrmsEmployeeMedicalReimbursement;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pakistan federal FY (1 Jul – 30 Jun) budget snapshots for Medical / House modules.
 *
 * Balance = Amount + Reappropriation (from hrms_budget_reappropriations) − Expenditure.
 * Allocation period = startDate–endDate; expenditure is summed only inside that window.
 * Only one active budget per category while Start ≤ today ≤ End.
 */
final class HrmsBudgetService
{
    public const CATEGORY_MEDICAL = HrmsBudget::CATEGORY_MEDICAL;

    public const CATEGORY_HOUSE = HrmsBudget::CATEGORY_HOUSE;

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
     *     startDate: string|null,
     *     endDate: string|null,
     *     amount: string,
     *     reappropriation: string,
     *     expenditure: string,
     *     balance: string,
     *     amountRaw: float,
     *     reappropriationRaw: float,
     *     expenditureRaw: float,
     *     balanceRaw: float,
     *     claimCount: int,
     *     isActive: bool,
     *     hasBudgetRecord: bool,
     *     budgetId: int|null,
     * }
     */
    public static function snapshot(string $category, ?Carbon $on = null, bool $syncActive = true): array
    {
        $on = ($on ?? Carbon::today())->copy()->startOfDay();
        // Dashboard / read-only KPI paths skip sync so a page view does not write hrms_budgets.
        if ($syncActive) {
            self::syncActiveForCategory($category, $on);
        }
        $settings = self::resolveSettings($category, $on);

        $periodStart = self::parseStoredDate($settings['startDate'])
            ?? $on->copy()->startOfDay();
        $periodEnd = self::parseStoredDate($settings['endDate'])
            ?? $periodStart->copy();

        $spent = self::expenditureForPeriod($category, $periodStart, $periodEnd);
        $computed = HrmsBudgetCalculator::compute([
            'budgetAllocated' => $settings['amount'],
            'reappropriation' => $settings['reappropriation'],
            'expenditure' => $spent['total'],
        ]);

        $fy = self::pakistanFy($periodStart);

        return [
            'category' => $category,
            'fyKey' => $fy['key'],
            'fyLabel' => $fy['label'],
            'fyStart' => $fy['start']->format('d-m-Y'),
            'fyEnd' => $fy['end']->format('d-m-Y'),
            'startDate' => $settings['startDate'],
            'endDate' => $settings['endDate'],
            'amount' => $computed['budgetAllocated'],
            'reappropriation' => $computed['reappropriation'],
            'expenditure' => $computed['expenditure'],
            'balance' => $computed['balance'],
            'amountRaw' => HrmsBudgetCalculator::toFloat($settings['amount']),
            'reappropriationRaw' => HrmsBudgetCalculator::toFloat($settings['reappropriation']),
            'expenditureRaw' => $spent['total'],
            'balanceRaw' => $computed['balanceRaw'],
            'claimCount' => $spent['count'],
            'isActive' => (bool) ($settings['isActive'] ?? false),
            'hasBudgetRecord' => (bool) ($settings['hasRecord'] ?? false),
            'budgetId' => $settings['budgetId'] ?? null,
            // Backward-compatible aliases for older call sites.
            'effectiveFrom' => $settings['startDate'],
            'effectiveTo' => $settings['endDate'],
            'budgetAllocatedForTheFy' => $computed['budgetAllocated'],
            'budgetAllocatedRaw' => HrmsBudgetCalculator::toFloat($settings['amount']),
        ];
    }

    public static function medicalSnapshot(?Carbon $on = null, bool $syncActive = true): array
    {
        return self::snapshot(self::CATEGORY_MEDICAL, $on, $syncActive);
    }

    public static function houseSnapshot(?Carbon $on = null, bool $syncActive = true): array
    {
        return self::snapshot(self::CATEGORY_HOUSE, $on, $syncActive);
    }

    /**
     * Live totals for a specific allocation row (list / re-appropriate screens).
     *
     * @return array{
     *     allocatedRaw: float,
     *     reappropriationRaw: float,
     *     expenditureRaw: float,
     *     balanceRaw: float,
     *     claimCount: int,
     *     allocated: string,
     *     reappropriation: string,
     *     expenditure: string,
     *     balance: string,
     * }
     */
    public static function allocationSnapshot(HrmsBudget $budget): array
    {
        $allocated = HrmsBudgetCalculator::toFloat($budget->amount);
        $reapp = self::sumReappropriationsForBudget((int) $budget->id);
        [$start, $end] = self::allocationPeriodBounds($budget);
        $spent = self::expenditureForPeriod((string) $budget->category, $start, $end);
        $computed = HrmsBudgetCalculator::compute([
            'budgetAllocated' => $allocated,
            'reappropriation' => $reapp,
            'expenditure' => $spent['total'],
        ]);

        return [
            'allocatedRaw' => $allocated,
            'reappropriationRaw' => $reapp,
            'expenditureRaw' => $spent['total'],
            'balanceRaw' => $computed['balanceRaw'],
            'claimCount' => $spent['count'],
            'allocated' => $computed['budgetAllocated'],
            'reappropriation' => $computed['reappropriation'],
            'expenditure' => $computed['expenditure'],
            'balance' => $computed['balance'],
        ];
    }

    /**
     * Update an existing budget row, then re-sync which row is active for that category.
     */
    public static function updateBudget(
        HrmsBudget $budget,
        string $category,
        mixed $amount,
        Carbon|string $startDate,
        Carbon|string $endDate,
        ?Carbon $on = null,
    ): HrmsBudget {
        $start = $startDate instanceof Carbon
            ? $startDate->copy()->startOfDay()
            : Carbon::parse(self::normalizeDateInput((string) $startDate))->startOfDay();
        $end = $endDate instanceof Carbon
            ? $endDate->copy()->startOfDay()
            : Carbon::parse(self::normalizeDateInput((string) $endDate))->startOfDay();

        $asOf = ($on ?? Carbon::today())->copy()->startOfDay();
        $value = HrmsBudgetCalculator::toFloat($amount);
        $previousCategory = (string) $budget->category;

        return DB::transaction(function () use ($budget, $category, $start, $end, $value, $asOf, $previousCategory): HrmsBudget {
            $budget->fill([
                'category' => $category,
                'amount' => $value,
                'startDate' => $start->toDateString(),
                'endDate' => $end->toDateString(),
            ]);
            $budget->save();

            self::syncActiveForCategory($category, $asOf);
            if ($previousCategory !== $category) {
                self::syncActiveForCategory($previousCategory, $asOf);
            }

            return $budget->fresh() ?? $budget;
        });
    }

    /**
     * Create a budget for a category. Previous budget deactivates once this row's startDate arrives.
     */
    public static function activateBudget(
        string $category,
        mixed $amount,
        Carbon|string $startDate,
        Carbon|string $endDate,
        ?Carbon $on = null,
    ): HrmsBudget {
        $start = $startDate instanceof Carbon
            ? $startDate->copy()->startOfDay()
            : Carbon::parse(self::normalizeDateInput((string) $startDate))->startOfDay();
        $end = $endDate instanceof Carbon
            ? $endDate->copy()->startOfDay()
            : Carbon::parse(self::normalizeDateInput((string) $endDate))->startOfDay();

        $asOf = ($on ?? Carbon::today())->copy()->startOfDay();
        $value = HrmsBudgetCalculator::toFloat($amount);

        return DB::transaction(function () use ($category, $start, $end, $value, $asOf): HrmsBudget {
            $row = HrmsBudget::query()->create([
                'category' => $category,
                'amount' => $value,
                'startDate' => $start->toDateString(),
                'endDate' => $end->toDateString(),
                'isActive' => false,
            ]);
            self::syncActiveForCategory($category, $asOf);

            return $row->fresh() ?? $row;
        });
    }

    /**
     * Record a positive re-appropriation top-up in hrms_budget_reappropriations.
     */
    public static function addReappropriation(
        HrmsBudget $budget,
        mixed $amount,
        Carbon|string|null $startDate = null,
        ?string $remarks = null,
        ?int $createdByUserId = null,
    ): HrmsBudgetReappropriation {
        $value = HrmsBudgetCalculator::toFloat($amount);
        if ($value <= 0) {
            throw new \InvalidArgumentException('Re-appropriation amount must be greater than zero.');
        }

        if (! Schema::hasTable('hrms_budget_reappropriations')) {
            throw new \RuntimeException('Re-appropriation table is not available.');
        }

        $start = null;
        if ($startDate !== null && trim((string) $startDate) !== '') {
            $start = $startDate instanceof Carbon
                ? $startDate->copy()->startOfDay()
                : Carbon::parse(self::normalizeDateInput((string) $startDate))->startOfDay();
        }

        return DB::transaction(function () use ($budget, $value, $start, $remarks, $createdByUserId): HrmsBudgetReappropriation {
            $row = HrmsBudgetReappropriation::query()->create([
                'hrmsBudgetId' => (int) $budget->id,
                'amount' => $value,
                'startDate' => $start?->toDateString(),
                'remarks' => filled($remarks) ? trim((string) $remarks) : null,
                'createdByUserId' => $createdByUserId,
            ]);

            return $row->fresh() ?? $row;
        });
    }

    public static function sumReappropriationsForBudget(int $budgetId): float
    {
        if (! Schema::hasTable('hrms_budget_reappropriations') || $budgetId < 1) {
            return 0.0;
        }

        return (float) HrmsBudgetReappropriation::query()
            ->where('hrmsBudgetId', $budgetId)
            ->sum('amount');
    }

    /**
     * Mark the latest budget with Start ≤ as-of ≤ End as active; deactivate others for the category.
     *
     * @param  list<int>  $excludeIds
     */
    public static function syncActiveForCategory(string $category, ?Carbon $on = null, array $excludeIds = []): void
    {
        if (! Schema::hasTable('hrms_budgets') || ! Schema::hasColumn('hrms_budgets', 'isActive')) {
            return;
        }

        $asOf = ($on ?? Carbon::today())->toDateString();
        $excludeIds = array_values(array_unique(array_map('intval', $excludeIds)));

        $winnerId = null;
        $query = HrmsBudget::query()
            ->where('category', $category)
            ->when($excludeIds !== [], fn ($q) => $q->whereNotIn('id', $excludeIds));

        if (Schema::hasColumn('hrms_budgets', 'startDate')) {
            $query->where(function ($q) use ($asOf): void {
                $q->whereNull('startDate')
                    ->orWhereDate('startDate', '<=', $asOf);
            });

            if (Schema::hasColumn('hrms_budgets', 'endDate')) {
                $query->where(function ($q) use ($asOf): void {
                    $q->whereNull('endDate')
                        ->orWhereDate('endDate', '>=', $asOf);
                });
            }

            $winnerId = $query
                ->orderByDesc('startDate')
                ->orderByDesc('id')
                ->value('id');
        } else {
            $winnerId = $query->orderByDesc('id')->value('id');
        }

        HrmsBudget::query()
            ->where('category', $category)
            ->where('isActive', true)
            ->when($winnerId !== null, fn ($q) => $q->where('id', '!=', $winnerId))
            ->update(['isActive' => false]);

        if ($winnerId !== null) {
            HrmsBudget::query()->where('id', $winnerId)->update(['isActive' => true]);
        }
    }

    public static function markBudgetActive(HrmsBudget $budget): void
    {
        if (! Schema::hasColumn('hrms_budgets', 'isActive')) {
            return;
        }

        DB::transaction(function () use ($budget): void {
            HrmsBudget::query()
                ->where('category', $budget->category)
                ->where('id', '!=', $budget->getKey())
                ->where('isActive', true)
                ->update(['isActive' => false]);

            $budget->isActive = true;
            $budget->save();
        });
    }

    public static function markBudgetInactive(HrmsBudget $budget): void
    {
        if (! Schema::hasColumn('hrms_budgets', 'isActive')) {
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
        mixed $amount,
        mixed $reappropriation,
        ?Carbon $on = null,
    ): void {
        if (! Schema::hasTable('hrms_budgets')) {
            return;
        }

        $asOf = ($on ?? Carbon::today())->copy()->startOfDay();
        $fy = self::pakistanFy($asOf);

        $budget = self::activateBudget(
            $category,
            $amount,
            $asOf->toDateString(),
            $fy['end']->toDateString(),
            $on,
        );

        $topUp = HrmsBudgetCalculator::toFloat($reappropriation);
        if ($topUp > 0) {
            self::addReappropriation($budget, $topUp, $asOf, null, null);
        }
    }

    /**
     * @return list<array{category: string, categoryLabel: string, amount: string, startDate: string|null, endDate: string|null, isActive: bool, fyLabel: string, balance: string, expenditure: string}>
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
                    HrmsBudgetCalculator::toFloat($active->amount)
                    + self::sumReappropriationsForBudget((int) $active->id)
                );
                $out[] = [
                    'category' => $category,
                    'categoryLabel' => $label,
                    'amount' => $amount,
                    'startDate' => $active->startDate?->format('d-m-Y'),
                    'endDate' => $active->endDate?->format('d-m-Y'),
                    'isActive' => true,
                    'fyLabel' => $snap['fyLabel'],
                    'balance' => $snap['balance'],
                    'expenditure' => $snap['expenditure'],
                ];
            } else {
                $out[] = [
                    'category' => $category,
                    'categoryLabel' => $label,
                    'amount' => $snap['amount'],
                    'startDate' => $snap['startDate'],
                    'endDate' => $snap['endDate'],
                    'isActive' => false,
                    'fyLabel' => $snap['fyLabel'],
                    'balance' => $snap['balance'],
                    'expenditure' => $snap['expenditure'],
                ];
            }
        }

        return $out;
    }

    private static function findActiveRow(string $category): ?HrmsBudget
    {
        if (! Schema::hasTable('hrms_budgets')) {
            return null;
        }

        $query = HrmsBudget::query()->where('category', $category);
        if (Schema::hasColumn('hrms_budgets', 'isActive')) {
            return $query->where('isActive', true)->orderByDesc('id')->first();
        }

        return $query->orderByDesc('id')->first();
    }

    /**
     * @return array{amount: float, reappropriation: float, startDate: string|null, endDate: string|null, isActive: bool, hasRecord: bool, budgetId: int|null}
     */
    private static function resolveSettings(string $category, ?Carbon $on = null): array
    {
        $empty = [
            'amount' => 0.0,
            'reappropriation' => 0.0,
            'startDate' => null,
            'endDate' => null,
            'isActive' => false,
            'hasRecord' => false,
            'budgetId' => null,
        ];

        if (! Schema::hasTable('hrms_budgets')) {
            return $empty;
        }

        $asOf = ($on ?? Carbon::today())->toDateString();
        $query = HrmsBudget::query()->where('category', $category);

        if (Schema::hasColumn('hrms_budgets', 'startDate')) {
            $query->where(function ($q) use ($asOf): void {
                $q->whereNull('startDate')
                    ->orWhereDate('startDate', '<=', $asOf);
            });
        }

        if (Schema::hasColumn('hrms_budgets', 'endDate')) {
            $query->where(function ($q) use ($asOf): void {
                $q->whereNull('endDate')
                    ->orWhereDate('endDate', '>=', $asOf);
            });
        }

        $row = $query
            ->when(
                Schema::hasColumn('hrms_budgets', 'startDate'),
                fn ($q) => $q->orderByDesc('startDate'),
            )
            ->orderByDesc('id')
            ->first();

        if (! $row) {
            return $empty;
        }

        return [
            'amount' => (float) $row->amount,
            'reappropriation' => self::sumReappropriationsForBudget((int) $row->id),
            'startDate' => $row->startDate?->format('d-m-Y'),
            'endDate' => $row->endDate?->format('d-m-Y'),
            'isActive' => (bool) ($row->isActive ?? true),
            'hasRecord' => true,
            'budgetId' => (int) $row->id,
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private static function allocationPeriodBounds(HrmsBudget $budget): array
    {
        $start = $budget->startDate?->copy()->startOfDay()
            ?? Carbon::today()->startOfDay();
        $end = $budget->endDate?->copy()->startOfDay()
            ?? $start->copy();

        if ($end->lt($start)) {
            $end = $start->copy();
        }

        return [$start, $end];
    }

    /**
     * Human label for an allocation period (startDate – endDate).
     */
    public static function periodLabel(HrmsBudget $budget): string
    {
        $from = $budget->startDate?->format('d-m-Y') ?? '—';
        $to = $budget->endDate?->format('d-m-Y') ?? '—';

        return $from.' – '.$to;
    }

    private static function parseStoredDate(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $value)) {
                return Carbon::createFromFormat('d-m-Y', $value)->startOfDay();
            }

            return Carbon::parse(self::normalizeDateInput($value))->startOfDay();
        } catch (\Throwable) {
            return null;
        }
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
    private static function expenditureForPeriod(string $category, Carbon $start, Carbon $end): array
    {
        $startStr = $start->format('Y-m-d');
        $endStr = $end->format('Y-m-d');

        if ($category === self::CATEGORY_HOUSE) {
            if (! Schema::hasTable('hrms_employee_house_requisitions')) {
                return ['total' => 0.0, 'count' => 0];
            }

            $row = HrmsEmployeeHouseRequisition::query()
                ->whereDate('createdAt', '>=', $startStr)
                ->whereDate('createdAt', '<=', $endStr)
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
            ->whereRaw('DATE(COALESCE(dateOfLatter, createdAt)) >= ?', [$startStr])
            ->whereRaw('DATE(COALESCE(dateOfLatter, createdAt)) <= ?', [$endStr])
            ->selectRaw('COUNT(*) as aggregate_count')
            ->selectRaw('COALESCE(SUM(reimbursementAmount), 0) as total_amount')
            ->first();

        return [
            'total' => (float) ($row->total_amount ?? 0),
            'count' => (int) ($row->aggregate_count ?? 0),
        ];
    }
}

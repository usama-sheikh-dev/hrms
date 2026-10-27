<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeCharge;
use App\Models\HrmsEmployeeExtension;
use App\Models\HrmsEmployeePosting;
use App\Models\HrmsEmployeePromotion as HrmsEmployeePromotionModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Domain logic for Employee → More → Promotion.
 *
 * Updates designation (BPS via designation), writes immutable history, and closes
 * current posting / active charges / active extension one day before promotion date.
 * Does not create a new posting or assign an organogram seat.
 */
final class HrmsEmployeePromotion
{
    public static function isEligible(?HrmsEmployee $employee): bool
    {
        if (! $employee) {
            return false;
        }

        if (! $employee->isCurrentlyActive()) {
            return false;
        }

        if (! HrmsEmployeeModuleCatalog::isRegularOrDeputationEmploymentType($employee->employeeTypeId)) {
            return false;
        }

        // Deceased employees must not be promoted even if status flags are inconsistent.
        if ($employee->relationLoaded('deathCases')) {
            if ($employee->deathCases->isNotEmpty()) {
                return false;
            }
        } elseif ($employee->deathCases()->exists()) {
            return false;
        }

        return true;
    }

    /**
     * @throws ValidationException
     */
    public static function assertEligible(HrmsEmployee $employee): void
    {
        if (! $employee->isCurrentlyActive()) {
            throw ValidationException::withMessages([
                'promotionForm.promotionDate' => __('Promotion is only available for active employees.'),
            ]);
        }

        if (! HrmsEmployeeModuleCatalog::isRegularOrDeputationEmploymentType($employee->employeeTypeId)) {
            throw ValidationException::withMessages([
                'promotionForm.promotionDate' => __('Promotion is only available for Regular and Deputation employees.'),
            ]);
        }

        if ($employee->deathCases()->exists()) {
            throw ValidationException::withMessages([
                'promotionForm.promotionDate' => __('Promotion is not available for deceased employees.'),
            ]);
        }
    }

    /**
     * One day before the promotion effective date (Y-m-d).
     */
    public static function closeDateFor(string $promotionDate): string
    {
        return Carbon::parse($promotionDate)->subDay()->toDateString();
    }

    /**
     * @throws ValidationException
     */
    public static function assertCanPromote(
        HrmsEmployee $employee,
        string $promotionDate,
        int $newDesignationId,
        string $errorKeyPrefix = 'promotionForm',
    ): HrmsDesignation {
        self::assertEligible($employee);

        if ($promotionDate === '') {
            throw ValidationException::withMessages([
                $errorKeyPrefix.'.promotionDate' => __('The promotion date is required.'),
            ]);
        }

        try {
            $promo = Carbon::parse($promotionDate)->startOfDay();
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                $errorKeyPrefix.'.promotionDate' => __('The promotion date is invalid.'),
            ]);
        }

        if ($promo->lt(Carbon::today()->startOfDay())) {
            throw ValidationException::withMessages([
                $errorKeyPrefix.'.promotionDate' => __('Promotion date cannot be in the past.'),
            ]);
        }

        if ($employee->joiningDate && $promo->lt($employee->joiningDate->copy()->startOfDay())) {
            throw ValidationException::withMessages([
                $errorKeyPrefix.'.promotionDate' => __('Promotion date cannot be before the joining date.'),
            ]);
        }

        if ($newDesignationId <= 0) {
            throw ValidationException::withMessages([
                $errorKeyPrefix.'.designationId' => __('Please select the new designation.'),
            ]);
        }

        $currentDesignationId = (int) ($employee->designationId ?? 0);
        if ($currentDesignationId > 0 && $newDesignationId === $currentDesignationId) {
            throw ValidationException::withMessages([
                $errorKeyPrefix.'.designationId' => __('The employee already holds this designation.'),
            ]);
        }

        $newDesignation = HrmsDesignation::query()
            ->with(['payScale:id,name'])
            ->whereKey($newDesignationId)
            ->first();

        if (! $newDesignation) {
            throw ValidationException::withMessages([
                $errorKeyPrefix.'.designationId' => __('The selected designation was not found.'),
            ]);
        }

        $typeId = (int) ($employee->employeeTypeId ?? 0);
        if ($typeId > 0 && (int) ($newDesignation->employeeTypeId ?? 0) !== $typeId) {
            throw ValidationException::withMessages([
                $errorKeyPrefix.'.designationId' => __('The new designation must match the employee’s employment type.'),
            ]);
        }

        $payScaleLabel = trim((string) ($newDesignation->payScaleLabel() ?? ''));
        if ($payScaleLabel === '' || ! filled($newDesignation->payScaleId)) {
            throw ValidationException::withMessages([
                $errorKeyPrefix.'.designationId' => __(
                    'The selected designation has no pay scale configured in Settings. Set the designation pay scale before promoting.'
                ),
            ]);
        }

        $employee->loadMissing(['currentPosting', 'charges', 'extensions']);

        $currentPosting = $employee->currentPosting;
        if ($currentPosting?->dateFrom) {
            $postFrom = $currentPosting->dateFrom->copy()->startOfDay();
            // Close date is promotionDate - 1 day; that end must not precede the posting start.
            if ($promo->lte($postFrom)) {
                throw ValidationException::withMessages([
                    $errorKeyPrefix.'.promotionDate' => __(
                        'Promotion date must be after the current posting start date (:start).',
                        ['start' => $postFrom->format('d-m-Y')],
                    ),
                ]);
            }
        }

        $activeCharges = $employee->charges
            ->filter(static fn (HrmsEmployeeCharge $row): bool => $row->isCurrentlyActive());
        foreach ($activeCharges as $charge) {
            if ($charge->startDate && $promo->lte($charge->startDate->copy()->startOfDay())) {
                throw ValidationException::withMessages([
                    $errorKeyPrefix.'.promotionDate' => __(
                        'Promotion date must be after the start of active charge “:charge” (:start).',
                        [
                            'charge' => $charge->chargeTypeLabel(),
                            'start' => $charge->startDate->format('d-m-Y'),
                        ],
                    ),
                ]);
            }
        }

        self::assertCadreVacancy($employee, $newDesignation, $errorKeyPrefix.'.designationId');
        self::assertNoConflictingFuturePosting($employee, $promo->toDateString(), $errorKeyPrefix.'.promotionDate');

        return $newDesignation;
    }

    /**
     * Cadre / sanctioned-strength vacancy for the new designation (hard block).
     * Does not assign an organogram seat — only checks designation strength when configured.
     *
     * @throws ValidationException
     */
    public static function assertCadreVacancy(
        HrmsEmployee $employee,
        HrmsDesignation $newDesignation,
        string $errorKey = 'promotionForm.designationId',
    ): void {
        $designationId = (int) $newDesignation->getKey();
        $employeeTypeId = filled($employee->employeeTypeId) ? (int) $employee->employeeTypeId : null;
        $projectId = filled($employee->projectId) ? (int) $employee->projectId : null;

        $sanctioned = HrmsEmployeeSanctionedStrengthCapacity::sanctionedSeats(
            $designationId,
            $employeeTypeId,
            $projectId,
        );

        // No sanctioned strength configured → do not invent a block (same as create when SS unset).
        if ($sanctioned <= 0) {
            return;
        }

        $excludeId = (int) $employee->getKey();
        $filled = HrmsEmployeeSanctionedStrengthCapacity::filledSeats(
            $designationId,
            $employeeTypeId,
            $excludeId > 0 ? $excludeId : null,
            $projectId,
        );

        if ($filled >= $sanctioned) {
            throw ValidationException::withMessages([
                $errorKey => __(
                    'No vacant seat is available for this designation (sanctioned strength full: :filled / :sanctioned).',
                    ['filled' => $filled, 'sanctioned' => $sanctioned],
                ),
            ]);
        }
    }

    /**
     * Block when a non-current posting starts on/after the promotion date.
     *
     * @throws ValidationException
     */
    public static function assertNoConflictingFuturePosting(
        HrmsEmployee $employee,
        string $promotionDate,
        string $errorKey = 'promotionForm.promotionDate',
    ): void {
        $exists = HrmsEmployeePosting::query()
            ->where('employeeId', (int) $employee->getKey())
            ->where('isCurrent', false)
            ->whereDate('dateFrom', '>=', $promotionDate)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                $errorKey => __(
                    'This employee has a future posting on or after the promotion date. Resolve that posting before promoting.'
                ),
            ]);
        }
    }

    /**
     * Preview payload for the confirmation popup (no DB writes).
     *
     * @return array{
     *     promotionDate: string,
     *     closeDate: string,
     *     oldDesignation: string,
     *     newDesignation: string,
     *     oldPayScale: string,
     *     newPayScale: string,
     *     posting: array{present: bool, start: string, end: string, label: string}|null,
     *     charges: list<array{id: int, label: string, end: string}>,
     *     extension: array{present: bool, from: string, end: string}|null,
     *     note: string
     * }
     *
     * @throws ValidationException
     */
    public static function previewImpact(
        HrmsEmployee $employee,
        string $promotionDate,
        int $newDesignationId,
    ): array {
        $newDesignation = self::assertCanPromote($employee, $promotionDate, $newDesignationId);
        $closeDate = self::closeDateFor($promotionDate);

        $employee->loadMissing([
            'designation.payScale',
            'currentPosting.placeOfPosting',
            'currentPosting.designation',
            'charges.chargeType',
            'extensions',
        ]);

        $oldDesignation = trim((string) ($employee->designation?->name ?? ''));
        $oldPayScale = trim((string) ($employee->resolvedPayScaleGrade() ?? ''));
        $newPayScale = trim((string) ($newDesignation->payScaleLabel() ?? ''));

        $posting = $employee->currentPosting;
        $postingPreview = null;
        if ($posting) {
            $place = trim((string) ($posting->placeOfPosting?->name ?? ''));
            $desig = trim((string) ($posting->designation?->name ?? $oldDesignation));
            $label = $place !== '' ? $place.($desig !== '' ? ' · '.$desig : '') : ($desig !== '' ? $desig : __('Current posting'));
            $postingPreview = [
                'present' => true,
                'start' => $posting->dateFrom?->format('d-m-Y') ?: '—',
                'end' => Carbon::parse($closeDate)->format('d-m-Y'),
                'label' => $label,
            ];
        }

        $charges = $employee->charges
            ->filter(static fn (HrmsEmployeeCharge $row): bool => $row->isCurrentlyActive())
            ->values()
            ->map(static function (HrmsEmployeeCharge $row) use ($closeDate): array {
                return [
                    'id' => (int) $row->getKey(),
                    'label' => $row->chargeTypeLabel(),
                    'end' => Carbon::parse($closeDate)->format('d-m-Y'),
                ];
            })
            ->all();

        $extensionPreview = null;
        $activeExtension = self::activeExtension($employee);
        if ($activeExtension) {
            $extensionPreview = [
                'present' => true,
                'from' => $activeExtension->extensionFrom?->format('d-m-Y') ?: '—',
                'end' => Carbon::parse($closeDate)->format('d-m-Y'),
            ];
        }

        return [
            'promotionDate' => Carbon::parse($promotionDate)->format('d-m-Y'),
            'closeDate' => Carbon::parse($closeDate)->format('d-m-Y'),
            'oldDesignation' => $oldDesignation !== '' ? $oldDesignation : '—',
            'newDesignation' => trim((string) $newDesignation->name) ?: '—',
            'oldPayScale' => $oldPayScale !== '' ? $oldPayScale : '—',
            'newPayScale' => $newPayScale !== '' ? $newPayScale : '—',
            'posting' => $postingPreview,
            'charges' => $charges,
            'extension' => $extensionPreview,
            'note' => __(
                'A new Posting/Transfer will not be created automatically. After promotion, create a new posting separately through Posting/Transfer if required.'
            ),
        ];
    }

    /**
     * @throws ValidationException
     */
    public static function promote(
        HrmsEmployee $employee,
        string $promotionDate,
        int $newDesignationId,
        ?int $performedBy = null,
    ): HrmsEmployeePromotionModel {
        $newDesignation = self::assertCanPromote($employee, $promotionDate, $newDesignationId);
        $closeDate = self::closeDateFor($promotionDate);
        $actorId = $performedBy ?? (Auth::id() ? (int) Auth::id() : null);

        $employee->loadMissing([
            'designation.payScale',
            'currentPosting.placeOfPosting',
            'currentPosting.designation',
            'currentPosting.opsDesignation',
            'charges.chargeType',
            'extensions',
        ]);

        return DB::transaction(function () use (
            $employee,
            $promotionDate,
            $newDesignation,
            $closeDate,
            $actorId,
        ): HrmsEmployeePromotionModel {
            $oldDesignation = $employee->designation;
            $oldDesignationId = filled($employee->designationId) ? (int) $employee->designationId : null;
            $oldDesignationName = trim((string) ($oldDesignation?->name ?? '')) ?: null;
            $oldPayScaleId = filled($oldDesignation?->payScaleId) ? (int) $oldDesignation->payScaleId : null;
            $oldPayScaleName = trim((string) ($employee->resolvedPayScaleGrade() ?? '')) ?: null;

            $newPayScaleId = filled($newDesignation->payScaleId) ? (int) $newDesignation->payScaleId : null;
            $newPayScaleName = trim((string) ($newDesignation->payScaleLabel() ?? '')) ?: null;
            $newDesignationName = trim((string) $newDesignation->name) ?: null;

            $closedPostingId = null;
            $closedPostingSnapshot = null;
            $currentPosting = $employee->currentPosting;
            if ($currentPosting instanceof HrmsEmployeePosting) {
                $closedPostingId = (int) $currentPosting->getKey();
                $closedPostingSnapshot = self::postingSnapshot($currentPosting, $closeDate);
                self::closePosting($currentPosting, $closeDate);
            }

            $closedChargesSnapshot = [];
            $activeCharges = $employee->charges
                ->filter(static fn (HrmsEmployeeCharge $row): bool => $row->isCurrentlyActive())
                ->values();
            foreach ($activeCharges as $charge) {
                $closedChargesSnapshot[] = self::chargeSnapshot($charge, $closeDate);
                self::closeCharge($charge, $closeDate);
            }

            $closedExtensionId = null;
            $closedExtensionSnapshot = null;
            $activeExtension = self::activeExtension($employee);
            if ($activeExtension) {
                $closedExtensionId = (int) $activeExtension->getKey();
                $closedExtensionSnapshot = self::extensionSnapshot($activeExtension, $closeDate);
                self::closeExtension($activeExtension, $closeDate);
            }

            // Designation change without a new Posting/Transfer: free organogram primary
            // placement so old seats are not held under the previous posting arrangement.
            $employee->designationId = (int) $newDesignation->getKey();
            $employee->orgHeadId = null;
            $employee->orgRegionalOfficeId = null;
            $employee->orgSubOfficeId = null;
            $employee->orgWingId = null;
            $employee->directorId = null;
            $employee->deputyDirectorId = null;
            $employee->assistantDirectorId = null;

            $previousSkip = HrmsEmployee::$skipDesignationPlacementValidation;
            HrmsEmployee::$skipDesignationPlacementValidation = true;
            try {
                $employee->save();
            } finally {
                HrmsEmployee::$skipDesignationPlacementValidation = $previousSkip;
            }

            /** @var HrmsEmployeePromotionModel $history */
            $history = HrmsEmployeePromotionModel::query()->create([
                'employeeId' => (int) $employee->getKey(),
                'promotionDate' => $promotionDate,
                'oldDesignationId' => $oldDesignationId,
                'newDesignationId' => (int) $newDesignation->getKey(),
                'oldDesignationName' => $oldDesignationName,
                'newDesignationName' => $newDesignationName,
                'oldPayScaleId' => $oldPayScaleId,
                'newPayScaleId' => $newPayScaleId,
                'oldPayScaleName' => $oldPayScaleName,
                'newPayScaleName' => $newPayScaleName,
                'closedPostingId' => $closedPostingId,
                'closedPostingSnapshot' => $closedPostingSnapshot,
                'closedChargesSnapshot' => $closedChargesSnapshot !== [] ? $closedChargesSnapshot : null,
                'closedExtensionId' => $closedExtensionId,
                'closedExtensionSnapshot' => $closedExtensionSnapshot,
                'performedBy' => $actorId,
                'performedAt' => now(),
            ]);

            return $history;
        });
    }

    public static function activeExtension(HrmsEmployee $employee): ?HrmsEmployeeExtension
    {
        $today = Carbon::today()->startOfDay();

        $rows = $employee->relationLoaded('extensions')
            ? $employee->extensions
            : $employee->extensions()->get();

        return $rows
            ->filter(static function (HrmsEmployeeExtension $row) use ($today): bool {
                if (! $row->isExtensionRecord()) {
                    return false;
                }
                if (! filled($row->extensionTo)) {
                    return true;
                }

                return $row->extensionTo->copy()->startOfDay()->gte($today);
            })
            ->sortByDesc(static fn (HrmsEmployeeExtension $row): string => $row->extensionTo?->toDateString() ?? '')
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    private static function postingSnapshot(HrmsEmployeePosting $posting, string $closeDate): array
    {
        return [
            'id' => (int) $posting->getKey(),
            'dateFrom' => $posting->dateFrom?->toDateString(),
            'dateTo' => $closeDate,
            'previousDateTo' => $posting->dateTo?->toDateString(),
            'designationId' => $posting->designationId,
            'designationName' => $posting->designation?->name,
            'placeOfPostingId' => $posting->placeOfPostingId,
            'placeOfPostingName' => $posting->placeOfPosting?->name,
            'opsEnabled' => (bool) $posting->opsEnabled,
            'opsDesignationId' => $posting->opsDesignationId,
            'opsDesignationName' => $posting->opsDesignation?->name,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function chargeSnapshot(HrmsEmployeeCharge $charge, string $closeDate): array
    {
        return [
            'id' => (int) $charge->getKey(),
            'chargeType' => $charge->chargeTypeLabel(),
            'designationId' => $charge->designationId,
            'startDate' => $charge->startDate?->toDateString(),
            'endDate' => $closeDate,
            'previousEndDate' => $charge->endDate?->toDateString(),
            'previousStatus' => $charge->status,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function extensionSnapshot(HrmsEmployeeExtension $extension, string $closeDate): array
    {
        return [
            'id' => (int) $extension->getKey(),
            'extensionFrom' => $extension->extensionFrom?->toDateString(),
            'extensionTo' => $closeDate,
            'previousExtensionTo' => $extension->extensionTo?->toDateString(),
            'extensionMonths' => $extension->extensionMonths,
            'status' => $extension->status,
        ];
    }

    private static function closePosting(HrmsEmployeePosting $posting, string $closeDate): void
    {
        $existingTo = $posting->dateTo?->toDateString();
        if ($existingTo === null || Carbon::parse($existingTo)->gt(Carbon::parse($closeDate))) {
            $posting->dateTo = $closeDate;
        }

        $posting->isCurrent = false;
        // Clear OPS / look-after linked to the ended posting.
        $posting->opsEnabled = false;
        $posting->opsDesignationId = null;
        $posting->save();
    }

    private static function closeCharge(HrmsEmployeeCharge $charge, string $closeDate): void
    {
        $existingTo = $charge->endDate?->toDateString();
        if ($existingTo === null || Carbon::parse($existingTo)->gt(Carbon::parse($closeDate))) {
            $charge->endDate = $closeDate;
        }

        $charge->status = HrmsEmployeeCharge::STATUS_COMPLETED;
        $charge->save();
    }

    private static function closeExtension(HrmsEmployeeExtension $extension, string $closeDate): void
    {
        $existingTo = $extension->extensionTo?->toDateString();
        if ($existingTo === null || Carbon::parse($existingTo)->gt(Carbon::parse($closeDate))) {
            $extension->extensionTo = $closeDate;
        }

        if (filled($extension->status)) {
            $extension->status = 'completed';
        }

        $extension->save();
    }
}

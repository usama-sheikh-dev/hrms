<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsDeputationOut;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeCharge;
use App\Models\HrmsEmployeeDeathCase;
use App\Models\HrmsEmployeeDisciplinaryAction;
use App\Models\HrmsEmployeeHouseRequisition;
use App\Models\HrmsEmployeeMedicalReimbursement;
use App\Models\HrmsEmployeePosting;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Column definitions and latest-record summaries for Employee Records module lists.
 */
final class HrmsEmployeeRecordsTable
{
    /**
     * Shared identity columns. Posting uses a slim set (posting fields cover the rest).
     *
     * @return list<array{key: string, label: string}>
     */
    public static function sharedColumns(?string $module = null): array
    {
        $identity = [
            ['key' => 'name', 'label' => __('Name')],
            ['key' => 'empNumber', 'label' => __('File Number')],
            ['key' => 'email', 'label' => __('Email')],
        ];

        if ($module === 'posting') {
            return $identity;
        }

        return [
            ...$identity,
            ['key' => 'designation', 'label' => __('Designation')],
            ['key' => 'payScale', 'label' => __('Pay Scale')],
            ['key' => 'employeeType', 'label' => __('Employment Type')],
            ['key' => 'wing', 'label' => __('Wing')],
            ['key' => 'office', 'label' => __('Office')],
            ['key' => 'status', 'label' => __('Status')],
        ];
    }

    /**
     * @return list<array{key: string, label: string}>
     */
    public static function moduleColumns(string $module): array
    {
        return match ($module) {
            'posting' => [
                ['key' => 'postingCurrent', 'label' => __('Current')],
                ['key' => 'postingPlace', 'label' => __('Place of Posting')],
                ['key' => 'postingDesignation', 'label' => __('Posting Designation')],
                ['key' => 'postingPayScale', 'label' => __('Pay Scale')],
                ['key' => 'postingType', 'label' => __('Posting Emp. Type')],
                ['key' => 'postingOps', 'label' => __('OPS')],
                ['key' => 'postingOpsDesig', 'label' => __('OPS Designation')],
                ['key' => 'postingRegional', 'label' => __('Regional Office')],
                ['key' => 'postingSub', 'label' => __('Sub Office')],
                ['key' => 'postingFrom', 'label' => __('Date From')],
                ['key' => 'postingTo', 'label' => __('Date To')],
                ['key' => 'postingDuration', 'label' => __('Duration')],
            ],
            'deputation' => [
                ['key' => 'depDept', 'label' => __('Borrowing Department')],
                ['key' => 'depDesignation', 'label' => __('Deputation Designation')],
                ['key' => 'depPayScale', 'label' => __('Deputation Pay Scale')],
                ['key' => 'depPeriod', 'label' => __('Period')],
                ['key' => 'depStart', 'label' => __('Start Date')],
                ['key' => 'depEnd', 'label' => __('End Date')],
                ['key' => 'depStatus', 'label' => __('Deputation Status')],
                ['key' => 'depCount', 'label' => __('Records')],
            ],
            'disciplinary' => [
                ['key' => 'discType', 'label' => __('Penalty Type')],
                ['key' => 'discPenalty', 'label' => __('Penalty')],
                ['key' => 'discActionType', 'label' => __('Action Type')],
                ['key' => 'discDate', 'label' => __('Action Date')],
                ['key' => 'discAuthority', 'label' => __('Authority')],
                ['key' => 'discRemarks', 'label' => __('Remarks')],
                ['key' => 'discCount', 'label' => __('Cases')],
            ],
            'medical_reimbursement' => [
                ['key' => 'medAmount', 'label' => __('Latest Amount')],
                ['key' => 'medLetterDate', 'label' => __('Date of Letter')],
                ['key' => 'medNature', 'label' => __('Nature of Treatment')],
                ['key' => 'medCount', 'label' => __('Claims')],
                ['key' => 'medTotal', 'label' => __('Total Amount')],
            ],
            'house_requisition' => [
                ['key' => 'houseType', 'label' => __('Accommodation Type')],
                ['key' => 'houseHiringType', 'label' => __('Hiring Type')],
                ['key' => 'houseRemaining', 'label' => __('Remaining Period')],
                ['key' => 'houseAllottedBy', 'label' => __('Allotted By')],
                ['key' => 'houseAddress', 'label' => __('Address')],
                ['key' => 'houseRent', 'label' => __('Rent / Hiring Rate')],
                ['key' => 'housePaidFrom', 'label' => __('Paid From')],
                ['key' => 'housePaidTo', 'label' => __('Paid To')],
                ['key' => 'houseOwner', 'label' => __('Owner')],
                ['key' => 'houseLeaseYears', 'label' => __('Lease Period')],
                ['key' => 'houseLeaseStart', 'label' => __('Lease Start')],
                ['key' => 'houseLeaseEnd', 'label' => __('Lease End')],
                ['key' => 'houseAmountPaid', 'label' => __('Amount Paid')],
                ['key' => 'houseCount', 'label' => __('Records')],
            ],
            'death_case' => [
                ['key' => 'deathDate', 'label' => __('Date of Death')],
                ['key' => 'deathPlace', 'label' => __('Place of Death')],
                ['key' => 'deathCause', 'label' => __('Cause')],
                ['key' => 'deathCert', 'label' => __('Certificate No.')],
                ['key' => 'deathIntimation', 'label' => __('Intimation Date')],
                ['key' => 'deathRef', 'label' => __('Case Reference')],
                ['key' => 'deathRemarks', 'label' => __('Remarks')],
                ['key' => 'deathDoc', 'label' => __('Document')],
            ],
            'charges' => [
                ['key' => 'chargeType', 'label' => __('Charge Type')],
                ['key' => 'chargeDesignation', 'label' => __('Charge Designation')],
                ['key' => 'chargeScope', 'label' => __('Office Scope')],
                ['key' => 'chargePlace', 'label' => __('Place of Posting')],
                ['key' => 'chargeWing', 'label' => __('Charge Wing')],
                ['key' => 'chargeStart', 'label' => __('Start Date')],
                ['key' => 'chargeEnd', 'label' => __('End Date')],
                ['key' => 'chargeDuration', 'label' => __('Duration')],
                ['key' => 'chargeStatus', 'label' => __('Charge Status')],
                ['key' => 'chargeCount', 'label' => __('Charges')],
                ['key' => 'chargeActiveCount', 'label' => __('Active')],
            ],
            default => [],
        };
    }

    /**
     * Relations for Eloquent with() on the employee query.
     *
     * @return array<int|string, string|\Closure>
     */
    public static function withRelations(string $module): array
    {
        $with = [
            'orgWing.department',
            'designation.payScale',
            'employeeType',
            'orgRegionalOffice',
            'orgSubOffice',
        ];

        switch ($module) {
            case 'posting':
                // Slim identity columns + one posting row — skip full history / unused employee org.
                $postingWith = [
                    'placeOfPosting',
                    'designation.payScale',
                    'opsDesignation',
                    'employeeType',
                    'orgRegionalOffice',
                    'orgSubOffice',
                ];
                $with = [
                    'currentPosting' => static fn (Relation $q) => $q->with($postingWith),
                    'latestPosting' => static fn (Relation $q) => $q->with($postingWith),
                ];
                break;
            case 'deputation':
                $with['deputationOuts'] = static function (Relation $q): void {
                    $q->orderByDesc('startDate')->orderByDesc('id');
                };
                break;
            case 'disciplinary':
                $with['disciplinaryActions'] = static function (Relation $q): void {
                    $q->with(['penaltyType', 'penalty'])
                        ->orderByDesc('actionDate')
                        ->orderByDesc('id');
                };
                break;
            case 'medical_reimbursement':
                $with['medicalReimbursements'] = static function (Relation $q): void {
                    $q->orderByDesc('dateOfLatter')->orderByDesc('id');
                };
                break;
            case 'house_requisition':
                $with['houseRequisitions'] = static function (Relation $q): void {
                    $q->orderByDesc('createdAt')->orderByDesc('id');
                };
                break;
            case 'death_case':
                $with['deathCases'] = static function (Relation $q): void {
                    $q->with('deathCause')->orderByDesc('dateOfDeath')->orderByDesc('id');
                };
                break;
            case 'charges':
                $with['charges'] = static function (Relation $q): void {
                    $q->with([
                        'chargeType',
                        'designation',
                        'placeOfPosting',
                        'orgWing.department',
                        'orgRegionalOffice',
                        'orgSubOffice',
                    ])
                        ->orderByDesc('startDate')
                        ->orderByDesc('id');
                };
                break;
        }

        return $with;
    }

    /**
     * @return array<string, string>
     */
    public static function sharedValues(HrmsEmployee $employee): array
    {
        $wing = trim((string) ($employee->orgWing?->department?->name ?? $employee->orgWing?->name ?? ''));

        return [
            'name' => (string) ($employee->full_name ?: $employee->fullName ?: '—'),
            'employeeCode' => filled($employee->employeeCode) ? (string) $employee->employeeCode : '',
            'empNumber' => filled($employee->empNumber) ? (string) $employee->empNumber : '—',
            'email' => filled($employee->email) ? (string) $employee->email : '—',
            'designation' => $employee->designation
                ? HrmsNavttcRoleLevels::designationDisplayName($employee->designation, $employee)
                : '—',
            'payScale' => (string) ($employee->designation?->payScale?->name
                ?? $employee->designation?->payScaleLabel()
                ?? '—'),
            'employeeType' => (string) ($employee->employeeType?->name ?? '—'),
            'employeeTypeCode' => (string) ($employee->employeeType?->code ?? ''),
            'wing' => $wing !== '' ? $wing : '—',
            'office' => self::employeeOfficeLabel($employee),
            'status' => $employee->isCurrentlyActive() ? __('Active') : __('Inactive'),
            'statusActive' => $employee->isCurrentlyActive() ? '1' : '0',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function moduleValues(string $module, HrmsEmployee $employee): array
    {
        return match ($module) {
            'posting' => self::postingValues($employee),
            'deputation' => self::deputationValues($employee),
            'disciplinary' => self::disciplinaryValues($employee),
            'medical_reimbursement' => self::medicalValues($employee),
            'house_requisition' => self::houseValues($employee),
            'death_case' => self::deathValues($employee),
            'charges' => self::chargeValues($employee),
            default => [],
        };
    }

    public static function employeeOfficeLabel(HrmsEmployee $employee): string
    {
        if (filled($employee->orgSubOfficeId)) {
            $name = trim((string) ($employee->orgSubOffice?->name ?? ''));

            return $name !== '' ? __('Sub Office').': '.$name : __('Sub Office');
        }

        if (filled($employee->orgRegionalOfficeId)) {
            $name = trim((string) ($employee->orgRegionalOffice?->name ?? ''));

            return $name !== '' ? __('Regional Office').': '.$name : __('Regional Office');
        }

        return __('Head Office');
    }

    /**
     * @return array<string, string>
     */
    private static function postingValues(HrmsEmployee $employee): array
    {
        /** @var HrmsEmployeePosting|null $row */
        $row = $employee->currentPosting ?? $employee->latestPosting;

        if (! $row) {
            return self::emptyKeys([
                'postingCurrent', 'postingPlace', 'postingDesignation', 'postingPayScale',
                'postingType', 'postingTypeCode',
                'postingRegional', 'postingSub', 'postingWing', 'postingFrom', 'postingTo',
                'postingDuration', 'postingOps', 'postingOpsDesig', 'postingRemarks', 'postingCount',
            ]);
        }

        return [
            'postingCurrent' => $row->isCurrent ? __('Yes') : __('No'),
            'postingPlace' => (string) ($row->placeOfPosting?->name ?? '—'),
            'postingDesignation' => $row->designation
                ? HrmsNavttcRoleLevels::designationDisplayName($row->designation)
                : '—',
            'postingPayScale' => (string) ($row->designation?->payScale?->name
                ?? $row->designation?->payScaleLabel()
                ?? '—'),
            'postingType' => (string) ($row->employeeType?->name ?? '—'),
            'postingTypeCode' => (string) ($row->employeeType?->code ?? ''),
            'postingRegional' => (string) ($row->orgRegionalOffice?->name ?? '—'),
            'postingSub' => (string) ($row->orgSubOffice?->name ?? '—'),
            'postingWing' => '—',
            'postingFrom' => self::fmtDate($row->dateFrom),
            'postingTo' => self::fmtDate($row->dateTo),
            'postingDuration' => filled($row->duration) ? (string) $row->duration : '—',
            'postingOps' => $row->opsEnabled ? __('Yes') : __('No'),
            'postingOpsDesig' => $row->opsDesignation
                ? HrmsNavttcRoleLevels::designationDisplayName($row->opsDesignation)
                : '—',
            'postingRemarks' => filled($row->remarks) ? (string) $row->remarks : '—',
            'postingCount' => '',
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function deputationValues(HrmsEmployee $employee): array
    {
        /** @var HrmsDeputationOut|null $row */
        $row = $employee->relationLoaded('deputationOuts') ? $employee->deputationOuts->first() : null;
        $count = (int) ($employee->deputation_outs_count
            ?? ($employee->relationLoaded('deputationOuts') ? $employee->deputationOuts->count() : 0));

        if (! $row) {
            return self::emptyKeys([
                'depDept', 'depDesignation', 'depPayScale', 'depPeriod',
                'depStart', 'depEnd', 'depStatus', 'depCount',
            ], ['depCount' => (string) $count]);
        }

        $years = (int) ($row->deputationPeriodYears ?? 0);
        $period = $years > 0
            ? ($years === 1 ? __('1 Year') : __(':count Years', ['count' => $years]))
            : '—';
        $statusKey = (string) ($row->status ?? '');
        $statusLabel = HrmsDeputationOut::statusOptions()[$statusKey] ?? ($statusKey !== '' ? $statusKey : '—');

        return [
            'depDept' => filled($row->borrowingDepartment) ? (string) $row->borrowingDepartment : '—',
            'depDesignation' => filled($row->designation) ? (string) $row->designation : '—',
            'depPayScale' => filled($row->payScale) ? (string) $row->payScale : '—',
            'depPeriod' => $period,
            'depStart' => self::fmtDate($row->startDate),
            'depEnd' => self::fmtDate($row->endDate),
            'depStatus' => (string) $statusLabel,
            'depCount' => (string) $count,
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function disciplinaryValues(HrmsEmployee $employee): array
    {
        /** @var HrmsEmployeeDisciplinaryAction|null $row */
        $row = $employee->relationLoaded('disciplinaryActions')
            ? $employee->disciplinaryActions->first()
            : null;
        $count = (int) ($employee->disciplinary_actions_count
            ?? ($employee->relationLoaded('disciplinaryActions') ? $employee->disciplinaryActions->count() : 0));

        if (! $row) {
            return self::emptyKeys([
                'discType', 'discPenalty', 'discActionType', 'discDate',
                'discAuthority', 'discRemarks', 'discCount',
            ], ['discCount' => (string) $count]);
        }

        return [
            'discType' => $row->typeDisplayName(),
            'discPenalty' => $row->penaltyDisplayName(),
            'discActionType' => filled($row->actionType) ? (string) $row->actionType : '—',
            'discDate' => self::fmtDate($row->actionDate),
            'discAuthority' => filled($row->authority) ? (string) $row->authority : '—',
            'discRemarks' => filled($row->remarks) ? (string) $row->remarks : '—',
            'discCount' => (string) $count,
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function medicalValues(HrmsEmployee $employee): array
    {
        /** @var HrmsEmployeeMedicalReimbursement|null $row */
        $row = $employee->relationLoaded('medicalReimbursements')
            ? $employee->medicalReimbursements->first()
            : null;
        $count = (int) ($employee->medical_reimbursements_count
            ?? ($employee->relationLoaded('medicalReimbursements') ? $employee->medicalReimbursements->count() : 0));
        $total = $employee->medical_reimbursements_sum_reimbursement_amount
            ?? ($employee->relationLoaded('medicalReimbursements')
                ? $employee->medicalReimbursements->sum('reimbursementAmount')
                : null);

        if (! $row) {
            return self::emptyKeys([
                'medAmount', 'medLetterDate', 'medNature', 'medCount', 'medTotal',
            ], [
                'medCount' => (string) $count,
                'medTotal' => self::fmtMoney($total),
            ]);
        }

        return [
            'medAmount' => self::fmtMoney($row->reimbursementAmount),
            'medLetterDate' => self::fmtDate($row->dateOfLatter),
            'medNature' => filled($row->natureOfTreatment) ? (string) $row->natureOfTreatment : '—',
            'medCount' => (string) $count,
            'medTotal' => self::fmtMoney($total),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function houseValues(HrmsEmployee $employee): array
    {
        /** @var HrmsEmployeeHouseRequisition|null $row */
        $row = $employee->relationLoaded('houseRequisitions')
            ? $employee->houseRequisitions->first()
            : null;
        $count = (int) ($employee->house_requisitions_count
            ?? ($employee->relationLoaded('houseRequisitions') ? $employee->houseRequisitions->count() : 0));

        if (! $row) {
            return self::emptyKeys([
                'houseType', 'houseHiringType', 'houseRemaining', 'houseAllottedBy', 'houseAddress',
                'houseRent', 'housePaidFrom', 'housePaidTo', 'houseOwner', 'houseLeaseYears',
                'houseLeaseStart', 'houseLeaseEnd', 'houseAmountPaid', 'houseCount',
            ], ['houseCount' => (string) $count]);
        }

        $isGov = HrmsHouseRequisitionOptions::isGovernmentOwned($row->typeOfAccommodation);
        $address = $isGov
            ? (string) ($row->allottedAccommodationAddress ?? '')
            : (string) ($row->hiredHouseAddress ?? '');
        $rent = $isGov ? $row->standardRentRatePerMonth : $row->hiringRate;
        $paidFrom = $isGov ? $row->paidFromDate : $row->hiringPaidFromDate;
        $paidTo = $isGov ? $row->paidToDate : $row->hiringPaidToDate;

        return [
            'houseType' => HrmsHouseRequisitionOptions::accommodationLabel($row->typeOfAccommodation),
            'houseHiringType' => HrmsHouseRequisitionOptions::hiringTypeLabel($row->hiringType),
            'houseRemaining' => filled($row->remainingPeriodOfDeputationService)
                ? (string) $row->remainingPeriodOfDeputationService
                : '—',
            'houseAllottedBy' => HrmsHouseRequisitionOptions::allottedByLabel($row->accommodationAllottedBy),
            'houseAddress' => $address !== '' ? $address : '—',
            'houseRent' => self::fmtMoney($rent),
            'housePaidFrom' => self::fmtDate($paidFrom),
            'housePaidTo' => self::fmtDate($paidTo),
            'houseOwner' => filled($row->nameOfOwner) ? (string) $row->nameOfOwner : '—',
            'houseLeaseYears' => filled($row->periodOfLeaseAgreementYears)
                ? (string) $row->periodOfLeaseAgreementYears
                : '—',
            'houseLeaseStart' => self::fmtDate($row->startDateOfLeaseAgreement),
            'houseLeaseEnd' => self::fmtDate($row->endDateOfLeaseAgreement),
            'houseAmountPaid' => self::fmtMoney($row->amountPaidForThePeriod),
            'houseCount' => (string) $count,
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function deathValues(HrmsEmployee $employee): array
    {
        /** @var HrmsEmployeeDeathCase|null $row */
        $row = $employee->relationLoaded('deathCases') ? $employee->deathCases->first() : null;

        if (! $row) {
            return self::emptyKeys([
                'deathDate', 'deathPlace', 'deathCause', 'deathCert',
                'deathIntimation', 'deathRef', 'deathRemarks', 'deathDoc',
            ]);
        }

        return [
            'deathDate' => self::fmtDate($row->dateOfDeath),
            'deathPlace' => filled($row->placeOfDeath) ? (string) $row->placeOfDeath : '—',
            'deathCause' => filled($row->deathCause?->name)
                ? (string) $row->deathCause->name
                : HrmsDeathCaseOptions::causeLabel($row->deathCauseId),
            'deathCert' => filled($row->deathCertificateNo) ? (string) $row->deathCertificateNo : '—',
            'deathIntimation' => self::fmtDate($row->intimationDate),
            'deathRef' => filled($row->caseReference) ? (string) $row->caseReference : '—',
            'deathRemarks' => filled($row->remarks) ? (string) $row->remarks : '—',
            'deathDoc' => filled($row->documentPath) ? __('Yes') : __('No'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function chargeValues(HrmsEmployee $employee): array
    {
        $rows = $employee->relationLoaded('charges') ? $employee->charges : collect();
        /** @var HrmsEmployeeCharge|null $row */
        $row = $rows->first(fn (HrmsEmployeeCharge $c): bool => $c->isCurrentlyActive())
            ?? $rows->first();
        $count = (int) ($employee->charges_count ?? $rows->count());
        $activeCount = (int) ($employee->charges_active_count
            ?? $rows->filter(fn (HrmsEmployeeCharge $c): bool => $c->isCurrentlyActive())->count());

        if (! $row) {
            return self::emptyKeys([
                'chargeType', 'chargeDesignation', 'chargeScope', 'chargePlace', 'chargeWing',
                'chargeStart', 'chargeEnd', 'chargeDuration', 'chargeStatus',
                'chargeCount', 'chargeActiveCount',
            ], [
                'chargeCount' => (string) $count,
                'chargeActiveCount' => (string) $activeCount,
            ]);
        }

        $wing = trim((string) ($row->orgWing?->department?->name ?? $row->orgWing?->name ?? ''));

        return [
            'chargeType' => $row->chargeTypeLabel(),
            'chargeDesignation' => $row->designation
                ? HrmsNavttcRoleLevels::designationDisplayName($row->designation)
                : '—',
            'chargeScope' => filled($row->officeScope)
                ? (string) (HrmsOfficeScope::label((string) $row->officeScope) ?: $row->officeScope)
                : '—',
            'chargePlace' => (string) ($row->placeOfPosting?->name ?? '—'),
            'chargeWing' => $wing !== '' ? $wing : '—',
            'chargeStart' => self::fmtDate($row->startDate),
            'chargeEnd' => self::fmtDate($row->endDate),
            'chargeDuration' => $row->durationLabel() ?: '—',
            'chargeStatus' => filled($row->status) ? ucfirst((string) $row->status) : '—',
            'chargeCount' => (string) $count,
            'chargeActiveCount' => (string) $activeCount,
        ];
    }

    /**
     * @param  list<string>  $keys
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private static function emptyKeys(array $keys, array $overrides = []): array
    {
        $out = [];
        foreach ($keys as $key) {
            $out[$key] = $overrides[$key] ?? '—';
        }

        return $out;
    }

    private static function fmtDate(mixed $value): string
    {
        if ($value instanceof CarbonInterface) {
            return $value->format('d-m-Y');
        }

        if (is_string($value) && trim($value) !== '') {
            try {
                return \Carbon\Carbon::parse($value)->format('d-m-Y');
            } catch (\Throwable) {
                return $value;
            }
        }

        return '—';
    }

    private static function fmtMoney(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return number_format((float) $value, 2);
    }
}

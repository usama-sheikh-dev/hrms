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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Column definitions and latest-record summaries for Employee Records module lists.
 */
final class HrmsEmployeeRecordsTable
{
    /**
     * Shared identity columns. Posting / Deputation use a slim set (module fields cover the rest).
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

        if (in_array($module, ['posting', 'deputation'], true)) {
            return $identity;
        }

        // Slim modules: Employment Type immediately after Email; no Wing / Office.
        if (in_array($module, ['disciplinary', 'medical_reimbursement', 'house_requisition', 'death_case'], true)) {
            return [
                ...$identity,
                ['key' => 'employeeType', 'label' => __('Employment Type')],
                ['key' => 'designation', 'label' => __('Designation')],
                ['key' => 'payScale', 'label' => __('Pay Scale')],
                ['key' => 'status', 'label' => __('Status')],
            ];
        }

        // Charges: Employment Type after Email; no Wing.
        if ($module === 'charges') {
            return [
                ...$identity,
                ['key' => 'employeeType', 'label' => __('Employment Type')],
                ['key' => 'designation', 'label' => __('Designation')],
                ['key' => 'payScale', 'label' => __('Pay Scale')],
                ['key' => 'office', 'label' => __('Office')],
                ['key' => 'status', 'label' => __('Status')],
            ];
        }

        return [
            ...$identity,
            ['key' => 'employeeType', 'label' => __('Employment Type')],
            ['key' => 'designation', 'label' => __('Designation')],
            ['key' => 'payScale', 'label' => __('Pay Scale')],
            ['key' => 'wing', 'label' => __('Wing')],
            ['key' => 'office', 'label' => __('Office')],
            ['key' => 'status', 'label' => __('Status')],
        ];
    }

    /**
     * Shared columns for PDF / Excel / print (Employee ID as its own column).
     *
     * @return list<array{key: string, label: string}>
     */
    public static function exportSharedColumns(?string $module = null): array
    {
        $cols = [];
        foreach (self::sharedColumns($module) as $col) {
            $cols[] = $col;
            if ($col['key'] === 'name') {
                $cols[] = ['key' => 'bioEmpId', 'label' => __('Employee ID')];
            }
        }

        return $cols;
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
            ],
            'disciplinary' => [
                ['key' => 'discType', 'label' => __('Penalty Type')],
                ['key' => 'discPenalty', 'label' => __('Penalty')],
                ['key' => 'discActionType', 'label' => __('Action Type')],
                ['key' => 'discDate', 'label' => __('Action Date')],
                ['key' => 'discAuthority', 'label' => __('Authority')],
            ],
            'medical_reimbursement' => [
                ['key' => 'medAmount', 'label' => __('Latest Amount')],
                ['key' => 'medLetterDate', 'label' => __('Date of Letter')],
                ['key' => 'medNature', 'label' => __('Nature of Treatment')],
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
            ],
            'death_case' => [
                ['key' => 'deathDate', 'label' => __('Date of Death')],
                ['key' => 'deathPlace', 'label' => __('Place of Death')],
                ['key' => 'deathCause', 'label' => __('Cause')],
                ['key' => 'deathCert', 'label' => __('Certificate No.')],
                ['key' => 'deathIntimation', 'label' => __('Intimation Date')],
                ['key' => 'deathRef', 'label' => __('Case Reference')],
                ['key' => 'deathDoc', 'label' => __('Document')],
            ],
            'charges' => [
                ['key' => 'chargeType', 'label' => __('Charge Type')],
                ['key' => 'chargeDesignation', 'label' => __('Charge Designation')],
                ['key' => 'chargeScope', 'label' => __('Office Scope')],
                ['key' => 'chargePlace', 'label' => __('Place of Posting')],
                ['key' => 'chargeStart', 'label' => __('Start Date')],
                ['key' => 'chargeEnd', 'label' => __('End Date')],
                ['key' => 'chargeDuration', 'label' => __('Duration')],
                ['key' => 'chargeStatus', 'label' => __('Charge Status')],
                ['key' => 'chargeCount', 'label' => __('Charges')],
            ],
            default => [],
        };
    }

    /**
     * Eloquent model class for one module-record list row.
     *
     * @return class-string<Model>|null
     */
    public static function recordModelClass(string $module): ?string
    {
        return match ($module) {
            'posting' => HrmsEmployeePosting::class,
            'deputation' => HrmsDeputationOut::class,
            'disciplinary' => HrmsEmployeeDisciplinaryAction::class,
            'medical_reimbursement' => HrmsEmployeeMedicalReimbursement::class,
            'house_requisition' => HrmsEmployeeHouseRequisition::class,
            'death_case' => HrmsEmployeeDeathCase::class,
            'charges' => HrmsEmployeeCharge::class,
            default => null,
        };
    }

    /**
     * Employee relations needed for shared identity columns on record-centric lists.
     *
     * @return list<string>
     */
    public static function employeeEagerLoadsForList(string $module): array
    {
        if (in_array($module, ['posting', 'deputation'], true)) {
            return ['employeeType', 'designation.payScale'];
        }

        return [
            'orgWing.department',
            'designation.payScale',
            'employeeType',
            'orgRegionalOffice',
            'orgSubOffice',
        ];
    }

    /**
     * Eager loads on the module record query (plus employee.*).
     *
     * @return array<int|string, string|\Closure>
     */
    public static function recordEagerLoads(string $module): array
    {
        $employeeWith = self::employeeEagerLoadsForList($module);

        $with = [
            'employee' => static function (Relation $q) use ($employeeWith): void {
                $q->with($employeeWith);
            },
        ];

        return match ($module) {
            'posting' => array_merge($with, [
                'placeOfPosting',
                'designation.payScale',
                'opsDesignation',
                'employeeType',
                'orgRegionalOffice',
                'orgSubOffice',
            ]),
            'disciplinary' => array_merge($with, ['penaltyType', 'penalty']),
            'death_case' => array_merge($with, ['deathCause']),
            'charges' => array_merge($with, [
                'chargeType',
                'designation',
                'placeOfPosting',
                'orgWing.department',
                'orgRegionalOffice',
                'orgSubOffice',
            ]),
            default => $with,
        };
    }

    /**
     * Default newest-first ordering for module-record lists.
     *
     * @param  Builder<Model>  $query
     */
    public static function applyDefaultRecordOrdering(Builder $query, string $module): void
    {
        match ($module) {
            'posting' => $query->orderByDesc('dateFrom')->orderByDesc('id'),
            'deputation' => $query->orderByDesc('startDate')->orderByDesc('id'),
            'disciplinary' => $query->orderByDesc('actionDate')->orderByDesc('id'),
            'medical_reimbursement' => $query->orderByDesc('dateOfLatter')->orderByDesc('id'),
            'house_requisition' => $query->orderByDesc('createdAt')->orderByDesc('id'),
            'death_case' => $query->orderByDesc('dateOfDeath')->orderByDesc('id'),
            'charges' => $query->orderByDesc('startDate')->orderByDesc('id'),
            default => $query->orderByDesc('id'),
        };
    }

    /**
     * Module column values for a specific record (one list row).
     *
     * @return array<string, string>
     */
    public static function valuesForRecord(string $module, Model $record): array
    {
        return match ($module) {
            'posting' => $record instanceof HrmsEmployeePosting
                ? self::postingValuesFromRecord($record)
                : [],
            'deputation' => $record instanceof HrmsDeputationOut
                ? self::deputationValuesFromRecord($record)
                : [],
            'disciplinary' => $record instanceof HrmsEmployeeDisciplinaryAction
                ? self::disciplinaryValuesFromRecord($record)
                : [],
            'medical_reimbursement' => $record instanceof HrmsEmployeeMedicalReimbursement
                ? self::medicalValuesFromRecord($record)
                : [],
            'house_requisition' => $record instanceof HrmsEmployeeHouseRequisition
                ? self::houseValuesFromRecord($record)
                : [],
            'death_case' => $record instanceof HrmsEmployeeDeathCase
                ? self::deathValuesFromRecord($record)
                : [],
            'charges' => $record instanceof HrmsEmployeeCharge
                ? self::chargeValuesFromRecord($record)
                : [],
            default => [],
        };
    }

    /**
     * Relations for Eloquent with() on the legacy employee query.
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
                $with = [
                    'deputationOuts' => static function (Relation $q): void {
                        $q->orderByDesc('startDate')->orderByDesc('id');
                    },
                ];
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
            'empNumber' => filled($employee->empNumber) ? (string) $employee->empNumber : '—',
            'bioEmpId' => filled($employee->bioEmpId) ? (string) $employee->bioEmpId : '—',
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
        $row = $employee->currentPosting ?? $employee->latestPosting;

        return $row instanceof HrmsEmployeePosting
            ? self::postingValuesFromRecord($row)
            : self::emptyKeys([
                'postingCurrent', 'postingPlace', 'postingDesignation', 'postingPayScale',
                'postingType', 'postingTypeCode',
                'postingRegional', 'postingSub', 'postingWing', 'postingFrom', 'postingTo',
                'postingDuration', 'postingOps', 'postingOpsDesig', 'postingRemarks', 'postingCount',
            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function postingValuesFromRecord(HrmsEmployeePosting $row): array
    {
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
        $row = $employee->relationLoaded('deputationOuts') ? $employee->deputationOuts->first() : null;

        return $row instanceof HrmsDeputationOut
            ? self::deputationValuesFromRecord($row)
            : self::emptyKeys([
                'depDept', 'depDesignation', 'depPayScale', 'depPeriod',
                'depStart', 'depEnd', 'depStatus',
            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function deputationValuesFromRecord(HrmsDeputationOut $row): array
    {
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
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function disciplinaryValues(HrmsEmployee $employee): array
    {
        $row = $employee->relationLoaded('disciplinaryActions')
            ? $employee->disciplinaryActions->first()
            : null;

        return $row instanceof HrmsEmployeeDisciplinaryAction
            ? self::disciplinaryValuesFromRecord($row)
            : self::emptyKeys([
                'discType', 'discTypeId', 'discPenalty', 'discActionType', 'discDate', 'discAuthority',
            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function disciplinaryValuesFromRecord(HrmsEmployeeDisciplinaryAction $row): array
    {
        return [
            'discType' => $row->typeDisplayName(),
            'discTypeId' => filled($row->penaltyTypeId) ? (string) $row->penaltyTypeId : '',
            'discPenalty' => $row->penaltyDisplayName(),
            'discActionType' => filled($row->actionType) ? (string) $row->actionType : '—',
            'discDate' => self::fmtDate($row->actionDate),
            'discAuthority' => filled($row->authority) ? (string) $row->authority : '—',
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function medicalValues(HrmsEmployee $employee): array
    {
        $row = $employee->relationLoaded('medicalReimbursements')
            ? $employee->medicalReimbursements->first()
            : null;

        return $row instanceof HrmsEmployeeMedicalReimbursement
            ? self::medicalValuesFromRecord($row)
            : self::emptyKeys([
                'medAmount', 'medLetterDate', 'medNature', 'medNatureCode',
            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function medicalValuesFromRecord(HrmsEmployeeMedicalReimbursement $row): array
    {
        $natureCode = filled($row->natureOfTreatment) ? (string) $row->natureOfTreatment : '';

        return [
            'medAmount' => self::fmtMoney($row->reimbursementAmount),
            'medLetterDate' => self::fmtDate($row->dateOfLatter),
            'medNature' => $natureCode !== ''
                ? HrmsMedicalReimbursementOptions::natureLabel($natureCode)
                : '—',
            'medNatureCode' => $natureCode,
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function houseValues(HrmsEmployee $employee): array
    {
        $row = $employee->relationLoaded('houseRequisitions')
            ? $employee->houseRequisitions->first()
            : null;

        return $row instanceof HrmsEmployeeHouseRequisition
            ? self::houseValuesFromRecord($row)
            : self::emptyKeys([
                'houseType', 'houseTypeCode', 'houseHiringType', 'houseHiringTypeCode',
                'houseRemaining', 'houseAllottedBy', 'houseAllottedByCode', 'houseAddress',
                'houseRent', 'housePaidFrom', 'housePaidTo', 'houseOwner', 'houseLeaseYears',
                'houseLeaseStart', 'houseLeaseEnd', 'houseAmountPaid',
            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function houseValuesFromRecord(HrmsEmployeeHouseRequisition $row): array
    {
        $isGov = HrmsHouseRequisitionOptions::isGovernmentOwned($row->typeOfAccommodation);
        $address = $isGov
            ? (string) ($row->allottedAccommodationAddress ?? '')
            : (string) ($row->hiredHouseAddress ?? '');
        $rent = $isGov ? $row->standardRentRatePerMonth : $row->hiringRate;
        $paidFrom = $isGov ? $row->paidFromDate : $row->hiringPaidFromDate;
        $paidTo = $isGov ? $row->paidToDate : $row->hiringPaidToDate;

        $typeCode = filled($row->typeOfAccommodation) ? (string) $row->typeOfAccommodation : '';
        $hiringCode = filled($row->hiringType) ? (string) $row->hiringType : '';
        $allottedCode = filled($row->accommodationAllottedBy) ? (string) $row->accommodationAllottedBy : '';

        return [
            'houseType' => HrmsHouseRequisitionOptions::accommodationLabel($row->typeOfAccommodation),
            'houseTypeCode' => $typeCode,
            'houseHiringType' => HrmsHouseRequisitionOptions::hiringTypeLabel($row->hiringType),
            'houseHiringTypeCode' => $hiringCode,
            'houseRemaining' => filled($row->remainingPeriodOfDeputationService)
                ? (string) $row->remainingPeriodOfDeputationService
                : '—',
            'houseAllottedBy' => HrmsHouseRequisitionOptions::allottedByLabel($row->accommodationAllottedBy),
            'houseAllottedByCode' => $allottedCode,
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
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function deathValues(HrmsEmployee $employee): array
    {
        $row = $employee->relationLoaded('deathCases') ? $employee->deathCases->first() : null;

        return $row instanceof HrmsEmployeeDeathCase
            ? self::deathValuesFromRecord($row)
            : self::emptyKeys([
                'deathDate', 'deathPlace', 'deathCause', 'deathCauseId', 'deathCert',
                'deathIntimation', 'deathRef', 'deathRemarks', 'deathDoc',
            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function deathValuesFromRecord(HrmsEmployeeDeathCase $row): array
    {
        return [
            'deathDate' => self::fmtDate($row->dateOfDeath),
            'deathPlace' => filled($row->placeOfDeath) ? (string) $row->placeOfDeath : '—',
            'deathCause' => filled($row->deathCause?->name)
                ? (string) $row->deathCause->name
                : HrmsDeathCaseOptions::causeLabel($row->deathCauseId),
            'deathCauseId' => filled($row->deathCauseId) ? (string) $row->deathCauseId : '',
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
        $row = $rows->first(fn (HrmsEmployeeCharge $c): bool => $c->isCurrentlyActive())
            ?? $rows->first();
        $count = (int) ($employee->charges_count ?? $rows->count());
        $activeCount = (int) ($employee->charges_active_count
            ?? $rows->filter(fn (HrmsEmployeeCharge $c): bool => $c->isCurrentlyActive())->count());

        if (! $row instanceof HrmsEmployeeCharge) {
            return self::emptyKeys([
                'chargeType', 'chargeTypeId', 'chargeDesignation', 'chargeScope', 'chargePlace', 'chargeWing',
                'chargeStart', 'chargeEnd', 'chargeDuration', 'chargeStatus', 'chargeStatusCode',
                'chargeCount', 'chargeActiveCount',
            ], [
                'chargeCount' => (string) $count,
                'chargeActiveCount' => (string) $activeCount,
            ]);
        }

        $values = self::chargeValuesFromRecord($row);
        $values['chargeCount'] = (string) $count;
        $values['chargeActiveCount'] = (string) $activeCount;

        return $values;
    }

    /**
     * @return array<string, string>
     */
    private static function chargeValuesFromRecord(HrmsEmployeeCharge $row): array
    {
        $wing = trim((string) ($row->orgWing?->department?->name ?? $row->orgWing?->name ?? ''));

        return [
            'chargeType' => $row->chargeTypeLabel(),
            'chargeTypeId' => filled($row->chargeTypeId) ? (string) $row->chargeTypeId : '',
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
            'chargeStatusCode' => filled($row->status) ? (string) $row->status : '',
            'chargeCount' => '—',
            'chargeActiveCount' => $row->isCurrentlyActive() ? '1' : '0',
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

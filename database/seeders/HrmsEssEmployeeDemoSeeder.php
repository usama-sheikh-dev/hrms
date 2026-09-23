<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\District;
use App\Models\HrmsAttendance;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeEducation;
use App\Models\HrmsEmployeeFamilyMember;
use App\Models\HrmsEmployeePosting;
use App\Models\HrmsEmployeeServiceRecord;
use App\Models\HrmsEmployeeTraining;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsKnowledgeArticle;
use App\Models\HrmsLeaveBalance;
use App\Models\HrmsLeaveRequest;
use App\Models\HrmsLeaveType;
use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgSection;
use App\Models\HrmsOrgSection1;
use App\Models\HrmsOrgSection2;
use App\Models\HrmsOrgWing;
use App\Models\HrmsQualification;
use App\Models\HrmsQuota;
use App\Models\Province;
use App\Services\Hrms\HrmsLeaveBalanceService;
use App\Services\HrmsEmployeeFileNumber;
use App\Support\HrmsAttendancePlacement;
use App\Support\HrmsAttendanceStatuses;
use App\Support\HrmsDesignationPlacement;
use App\Support\HrmsEmployeeDemoProfileData;
use App\Support\HrmsLeaveNature;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsOrganogram;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * One ESS Employee portal login plus enough attendance / leave / knowledge
 * rows that the self-service dashboard, leave, attendance, and knowledge hub
 * screens are not empty.
 *
 * Login: employee / 11223344
 */
class HrmsEssEmployeeDemoSeeder extends Seeder
{
    public const USERNAME = 'employee';

    public const PASSWORD = '11223344';

    public const EMAIL = 'employee@hrms.demo';

    public const EMPLOYEE_CODE = 'EMP-ESS-001';

    public const FULL_NAME = 'Ali Hassan';

    private const REASON_MARKER = '[HRMS_SEED_ESS]';

    private const ATTENDANCE_NOTE = 'ESS demo attendance';

    public function run(): void
    {
        if (! Schema::hasTable('login') || ! Schema::hasTable('hrms_employees')) {
            $this->command?->warn('HrmsEssEmployeeDemoSeeder: login / hrms_employees tables are missing.');

            return;
        }

        $employeeTypeId = (int) (HrmsEmployeeType::query()->where('code', 'regular')->value('id') ?? 0);
        if ($employeeTypeId < 1) {
            $this->command?->warn('HrmsEssEmployeeDemoSeeder: run HrmsEmployeeTypesSeeder first.');

            return;
        }

        $previousSkip = HrmsEmployee::$skipDesignationPlacementValidation;
        HrmsEmployee::$skipDesignationPlacementValidation = true;

        try {
            $loginId = $this->upsertLogin();
            $this->assignEmployeeRole($loginId);
            $employee = $this->upsertEmployee($loginId, $employeeTypeId);
            $this->seedProfileExtras($employee);
            $this->seedLeaveAndBalances($employee);
            $this->seedAttendance($employee);
            $this->seedKnowledgeHub();
        } finally {
            HrmsEmployee::$skipDesignationPlacementValidation = $previousSkip;
        }

        $this->command?->newLine();
        $this->command?->info('ESS Employee demo account is ready.');
        $this->command?->line('  Username : '.self::USERNAME);
        $this->command?->line('  Password : '.self::PASSWORD);
        $this->command?->line('  Email    : '.self::EMAIL);
        $this->command?->line('  Role     : Employee (HRMS_EMPLOYEE)');
    }

    private function upsertLogin(): int
    {
        $systemId = (int) config('hrms.system_id', 8);
        $columns = collect(Schema::getColumnListing('login'));

        $payload = [
            'Name' => self::FULL_NAME,
            'email' => self::EMAIL,
            'username' => self::USERNAME,
            'password' => Hash::make(self::PASSWORD),
            'systemId' => $systemId,
            'status' => 1,
            'isDeleted' => 0,
            'updatedAt' => now(),
        ];

        if ($columns->contains('emailVerifiedAt')) {
            $payload['emailVerifiedAt'] = now();
        }
        if ($columns->contains('super')) {
            $payload['super'] = 0;
        }

        $existingId = (int) (DB::table('login')->where('username', self::USERNAME)->value('loginId') ?? 0);
        if ($existingId < 1) {
            $existingId = (int) (DB::table('login')->where('email', self::EMAIL)->value('loginId') ?? 0);
        }

        if ($existingId > 0) {
            DB::table('login')->where('loginId', $existingId)->update(
                collect($payload)->filter(fn ($value, $key): bool => $columns->contains($key))->all()
            );

            return $existingId;
        }

        $payload['createdAt'] = now();
        $filtered = collect($payload)->filter(fn ($value, $key): bool => $columns->contains($key))->all();
        DB::table('login')->insert($filtered);

        return (int) DB::table('login')->where('username', self::USERNAME)->value('loginId');
    }

    private function assignEmployeeRole(int $loginId): void
    {
        if (! Schema::hasTable('sys_user_roles') || ! Schema::hasTable('sys_roles')) {
            $this->command?->warn('HrmsEssEmployeeDemoSeeder: sys_roles / sys_user_roles missing — run HrmsPortalRbacCleanupSeeder first.');

            return;
        }

        $systemId = (int) config('hrms.system_id', 8);
        $roleCode = 'HRMS_EMPLOYEE';
        $roleId = (int) (DB::table('sys_roles')
            ->where('systemId', $systemId)
            ->where('roleCode', $roleCode)
            ->value('roleId') ?? 0);

        if ($roleId < 1) {
            $this->command?->warn('HrmsEssEmployeeDemoSeeder: HRMS_EMPLOYEE role is missing — run HrmsRolesSeeder first.');

            return;
        }

        $columns = collect(Schema::getColumnListing('sys_user_roles'));
        $portalRoleCodes = HrmsRolesSeeder::portalRoleCodes();

        if ($columns->contains('isActive')) {
            $otherPortalRoleIds = DB::table('sys_roles')
                ->where('systemId', $systemId)
                ->whereIn('roleCode', array_values(array_diff($portalRoleCodes, [$roleCode])))
                ->pluck('roleId');

            if ($otherPortalRoleIds->isNotEmpty()) {
                $deactivate = ['isActive' => 0];
                if ($columns->contains('updatedAt')) {
                    $deactivate['updatedAt'] = now();
                }
                DB::table('sys_user_roles')
                    ->where('uid', $loginId)
                    ->where('systemId', $systemId)
                    ->whereIn('roleId', $otherPortalRoleIds)
                    ->update($deactivate);
            }
        }

        $payload = [
            'uid' => $loginId,
            'roleId' => $roleId,
            'systemId' => $systemId,
            'scopeId' => null,
            'scopeType' => 'global',
            'assignedBy' => $loginId,
            'assignedAt' => now(),
            'expiresAt' => null,
            'isActive' => 1,
            'notes' => 'ESS Employee demo seeder',
            'createdAt' => now(),
            'updatedAt' => now(),
        ];

        DB::table('sys_user_roles')->updateOrInsert(
            [
                'uid' => $loginId,
                'roleId' => $roleId,
                'systemId' => $systemId,
                'scopeType' => 'global',
            ],
            collect($payload)->filter(fn ($value, $key): bool => $columns->contains($key))->all(),
        );
    }

    private function upsertEmployee(int $loginId, int $employeeTypeId): HrmsEmployee
    {
        $placement = $this->orgPlacement();
        $designation = $this->resolveDesignation($placement);
        $designationId = $designation ? (int) $designation->id : null;

        if ($designation && HrmsDesignationPlacement::hasStoredPlacement($designation)) {
            foreach (HrmsDesignationPlacement::fromRecord($designation) as $field => $value) {
                if (filled($value) && blank($placement[$field] ?? null)) {
                    $placement[$field] = $value;
                }
            }
        }

        $province = Province::query()
            ->where(function ($query): void {
                $query->where('provinceName', 'like', '%Islamabad%')
                    ->orWhere('provAbbr', 'ICT');
            })
            ->orderBy('provinceId')
            ->first()
            ?? Province::query()->orderBy('provinceId')->first();
        $provinceId = $province?->provinceId;
        $districtId = $provinceId
            ? District::query()->where('provinceId', $provinceId)->orderBy('districtName')->value('districtId')
            : null;

        $qualificationId = HrmsQualification::query()
            ->where('active', 1)
            ->where('name', 'like', '%Master%')
            ->orderBy('index_no')
            ->value('id')
            ?? HrmsQualification::query()->where('active', 1)->orderBy('index_no')->value('id');

        $quotaId = HrmsQuota::query()->where('name', 'Merit')->where('status', 'active')->value('id')
            ?? HrmsQuota::query()->where('status', 'active')->orderBy('sortOrder')->value('id');

        $joiningDate = now()->subYears(4)->startOfMonth()->toDateString();
        $dob = now()->subYears(32)->subDays(40)->toDateString();

        $existing = HrmsEmployee::query()->where('employeeCode', self::EMPLOYEE_CODE)->first();
        $empNumber = HrmsEmployeeFileNumber::ensureStandard(
            filled($existing?->empNumber) ? (string) $existing->empNumber : null
        );

        $attributes = [
            'employeeCode' => self::EMPLOYEE_CODE,
            'empNumber' => $empNumber,
            'fullName' => self::FULL_NAME,
            'fatherName' => 'Muhammad Hassan',
            'maritalStatus' => 'married',
            'spouseName' => 'Ayesha Hassan',
            'spouseInService' => 'no',
            'email' => self::EMAIL,
            'officialEmail' => 'ali.hassan@navttc.gov.pk',
            'phone' => '0301-4455667',
            'officePhone' => '051-9044044',
            'emergencyContactNumber' => '0333-1122334',
            'emergencyContactName' => 'Ayesha Hassan',
            'emergencyContactRelationship' => 'Spouse',
            'dualNationality' => 'no',
            'cnic' => '35201-4455667-8',
            'passportNo' => 'AB1234567',
            'dateOfBirth' => $dob,
            'gender' => 'male',
            'bloodGroup' => 'B+',
            'chronicDisease' => 'None',
            'address' => 'House 18, Street 9, G-9/2, Islamabad',
            'permanentAddress' => 'House 18, Street 9, G-9/2, Islamabad',
            'bankBranchName' => 'NBP, Super Market, Islamabad',
            'accountTitle' => self::FULL_NAME,
            'accountNumberIban' => 'PK36NBPA0000001122334455',
            'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_EMPLOYEE,
            'designationId' => $designationId,
            'employeeTypeId' => $employeeTypeId,
            'payScaleGrade' => filled($designation?->payScaleGrade)
                ? (string) $designation->payScaleGrade
                : 'BPS-14',
            'quotaId' => $quotaId ? (int) $quotaId : null,
            'joiningDate' => $joiningDate,
            'governmentServiceEntryDate' => now()->subYears(6)->startOfMonth()->toDateString(),
            'status' => 'active',
            'isActive' => true,
            'specialization' => 'Human Resource Management',
            'degreeName' => 'MBA (HR)',
            'technicalQualification' => 'MS Office, SAP HR basics',
            'domicileProvinceId' => $provinceId ? (int) $provinceId : null,
            'domicileDistrictId' => $districtId ? (int) $districtId : null,
            'placeOfBirth' => 'Islamabad',
            'qualificationId' => $qualificationId ? (int) $qualificationId : null,
            'uid' => $loginId,
            ...$placement,
        ];

        $employee = HrmsEmployee::query()
            ->where(function ($query) use ($loginId): void {
                $query->where('employeeCode', self::EMPLOYEE_CODE)
                    ->orWhere('email', self::EMAIL)
                    ->orWhere('uid', $loginId);
            })
            ->first();

        if ($employee) {
            $employee->fill($attributes);
            $employee->save();
        } else {
            $employee = HrmsEmployee::query()->create($attributes);
        }

        HrmsEmployeeDemoProfileData::applyMissing($employee);
        $employee->refresh();

        return $employee;
    }

    /**
     * @return array<string, int|null>
     */
    private function orgPlacement(): array
    {
        $headId = (int) (HrmsOrganogram::headUnitId()
            ?? HrmsOrgHead::query()->where('externalId', HrmsOrganogram::DEFAULT_HEAD_EXTERNAL_ID)->value('id')
            ?? HrmsOrgHead::query()->orderBy('id')->value('id')
            ?? 0);

        $wingId = (int) (HrmsOrgWing::query()->where('externalId', 'org-wing-pd')->value('id')
            ?? HrmsOrgWing::query()->orderBy('id')->value('id')
            ?? 0);
        $sectionId = (int) (HrmsOrgSection::query()->where('externalId', 'org-sec-pd-nsis')->value('id')
            ?? HrmsOrgSection::query()->orderBy('id')->value('id')
            ?? 0);
        $ddId = (int) (HrmsOrgSection1::query()->where('externalId', 'org-ss1-pd-nsis-dd')->value('id')
            ?? HrmsOrgSection1::query()->orderBy('id')->value('id')
            ?? 0);
        $adId = (int) (HrmsOrgSection2::query()->where('externalId', 'org-ss2-pd-nsis-ad')->value('id')
            ?? HrmsOrgSection2::query()->orderBy('id')->value('id')
            ?? 0);

        return [
            'orgHeadId' => $headId > 0 ? $headId : null,
            'orgWingId' => $wingId > 0 ? $wingId : null,
            'orgSectionId' => $sectionId > 0 ? $sectionId : null,
            'orgSubSection1Id' => $ddId > 0 ? $ddId : null,
            'orgSubSection2Id' => $adId > 0 ? $adId : null,
        ];
    }

    /**
     * @param  array<string, int|null>  $placement
     */
    private function resolveDesignation(array $placement): ?HrmsDesignation
    {
        $designation = HrmsDesignation::query()
            ->where('status', 'active')
            ->where(function ($query): void {
                $query->where('roleLevelCode', HrmsNavttcRoleLevels::ROLE_EMPLOYEE)
                    ->orWhere('name', 'Assistant')
                    ->orWhere('name', 'like', 'Assistant %')
                    ->orWhere('name', 'like', '%Computer Operator%')
                    ->orWhere('name', 'like', '%UDC%')
                    ->orWhere('name', 'like', '%LDC%');
            })
            ->orderBy('id')
            ->first();

        if ($designation) {
            return $designation;
        }

        $designation = HrmsDesignation::query()->where('status', 'active')->orderBy('id')->first();
        if ($designation) {
            return $designation;
        }

        return HrmsDesignation::query()->create([
            'name' => 'Assistant',
            'payScaleGrade' => 'BPS-15',
            'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_EMPLOYEE,
            'status' => 'active',
            'orgHeadId' => $placement['orgHeadId'] ?? null,
            'orgWingId' => $placement['orgWingId'] ?? null,
            'orgSectionId' => $placement['orgSectionId'] ?? null,
        ]);
    }

    private function seedProfileExtras(HrmsEmployee $employee): void
    {
        $employeeId = (int) $employee->id;
        $employee->loadMissing(['designation', 'orgSection']);

        HrmsEmployeeFamilyMember::query()->where('employeeId', $employeeId)->delete();
        HrmsEmployeeFamilyMember::query()->create([
            'employeeId' => $employeeId,
            'name' => 'Ayesha Hassan',
            'dateOfBirth' => now()->subYears(29)->toDateString(),
            'gender' => HrmsEmployeeFamilyMember::GENDER_FEMALE,
            'relationship' => 'spouse',
            'sortOrder' => 1,
        ]);
        HrmsEmployeeFamilyMember::query()->create([
            'employeeId' => $employeeId,
            'name' => 'Muhammad Hassan',
            'dateOfBirth' => now()->subYears(62)->toDateString(),
            'gender' => HrmsEmployeeFamilyMember::GENDER_MALE,
            'relationship' => 'father',
            'sortOrder' => 2,
        ]);
        HrmsEmployeeFamilyMember::query()->create([
            'employeeId' => $employeeId,
            'name' => 'Zainab Hassan',
            'dateOfBirth' => now()->subYears(6)->toDateString(),
            'gender' => HrmsEmployeeFamilyMember::GENDER_FEMALE,
            'relationship' => 'daughter',
            'sortOrder' => 3,
        ]);

        HrmsEmployeeEducation::query()->where('employeeId', $employeeId)->delete();
        HrmsEmployeeEducation::query()->create([
            'employeeId' => $employeeId,
            'qualificationId' => $employee->qualificationId,
            'degreeName' => 'MBA (Human Resource Management)',
            'specialization' => 'Human Resource Management',
            'technicalQualification' => 'MS Office, SAP HR basics',
        ]);

        HrmsEmployeePosting::query()->where('employeeId', $employeeId)->delete();
        HrmsEmployeePosting::query()->create([
            'employeeId' => $employeeId,
            'officeScope' => HrmsOfficeScope::HEAD_OFFICE,
            'placeOfPosting' => 'NAVTTC Head Office, Islamabad',
            'designationId' => $employee->designationId,
            'orgHeadId' => $employee->orgHeadId,
            'orgWingId' => $employee->orgWingId,
            'orgSectionId' => $employee->orgSectionId,
            'orgSubSection1Id' => $employee->orgSubSection1Id,
            'orgSubSection2Id' => $employee->orgSubSection2Id,
            'sectionName' => $employee->orgSection?->name,
            'workingAsDesignation' => $employee->designation?->name,
            'dateFrom' => $employee->joiningDate?->toDateString() ?? now()->subYears(4)->toDateString(),
            'dateTo' => null,
            'isCurrent' => true,
            'remarks' => 'Current posting — ESS demo',
        ]);

        HrmsEmployeeServiceRecord::query()->where('employeeId', $employeeId)->delete();
        HrmsEmployeeServiceRecord::query()->create([
            'employeeId' => $employeeId,
            'sanctionedDesignation' => $employee->designation?->name ?? 'Assistant',
            'workingAsDesignation' => $employee->designation?->name ?? 'Assistant',
            'dateFrom' => $employee->joiningDate?->toDateString() ?? now()->subYears(4)->toDateString(),
            'dateTo' => null,
            'isCurrent' => true,
        ]);

        HrmsEmployeeTraining::query()->where('employeeId', $employeeId)->delete();
        HrmsEmployeeTraining::query()->create([
            'employeeId' => $employeeId,
            'title' => 'Public Sector HR Management',
            'locationType' => HrmsEmployeeTraining::LOCATION_LOCAL,
            'organizedBy' => 'Pakistan Institute of Management',
            'countryCity' => 'Islamabad',
            'dateFrom' => now()->subMonths(8)->toDateString(),
            'dateTo' => now()->subMonths(8)->addDays(4)->toDateString(),
        ]);
        HrmsEmployeeTraining::query()->create([
            'employeeId' => $employeeId,
            'title' => 'Digital Attendance & Leave Systems',
            'locationType' => HrmsEmployeeTraining::LOCATION_LOCAL,
            'organizedBy' => 'NAVTTC HR Wing',
            'countryCity' => 'Islamabad',
            'dateFrom' => now()->subMonths(3)->toDateString(),
            'dateTo' => now()->subMonths(3)->addDays(1)->toDateString(),
        ]);
    }

    private function seedLeaveAndBalances(HrmsEmployee $employee): void
    {
        $employeeId = (int) $employee->id;

        HrmsLeaveRequest::query()
            ->where('employeeId', $employeeId)
            ->where('reason', 'like', '%'.self::REASON_MARKER.'%')
            ->delete();

        $typeId = static fn (string $code): int => (int) (HrmsLeaveType::query()->where('code', $code)->value('id') ?? 0);

        $rows = [
            [
                'code' => HrmsLeaveNature::CODE_CASUAL,
                'start' => now()->subDays(12),
                'days' => 1,
                'status' => 'approved',
                'reason' => 'Personal errand — family documentation',
            ],
            [
                'code' => HrmsLeaveNature::CODE_SICK,
                'start' => now()->subDays(21),
                'days' => 2,
                'status' => 'approved',
                'reason' => 'Fever and rest as advised',
            ],
            [
                'code' => HrmsLeaveNature::CODE_ANNUAL,
                'start' => now()->subDays(6),
                'days' => 1,
                'status' => 'approved',
                'reason' => 'Short family visit',
            ],
            [
                'code' => HrmsLeaveNature::CODE_EMERGENCY,
                'start' => now()->subDays(28),
                'days' => 1,
                'status' => 'approved',
                'reason' => 'Urgent family matter in hometown',
            ],
            [
                'code' => HrmsLeaveNature::CODE_CASUAL,
                'start' => now()->addDays(5),
                'days' => 2,
                'status' => 'pending',
                'reason' => 'Planned personal appointment',
            ],
            [
                'code' => HrmsLeaveNature::CODE_ANNUAL,
                'start' => now()->addDays(18),
                'days' => 3,
                'status' => 'pending',
                'reason' => 'Annual break with family',
            ],
            [
                'code' => HrmsLeaveNature::CODE_SICK,
                'start' => now()->subDays(45),
                'days' => 1,
                'status' => 'rejected',
                'reason' => 'Medical certificate was incomplete',
            ],
            [
                'code' => HrmsLeaveNature::CODE_CASUAL,
                'start' => now()->subDays(35),
                'days' => 1,
                'status' => 'cancelled',
                'reason' => 'No longer required',
            ],
        ];

        foreach ($rows as $row) {
            $leaveTypeId = $typeId($row['code']);
            if ($leaveTypeId < 1) {
                continue;
            }

            /** @var Carbon $start */
            $start = $row['start']->copy()->startOfDay();
            $days = (int) $row['days'];
            $end = $start->copy()->addDays(max(0, $days - 1));
            $approved = $row['status'] === 'approved';

            HrmsLeaveRequest::query()->create([
                'employeeId' => $employeeId,
                'leaveTypeId' => $leaveTypeId,
                'startDate' => $start->toDateString(),
                'endDate' => $end->toDateString(),
                'totalDays' => $days,
                'reason' => $row['reason'].' '.self::REASON_MARKER,
                'status' => $row['status'],
                'approvedBy' => $approved ? $employee->uid : null,
                'approvalNote' => $approved ? 'Approved for ESS demo' : null,
                'approvedAt' => $approved ? $start->copy()->subDay() : null,
                'recordedByName' => self::FULL_NAME,
                'entrySource' => 'ess',
            ]);
        }

        $year = (int) now()->year;
        app(HrmsLeaveBalanceService::class)->ensureBalancesForEmployeeYear($employeeId, $year);

        $usedByType = HrmsLeaveRequest::query()
            ->where('employeeId', $employeeId)
            ->where('status', 'approved')
            ->whereYear('startDate', $year)
            ->selectRaw('leaveTypeId, SUM(totalDays) as used')
            ->groupBy('leaveTypeId')
            ->pluck('used', 'leaveTypeId');

        $balances = HrmsLeaveBalance::query()
            ->where('employeeId', $employeeId)
            ->where('year', $year)
            ->get();

        foreach ($balances as $balance) {
            $used = (int) ($usedByType[$balance->leaveTypeId] ?? 0);
            $balance->usedDays = min($used, (int) $balance->totalDays);
            $balance->save();
        }
    }

    private function seedAttendance(HrmsEmployee $employee): void
    {
        $employeeId = (int) $employee->id;

        HrmsAttendance::query()
            ->where('employeeId', $employeeId)
            ->where('checkInNote', self::ATTENDANCE_NOTE)
            ->delete();

        $employee->loadMissing(['designation', 'orgWing', 'orgSection']);
        $title = HrmsAttendancePlacement::designationLabel($employee);
        $wing = HrmsAttendancePlacement::wingLabel($employee);

        $end = now()->startOfDay();
        $cursor = $end->copy()->subDays(44);

        while ($cursor->lte($end)) {
            if ($cursor->isWeekend()) {
                $cursor->addDay();

                continue;
            }

            $dayOfMonth = (int) $cursor->format('j');
            $status = match (true) {
                $dayOfMonth % 11 === 0 => HrmsAttendanceStatuses::ABSENT,
                $dayOfMonth % 7 === 0 => HrmsAttendanceStatuses::LATE,
                default => HrmsAttendanceStatuses::PRESENT,
            };

            $typeFields = HrmsAttendanceStatuses::resolveTypeFields(null, $status);
            $typeId = $typeFields['attendanceTypeId'] ?? null;
            if (! $typeId) {
                $this->command?->warn('HrmsEssEmployeeDemoSeeder: attendance types missing — run HrmsAttendanceTypesSeeder first.');

                return;
            }

            $isAbsent = $status === HrmsAttendanceStatuses::ABSENT;
            $isLate = $status === HrmsAttendanceStatuses::LATE;

            HrmsAttendance::query()->updateOrCreate(
                [
                    'employeeId' => $employeeId,
                    'attendanceDate' => $cursor->toDateString(),
                ],
                [
                    'employeeName' => self::FULL_NAME,
                    'employeeTitle' => $title !== '' ? $title : ($employee->designation?->name ?? 'Assistant'),
                    'wing' => $wing !== '' ? $wing : 'Planning & Development',
                    'checkInTime' => $isAbsent ? null : ($isLate ? '09:25:00' : '08:55:00'),
                    'checkOutTime' => $isAbsent ? null : '17:05:00',
                    'totalHours' => $isAbsent ? 0 : ($isLate ? 7.67 : 8.17),
                    'attendanceTypeId' => (int) $typeId,
                    'checkInNote' => self::ATTENDANCE_NOTE,
                    'markedBy' => $employee->uid,
                ]
            );

            $cursor->addDay();
        }
    }

    private function seedKnowledgeHub(): void
    {
        if (! Schema::hasTable('hrms_knowledge_articles')) {
            return;
        }

        $articles = [
            [
                'title' => 'Code of Conduct',
                'category' => 'policy',
                'summary' => 'Expected standards of professional behaviour for all staff.',
                'body' => "All employees are expected to maintain the highest standards of integrity, professionalism, and respect in the workplace.\n\nKey points:\n- Treat colleagues, partners, and the public with courtesy.\n- Protect confidential information.\n- Report conflicts of interest promptly to HR.\n- Follow NAVTTC policies on harassment, discrimination, and misuse of authority.",
                'status' => 'published',
                'publishedAt' => now()->subDays(30),
                'sortOrder' => 10,
            ],
            [
                'title' => 'Leave Application Procedure',
                'category' => 'procedure',
                'summary' => 'How to submit and track leave requests through the HRMS portal.',
                'body' => "1. Open Leave from the self-service menu.\n2. Select leave type and proposed dates.\n3. Add a brief reason where required.\n4. Submit for approval — your reporting manager and HR are notified.\n5. Track status on the same page until approved or returned.",
                'status' => 'published',
                'publishedAt' => now()->subDays(14),
                'sortOrder' => 20,
            ],
            [
                'title' => 'Office Hours & Attendance',
                'category' => 'guideline',
                'summary' => 'Standard working hours and attendance marking expectations.',
                'body' => "Standard office hours are 09:00 to 17:00, Monday to Friday.\n\nEach employee must mark attendance daily through the HRMS attendance module. Late arrival after the configured cut-off is recorded as late attendance. Contact your supervisor and HR for approved exceptions.",
                'status' => 'published',
                'publishedAt' => now()->subDays(7),
                'sortOrder' => 30,
            ],
            [
                'title' => 'HR Notice — Self-service portal',
                'category' => 'hr_notice',
                'summary' => 'Employees can view their own attendance, leave balances, and knowledge articles.',
                'body' => "Use Dashboard to review your last 30 days of attendance and leave balances.\nUse Leave to apply and track requests.\nUse Attendance to review daily punch history.\nUse Knowledge Hub for policies and office procedures.",
                'status' => 'published',
                'publishedAt' => now()->subDays(3),
                'sortOrder' => 35,
            ],
        ];

        foreach ($articles as $article) {
            HrmsKnowledgeArticle::query()->updateOrCreate(
                ['title' => $article['title']],
                $article,
            );
        }
    }
}

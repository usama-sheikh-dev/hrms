<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsProject;
use App\Models\HrmsQuota;
use App\Support\HrmsDesignationPlacement;
use App\Support\HrmsOrganogram;
use App\Support\HrmsPayScaleGrades;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Removes non-demo employees and seeds one/two records per employment type
 * with end dates for the "Employment ends in" column.
 */
class HrmsEmploymentTypeDemoEmployeesSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        $types = HrmsEmployeeType::query()
            ->whereIn('code', ['regular', 'deputation', 'short_term_expert', 'resource_person', 'contract_psdp', 'contract_spps'])
            ->get()
            ->keyBy('code');

        if ($types->count() < 6) {
            $this->command?->warn('Employment type demo seeder: missing employee types (need 6).');

            return;
        }

        $headId = HrmsOrganogram::headUnitId();
        $quotaId = HrmsQuota::query()->where('status', 'active')->orderBy('id')->value('id');

        $regularDesignation = $this->designationForType('regular', null)
            ?? HrmsDesignation::query()->active()->whereNull('projectId')->orderBy('id')->first();
        $deputationDesignation = $this->designationForType('deputation', null) ?? $regularDesignation;

        $sdpId = HrmsProject::query()->where('code', 'SDP')->value('id');
        $pmysdpId = HrmsProject::query()->where('code', 'PMYSDP')->value('id');

        $contractDesignation = $this->designationForType('contract_psdp', $sdpId ? (int) $sdpId : null);
        $sppsDesignation = $this->designationForType('contract_spps', null)
            ?? HrmsDesignation::query()
                ->active()
                ->whereNull('projectId')
                ->where('payScaleGrade', 'like', 'SPPS%')
                ->orderBy('id')
                ->first();
        $shortDesignation = $this->designationForType('short_term_expert', $pmysdpId ? (int) $pmysdpId : null);
        $resourceDesignation = HrmsDesignation::query()
            ->whereRaw('LOWER(name) like ?', ['%resource person%'])
            ->orderBy('id')
            ->first();

        $defs = [
            [
                'email' => 'regular.ahmed@hrms-employment.local',
                'fullName' => 'Ahmed Khan',
                'code' => 'EMP-REG-001',
                'type' => 'regular',
                'designation' => $regularDesignation,
                'projectId' => null,
                'dob' => now()->subYears(35)->toDateString(),
                'joining' => now()->subYears(5)->toDateString(),
                'govEntry' => now()->subYears(8)->toDateString(),
                'retirement' => now()->subYears(35)->addYears(60)->toDateString(),
                'quotaId' => $quotaId,
                'contractScheme' => null,
            ],
            [
                'email' => 'regular.sana@hrms-employment.local',
                'fullName' => 'Sana Malik',
                'code' => 'EMP-REG-002',
                'type' => 'regular',
                'designation' => $regularDesignation,
                'projectId' => null,
                'dob' => now()->subYears(42)->toDateString(),
                'joining' => now()->subYears(10)->toDateString(),
                'govEntry' => now()->subYears(12)->toDateString(),
                'retirement' => now()->subYears(42)->addYears(60)->toDateString(),
                'quotaId' => $quotaId,
                'contractScheme' => null,
            ],
            [
                'email' => 'deputation.imran@hrms-employment.local',
                'fullName' => 'Imran Shah',
                'code' => 'EMP-DEP-001',
                'type' => 'deputation',
                'designation' => $deputationDesignation,
                'projectId' => null,
                'dob' => now()->subYears(38)->toDateString(),
                'joining' => now()->subMonths(18)->toDateString(),
                'govEntry' => null,
                'retirement' => now()->subMonths(18)->addYears(3)->toDateString(),
                'deputationCompletion' => now()->subMonths(18)->addYears(3)->toDateString(),
                'deputationYears' => 3,
                'firstTimePosting' => 'yes',
                'quotaId' => null,
                'contractScheme' => null,
            ],
            [
                'email' => 'deputation.nadia@hrms-employment.local',
                'fullName' => 'Nadia Rauf',
                'code' => 'EMP-DEP-002',
                'type' => 'deputation',
                'designation' => $deputationDesignation,
                'projectId' => null,
                'dob' => now()->subYears(40)->toDateString(),
                'joining' => now()->subMonths(34)->toDateString(),
                'govEntry' => null,
                // Ends in ~10 days — triggers 15-day warning (shown in months/days).
                'retirement' => now()->addDays(10)->toDateString(),
                'deputationCompletion' => now()->addDays(10)->toDateString(),
                'deputationYears' => 3,
                'firstTimePosting' => 'no',
                'deputationTerm' => '2nd',
                'quotaId' => null,
                'contractScheme' => null,
            ],
            [
                'email' => 'contract.psdp@hrms-employment.local',
                'fullName' => 'Bilal Aslam',
                'code' => 'EMP-CON-001',
                'type' => 'contract_psdp',
                'designation' => $contractDesignation,
                'projectId' => $sdpId,
                'dob' => now()->subYears(30)->toDateString(),
                'joining' => now()->subMonths(6)->toDateString(),
                'contractScheme' => 'psdp',
                'contractMonths' => 12,
                'contractExpiry' => now()->subMonths(6)->addMonths(12)->toDateString(),
                'retirement' => now()->subMonths(6)->addMonths(12)->toDateString(),
                'quotaId' => null,
            ],
            [
                'email' => 'contract.soon@hrms-employment.local',
                'fullName' => 'Hina Qureshi',
                'code' => 'EMP-CON-002',
                'type' => 'contract_psdp',
                'designation' => $contractDesignation,
                'projectId' => $sdpId,
                'dob' => now()->subYears(28)->toDateString(),
                'joining' => now()->subMonths(11)->toDateString(),
                'contractScheme' => 'psdp',
                'contractMonths' => 12,
                // Ends in 12 days — warning badge.
                'contractExpiry' => now()->addDays(12)->toDateString(),
                'retirement' => now()->addDays(12)->toDateString(),
                'quotaId' => null,
            ],
            [
                'email' => 'contract.spps@hrms-employment.local',
                'fullName' => 'Usman Javed',
                'code' => 'EMP-CON-003',
                'type' => 'contract_spps',
                'designation' => $sppsDesignation ?? $contractDesignation,
                'projectId' => null,
                'dob' => now()->subYears(33)->toDateString(),
                'joining' => now()->subMonths(3)->toDateString(),
                'contractScheme' => 'spps',
                'contractMonths' => 12,
                'contractExpiry' => now()->subMonths(3)->addMonths(12)->toDateString(),
                'retirement' => now()->subMonths(3)->addMonths(12)->toDateString(),
                'quotaId' => null,
            ],
            [
                'email' => 'shortterm.farah@hrms-employment.local',
                'fullName' => 'Farah Iqbal',
                'code' => 'EMP-ST-001',
                'type' => 'short_term_expert',
                'designation' => $shortDesignation,
                'projectId' => $pmysdpId,
                'dob' => now()->subYears(29)->toDateString(),
                'joining' => now()->subDays(40)->toDateString(),
                'termDays' => 89,
                'resourceExpiry' => now()->subDays(40)->addDays(89)->toDateString(),
                'retirement' => now()->subDays(40)->addDays(89)->toDateString(),
                'quotaId' => null,
                'contractScheme' => null,
            ],
            [
                'email' => 'shortterm.soon@hrms-employment.local',
                'fullName' => 'Tariq Mehmood',
                'code' => 'EMP-ST-002',
                'type' => 'short_term_expert',
                'designation' => $shortDesignation,
                'projectId' => $pmysdpId,
                'dob' => now()->subYears(31)->toDateString(),
                'joining' => now()->subDays(80)->toDateString(),
                'termDays' => 89,
                // Ends in 9 days — warning.
                'resourceExpiry' => now()->addDays(9)->toDateString(),
                'retirement' => now()->addDays(9)->toDateString(),
                'quotaId' => null,
                'contractScheme' => null,
            ],
            [
                'email' => 'resource.asma@hrms-employment.local',
                'fullName' => 'Asma Noor',
                'code' => 'EMP-RP-001',
                'type' => 'resource_person',
                'designation' => $resourceDesignation,
                'projectId' => null,
                'dob' => now()->subYears(45)->toDateString(),
                'joining' => now()->subDays(20)->toDateString(),
                'termDays' => 89,
                'resourceExpiry' => now()->subDays(20)->addDays(89)->toDateString(),
                'retirement' => now()->subDays(20)->addDays(89)->toDateString(),
                'quotaId' => null,
                'contractScheme' => null,
            ],
        ];

        // Hard-remove non-demo employees so the list only shows employment-type demos.
        $demoEmails = collect($defs)->pluck('email')->all();
        $this->purgeEmployees(
            HrmsEmployee::query()->whereNotIn('email', $demoEmails)->pluck('id')
        );

        $created = 0;
        $previousSkip = HrmsEmployee::$skipDesignationPlacementValidation;
        HrmsEmployee::$skipDesignationPlacementValidation = true;

        try {
            foreach ($defs as $def) {
                $type = $types->get($def['type']);
                $designation = $def['designation'] ?? null;
                if (! $type || ! $designation) {
                    $this->command?->warn("Skipped {$def['email']}: missing type or designation.");

                    continue;
                }

                $payScaleGrade = HrmsPayScaleGrades::normalize(
                    filled($designation->payScaleGrade) ? (string) $designation->payScaleGrade : null
                );

                $payload = [
                    'employeeCode' => $def['code'],
                    'empNumber' => $def['code'],
                    'fullName' => $def['fullName'],
                    'fatherName' => 'Demo Father',
                    'email' => $def['email'],
                    'phone' => '0300-'.substr(preg_replace('/\D/', '', $def['code']) ?: '1000000', -7),
                    'gender' => 'male',
                    'maritalStatus' => 'single',
                    'dateOfBirth' => $def['dob'],
                    'joiningDate' => $def['joining'],
                    'governmentServiceEntryDate' => $def['govEntry'] ?? null,
                    'employeeTypeId' => (int) $type->id,
                    'designationId' => (int) $designation->id,
                    'payScaleGrade' => $payScaleGrade,
                    'projectId' => filled($def['projectId'] ?? null) ? (int) $def['projectId'] : null,
                    'quotaId' => filled($def['quotaId'] ?? null) ? (int) $def['quotaId'] : null,
                    'contractScheme' => $def['contractScheme'] ?? null,
                    'initialDeputationPeriodYears' => $def['deputationYears'] ?? null,
                    'deputationCompletionDate' => $def['deputationCompletion'] ?? null,
                    'firstTimePostingInNavttc' => $def['firstTimePosting'] ?? null,
                    'deputationTermNumber' => $def['deputationTerm'] ?? null,
                    'dateOfRetirement' => $def['retirement']
                        ?? $def['contractExpiry']
                        ?? $def['resourceExpiry']
                        ?? $def['deputationCompletion']
                        ?? null,
                    'duration' => null,
                    'orgHeadId' => $headId,
                    'status' => 'active',
                    'isActive' => true,
                ];

                if (HrmsDesignationPlacement::hasStoredPlacement($designation)) {
                    foreach (HrmsDesignationPlacement::fromRecord($designation) as $field => $value) {
                        if (filled($value)) {
                            $payload[$field] = $value;
                        }
                    }
                    if (filled($designation->roleLevelCode)) {
                        $payload['roleLevelCode'] = $designation->roleLevelCode;
                    }
                }

                HrmsEmployee::query()->updateOrCreate(
                    ['email' => $def['email']],
                    $payload,
                );
                $created++;
            }
        } finally {
            HrmsEmployee::$skipDesignationPlacementValidation = $previousSkip;
        }

        $this->command?->info("Employment type demo employees: {$created} active records seeded; other employees removed.");
    }

    /**
     * @param  \Illuminate\Support\Collection<int, int|string>  $ids
     */
    private function purgeEmployees($ids): void
    {
        if ($ids->isEmpty()) {
            return;
        }

        $childTables = [
            'hrms_employee_postings' => 'employeeId',
            'hrms_employee_service_records' => 'employeeId',
            'hrms_employee_family_members' => 'employeeId',
            'hrms_employee_documents' => 'employeeId',
            'hrms_employee_educations' => 'employeeId',
            'hrms_attendance' => 'employeeId',
            'hrms_leave_balances' => 'employeeId',
            'hrms_leave_requests' => 'employeeId',
            'hrms_employee_appointment_periods' => 'employeeId',
            'hrms_employee_death_cases' => 'employeeId',
            'hrms_employee_disciplinary_actions' => 'employeeId',
            'hrms_employee_house_requisitions' => 'employeeId',
            'hrms_employee_medical_reimbursements' => 'employeeId',
            'hrms_employee_trainings' => 'employeeId',
            'hrms_employee_transfers' => 'employeeId',
            'hrms_deputations' => 'employeeId',
        ];

        DB::transaction(function () use ($ids, $childTables) {
            if (Schema::hasTable('hrms_leave_request_segments') && Schema::hasTable('hrms_leave_requests')) {
                $requestIds = DB::table('hrms_leave_requests')
                    ->whereIn('employeeId', $ids)
                    ->pluck('id');
                if ($requestIds->isNotEmpty()) {
                    DB::table('hrms_leave_request_segments')->whereIn('leaveRequestId', $requestIds)->delete();
                }
            }

            foreach ($childTables as $table => $column) {
                if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                    continue;
                }
                DB::table($table)->whereIn($column, $ids)->delete();
            }

            if (Schema::hasColumn('hrms_employees', 'reportingOfficerId')) {
                DB::table('hrms_employees')
                    ->whereIn('reportingOfficerId', $ids)
                    ->update(['reportingOfficerId' => null]);
            }

            DB::table('hrms_employees')->whereIn('id', $ids)->delete();
        });
    }

    private function designationForType(string $typeCode, ?int $projectId): ?HrmsDesignation
    {
        return HrmsDesignation::query()
            ->active()
            ->when(
                $projectId === null,
                fn ($q) => $q->whereNull('projectId'),
                fn ($q) => $q->where('projectId', $projectId),
            )
            ->whereHas('employeeTypes', fn ($q) => $q->where('code', $typeCode))
            ->orderBy('id')
            ->first();
    }
}

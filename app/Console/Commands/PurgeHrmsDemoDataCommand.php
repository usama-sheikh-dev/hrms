<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Removes seeded demo / sample / analytics employees, logins, and related rows.
 * Keeps core catalogs: types, pay scales, organogram, sanctioned designations, roles.
 */
class PurgeHrmsDemoDataCommand extends Command
{
    protected $signature = 'hrms:purge-demo-data
                            {--dry-run : Show counts without deleting}
                            {--force : Skip confirmation}
                            {--keep-hr-login : Keep hrms_hr / hrms.hr@hrms.local login}';

    protected $description = 'Remove all HRMS demo/sample data while keeping catalogs and organogram';

    /** @var list<string> */
    private const JUNK_DESIGNATION_NAMES = [
        'HR Manager',
        'Software Engineer',
        'Senior Software Engineer',
        'Mern Stack Engineer',
        'Team Lead',
        'HR Officer',
    ];

    /** @var list<string> */
    private const JUNK_WING_NAMES = [
        'IT Seed Wing',
        'HR Seed Wing',
    ];

    /** @var list<string> */
    private const JUNK_WING_CODES = [
        'WING-IT-SEED',
        'WING-HR-SEED',
    ];

    /** @var list<string> */
    private const KNOWLEDGE_DEMO_TITLES = [
        'Code of Conduct',
        'Leave Application Procedure',
        'Office Hours & Attendance',
        'Draft — Remote Work Policy',
    ];

    /** @var list<string> */
    private const HIERARCHY_USERNAMES = [
        'executive.director',
        'director.general',
        'AD1',
        'AD2',
        'director',
        'deputy.director',
        'assistant.director',
        'aao.accounts',
        'aao.finance',
        'hrms_hr',
        'hrms_adi',
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $keepHrLogin = (bool) $this->option('keep-hr-login');

        $employeeIds = $this->demoEmployeeIds();
        $loginIds = $this->demoLoginIds($keepHrLogin, $employeeIds);

        $this->table(['Item', 'Count'], [
            ['Demo employees', (string) count($employeeIds)],
            ['Demo logins', (string) count($loginIds)],
            ['Seed leave requests', (string) $this->countSeedLeaveRequests()],
            ['ESS demo attendance', (string) $this->countEssAttendance()],
            ['Demo jobs', (string) $this->countDemoJobs()],
            ['Demo disciplinary refs', (string) $this->countDemoDisciplinary()],
            ['Demo documents', (string) $this->countDemoDocuments()],
            ['Knowledge demo articles', (string) $this->countKnowledgeDemo()],
            ['Junk designations (unused)', (string) $this->countJunkDesignations()],
            ['Untyped designations (unused)', (string) $this->countUntypedDesignations()],
            ['Junk seed wings', (string) $this->countJunkWings()],
            ['Mode', $dryRun ? 'dry-run' : 'applied'],
        ]);

        if ($dryRun) {
            $this->comment('Dry run only — re-run without --dry-run to apply.');

            return self::SUCCESS;
        }

        if (
            ! $this->option('force')
            && ! $this->confirm('Permanently delete all listed demo data?', true)
        ) {
            $this->warn('Cancelled.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($employeeIds, $loginIds, $keepHrLogin): void {
            $this->deleteMarkerRows();
            $this->purgeEmployees($employeeIds);
            $this->purgeLogins($loginIds);
            $this->purgeJunkDesignations();
            $this->purgeUntypedDesignations();
            $this->purgeJunkWings();
        });

        $this->deleteDemoStorageFolders($employeeIds);

        $this->info('Demo data purged. Catalogs, organogram, roles, and sanctioned designations were kept.');
        if ($keepHrLogin) {
            $this->comment('HR login was kept (--keep-hr-login).');
        }

        return self::SUCCESS;
    }

    /**
     * @return list<int>
     */
    private function demoEmployeeIds(): array
    {
        if (! Schema::hasTable('hrms_employees')) {
            return [];
        }

        return DB::table('hrms_employees')
            ->where(function ($q): void {
                $q->where('email', 'like', '%@hrms.demo')
                    ->orWhere('email', 'like', '%@hrms-sample.local')
                    ->orWhere('email', 'like', '%@hrms-employment.local')
                    ->orWhere('email', 'like', '%@hrms-analytics.local')
                    ->orWhere('employeeCode', 'like', 'DEMO-%')
                    ->orWhere('employeeCode', 'like', 'EMP-REG-%')
                    ->orWhere('employeeCode', 'like', 'EMP-DEP-%')
                    ->orWhere('employeeCode', 'like', 'EMP-CON-%')
                    ->orWhere('employeeCode', 'like', 'EMP-ST-%')
                    ->orWhere('employeeCode', 'like', 'EMP-RP-%')
                    ->orWhere('employeeCode', 'like', 'OFF-100%')
                    ->orWhere('fullName', 'LIKE', 'Demo%');
            })
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * @param  list<int>  $employeeIds
     * @return list<int>
     */
    private function demoLoginIds(bool $keepHrLogin, array $employeeIds): array
    {
        if (! Schema::hasTable('login')) {
            return [];
        }

        $ids = DB::table('login')
            ->where(function ($q) use ($keepHrLogin): void {
                $q->where('email', 'like', '%@hrms.demo')
                    ->orWhere('email', 'like', '%@hrms-sample.local')
                    ->orWhere('email', 'like', '%@hrms-employment.local')
                    ->orWhere('email', 'like', '%@hrms-analytics.local')
                    ->orWhere('username', 'like', 'emp.%')
                    ->orWhereIn('username', self::HIERARCHY_USERNAMES);

                if (! $keepHrLogin) {
                    $q->orWhere('email', 'hrms.hr@hrms.local')
                        ->orWhere('username', 'hrms_hr');
                }
            })
            ->pluck('loginId')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if ($employeeIds !== [] && Schema::hasColumn('hrms_employees', 'uid')) {
            $fromEmployees = DB::table('hrms_employees')
                ->whereIn('id', $employeeIds)
                ->whereNotNull('uid')
                ->pluck('uid')
                ->map(fn ($id): int => (int) $id)
                ->all();
            $ids = array_merge($ids, $fromEmployees);
        }

        return array_values(array_unique(array_filter($ids)));
    }

    private function countSeedLeaveRequests(): int
    {
        if (! Schema::hasTable('hrms_leave_requests') || ! Schema::hasColumn('hrms_leave_requests', 'reason')) {
            return 0;
        }

        return (int) DB::table('hrms_leave_requests')
            ->where(function ($q): void {
                $q->where('reason', 'like', '%[HRMS_SEED_LEAVE]%')
                    ->orWhere('reason', 'like', '%[HRMS_SEED_ESS]%');
            })
            ->count();
    }

    private function countEssAttendance(): int
    {
        if (! Schema::hasTable('hrms_attendance') || ! Schema::hasColumn('hrms_attendance', 'checkInNote')) {
            return 0;
        }

        return (int) DB::table('hrms_attendance')
            ->where('checkInNote', 'ESS demo attendance')
            ->count();
    }

    private function countDemoJobs(): int
    {
        if (! Schema::hasTable('hrms_jobs') || ! Schema::hasColumn('hrms_jobs', 'title')) {
            return 0;
        }

        return (int) DB::table('hrms_jobs')->where('title', 'like', 'DEMO HRMS — %')->count();
    }

    private function countDemoDisciplinary(): int
    {
        if (
            ! Schema::hasTable('hrms_employee_disciplinary_actions')
            || ! Schema::hasColumn('hrms_employee_disciplinary_actions', 'remarks')
        ) {
            return 0;
        }

        return (int) DB::table('hrms_employee_disciplinary_actions')
            ->where('remarks', 'like', 'HRMS-DEMO-RECORD%')
            ->count();
    }

    private function countDemoDocuments(): int
    {
        if (! Schema::hasTable('hrms_employee_documents') || ! Schema::hasColumn('hrms_employee_documents', 'fileName')) {
            return 0;
        }

        return (int) DB::table('hrms_employee_documents')
            ->where('fileName', 'like', '%-demo.pdf')
            ->count();
    }

    private function countKnowledgeDemo(): int
    {
        if (! Schema::hasTable('hrms_knowledge_articles') || ! Schema::hasColumn('hrms_knowledge_articles', 'title')) {
            return 0;
        }

        return (int) DB::table('hrms_knowledge_articles')
            ->whereIn('title', self::KNOWLEDGE_DEMO_TITLES)
            ->count();
    }

    private function countJunkDesignations(): int
    {
        if (! Schema::hasTable('hrms_designations')) {
            return 0;
        }

        return (int) DB::table('hrms_designations')
            ->whereIn('name', self::JUNK_DESIGNATION_NAMES)
            ->whereNotExists(function ($q): void {
                $q->selectRaw(1)
                    ->from('hrms_employees')
                    ->whereColumn('hrms_employees.designationId', 'hrms_designations.id');
            })
            ->count();
    }

    private function countUntypedDesignations(): int
    {
        if (! Schema::hasTable('hrms_designations')) {
            return 0;
        }

        return (int) DB::table('hrms_designations')
            ->whereNull('employeeTypeId')
            ->whereNotExists(function ($q): void {
                $q->selectRaw(1)
                    ->from('hrms_designation_employee_types')
                    ->whereColumn('hrms_designation_employee_types.designationId', 'hrms_designations.id');
            })
            ->whereNotExists(function ($q): void {
                $q->selectRaw(1)
                    ->from('hrms_employees')
                    ->whereColumn('hrms_employees.designationId', 'hrms_designations.id');
            })
            ->count();
    }

    private function countJunkWings(): int
    {
        if (! Schema::hasTable('hrms_org_wings')) {
            return 0;
        }

        if (! Schema::hasColumn('hrms_org_wings', 'name')
            && ! Schema::hasColumn('hrms_org_wings', 'code')) {
            return 0;
        }

        return (int) DB::table('hrms_org_wings')
            ->where(function ($q): void {
                if (Schema::hasColumn('hrms_org_wings', 'name')) {
                    $q->whereIn('name', self::JUNK_WING_NAMES);
                }
                if (Schema::hasColumn('hrms_org_wings', 'code')) {
                    $q->orWhereIn('code', self::JUNK_WING_CODES);
                }
            })
            ->count();
    }

    private function deleteMarkerRows(): void
    {
        if (Schema::hasTable('hrms_leave_requests') && Schema::hasColumn('hrms_leave_requests', 'reason')) {
            $requestIds = DB::table('hrms_leave_requests')
                ->where(function ($q): void {
                    $q->where('reason', 'like', '%[HRMS_SEED_LEAVE]%')
                        ->orWhere('reason', 'like', '%[HRMS_SEED_ESS]%');
                })
                ->pluck('id');

            if ($requestIds->isNotEmpty() && Schema::hasTable('hrms_leave_request_segments')) {
                DB::table('hrms_leave_request_segments')->whereIn('leaveRequestId', $requestIds)->delete();
            }

            DB::table('hrms_leave_requests')->whereIn('id', $requestIds)->delete();
        }

        if (Schema::hasTable('hrms_attendance') && Schema::hasColumn('hrms_attendance', 'checkInNote')) {
            DB::table('hrms_attendance')->where('checkInNote', 'ESS demo attendance')->delete();
        }

        if (Schema::hasTable('hrms_jobs') && Schema::hasColumn('hrms_jobs', 'title')) {
            DB::table('hrms_jobs')->where('title', 'like', 'DEMO HRMS — %')->delete();
        }

        if (
            Schema::hasTable('hrms_employee_disciplinary_actions')
            && Schema::hasColumn('hrms_employee_disciplinary_actions', 'remarks')
        ) {
            DB::table('hrms_employee_disciplinary_actions')
                ->where('remarks', 'like', 'HRMS-DEMO-RECORD%')
                ->delete();
        }

        if (Schema::hasTable('hrms_employee_documents') && Schema::hasColumn('hrms_employee_documents', 'fileName')) {
            DB::table('hrms_employee_documents')->where('fileName', 'like', '%-demo.pdf')->delete();
        }

        if (Schema::hasTable('hrms_knowledge_articles') && Schema::hasColumn('hrms_knowledge_articles', 'title')) {
            DB::table('hrms_knowledge_articles')->whereIn('title', self::KNOWLEDGE_DEMO_TITLES)->delete();
        }
    }

    /**
     * @param  list<int>  $ids
     */
    private function purgeEmployees(array $ids): void
    {
        if ($ids === []) {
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
            'hrms_employee_extensions' => 'employeeId',
            'hrms_employee_death_cases' => 'employeeId',
            'hrms_employee_disciplinary_actions' => 'employeeId',
            'hrms_employee_house_requisitions' => 'employeeId',
            'hrms_employee_medical_reimbursements' => 'employeeId',
            'hrms_employee_trainings' => 'employeeId',
            'hrms_deputation_periods' => 'employeeId',
            'hrms_deputation_out' => 'employeeId',
        ];

        if (Schema::hasTable('hrms_leave_request_segments') && Schema::hasTable('hrms_leave_requests')) {
            $requestIds = DB::table('hrms_leave_requests')
                ->whereIn('employeeId', $ids)
                ->pluck('id');
            if ($requestIds->isNotEmpty()) {
                DB::table('hrms_leave_request_segments')->whereIn('leaveRequestId', $requestIds)->delete();
            }
        }

        if (Schema::hasTable('hrms_employee_educations')) {
            $educationIds = DB::table('hrms_employee_educations')
                ->whereIn('employeeId', $ids)
                ->pluck('id');
            if ($educationIds->isNotEmpty()) {
                if (Schema::hasTable('hrms_employee_education_specializations')) {
                    DB::table('hrms_employee_education_specializations')->whereIn('educationId', $educationIds)->delete();
                }
                if (Schema::hasTable('hrms_employee_education_technical_qualifications')) {
                    DB::table('hrms_employee_education_technical_qualifications')->whereIn('educationId', $educationIds)->delete();
                }
            }
        }

        foreach ($childTables as $table => $column) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }
            DB::table($table)->whereIn($column, $ids)->delete();
        }

        foreach (['reportingOfficerId'] as $fk) {
            if (Schema::hasColumn('hrms_employees', $fk)) {
                DB::table('hrms_employees')->whereIn($fk, $ids)->update([$fk => null]);
            }
        }

        DB::table('hrms_employees')->whereIn('id', $ids)->delete();
    }

    /**
     * @param  list<int>  $loginIds
     */
    private function purgeLogins(array $loginIds): void
    {
        if ($loginIds === []) {
            return;
        }

        if (Schema::hasTable('sys_user_roles')) {
            $uidColumn = Schema::hasColumn('sys_user_roles', 'uid')
                ? 'uid'
                : (Schema::hasColumn('sys_user_roles', 'loginId') ? 'loginId' : null);
            if ($uidColumn) {
                DB::table('sys_user_roles')->whereIn($uidColumn, $loginIds)->delete();
            }
        }

        if (Schema::hasTable('login')) {
            $pk = Schema::hasColumn('login', 'loginId') ? 'loginId' : 'id';
            DB::table('login')->whereIn($pk, $loginIds)->delete();
        }
    }

    private function purgeJunkDesignations(): void
    {
        if (! Schema::hasTable('hrms_designations')) {
            return;
        }

        $ids = DB::table('hrms_designations')
            ->whereIn('name', self::JUNK_DESIGNATION_NAMES)
            ->whereNotExists(function ($q): void {
                $q->selectRaw(1)
                    ->from('hrms_employees')
                    ->whereColumn('hrms_employees.designationId', 'hrms_designations.id');
            })
            ->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        // Posts require designationId (NOT NULL) — remove posts tied to junk designations.
        if (Schema::hasTable('hrms_posts') && Schema::hasColumn('hrms_posts', 'designationId')) {
            DB::table('hrms_posts')->whereIn('designationId', $ids)->delete();
        }

        $fkClears = [
            'hrms_employees' => ['designationId'],
            'hrms_employee_postings' => ['designationId'],
        ];

        foreach ($fkClears as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($columns as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }
                DB::table($table)->whereIn($column, $ids)->update([$column => null]);
            }
        }

        if (Schema::hasTable('hrms_designation_employee_types')) {
            DB::table('hrms_designation_employee_types')->whereIn('designationId', $ids)->delete();
        }

        DB::table('hrms_designations')->whereIn('id', $ids)->delete();
    }

    /**
     * Remove unused designations that were never linked to an employment type
     * (legacy NAVTTC master / org-only titles).
     */
    private function purgeUntypedDesignations(): void
    {
        if (! Schema::hasTable('hrms_designations')) {
            return;
        }

        $ids = DB::table('hrms_designations')
            ->whereNull('employeeTypeId')
            ->whereNotExists(function ($q): void {
                $q->selectRaw(1)
                    ->from('hrms_designation_employee_types')
                    ->whereColumn('hrms_designation_employee_types.designationId', 'hrms_designations.id');
            })
            ->whereNotExists(function ($q): void {
                $q->selectRaw(1)
                    ->from('hrms_employees')
                    ->whereColumn('hrms_employees.designationId', 'hrms_designations.id');
            })
            ->when(
                Schema::hasTable('hrms_employee_postings'),
                fn ($q) => $q->whereNotExists(function ($q2): void {
                    $q2->selectRaw(1)
                        ->from('hrms_employee_postings')
                        ->where(function ($inner): void {
                            $inner->whereColumn('hrms_employee_postings.designationId', 'hrms_designations.id');
                        });
                }),
            )
            ->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        if (Schema::hasTable('hrms_posts') && Schema::hasColumn('hrms_posts', 'designationId')) {
            DB::table('hrms_posts')->whereIn('designationId', $ids)->delete();
        }

        DB::table('hrms_designations')->whereIn('id', $ids)->delete();
    }

    private function purgeJunkWings(): void
    {
        if (! Schema::hasTable('hrms_org_wings')) {
            return;
        }

        if (! Schema::hasColumn('hrms_org_wings', 'name')
            && ! Schema::hasColumn('hrms_org_wings', 'code')) {
            return;
        }

        $wingIds = DB::table('hrms_org_wings')
            ->where(function ($q): void {
                if (Schema::hasColumn('hrms_org_wings', 'name')) {
                    $q->whereIn('name', self::JUNK_WING_NAMES);
                }
                if (Schema::hasColumn('hrms_org_wings', 'code')) {
                    $q->orWhereIn('code', self::JUNK_WING_CODES);
                }
            })
            ->pluck('id');
        if ($wingIds->isEmpty()) {
            return;
        }

        // Only delete if no employees / sections hang off them.
        foreach ($wingIds as $wingId) {
            $inUse = false;
            if (Schema::hasColumn('hrms_employees', 'orgWingId')) {
                $inUse = DB::table('hrms_employees')->where('orgWingId', $wingId)->exists();
            }
            if (! $inUse && Schema::hasTable('hrms_org_directors') && Schema::hasColumn('hrms_org_directors', 'wingId')) {
                $inUse = DB::table('hrms_org_directors')->where('wingId', $wingId)->exists();
            }
            if ($inUse) {
                continue;
            }
            DB::table('hrms_org_wings')->where('id', $wingId)->delete();
        }
    }

    /**
     * @param  list<int>  $employeeIds
     */
    private function deleteDemoStorageFolders(array $employeeIds): void
    {
        foreach ($employeeIds as $id) {
            $dir = 'hrms/employees/'.$id;
            try {
                if (Storage::disk('public')->exists($dir)) {
                    Storage::disk('public')->deleteDirectory($dir);
                }
            } catch (\Throwable) {
                // Ignore storage cleanup errors.
            }
        }
    }
}

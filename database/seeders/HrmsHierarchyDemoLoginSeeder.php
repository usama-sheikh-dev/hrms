<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsDepartment;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgSection;
use App\Models\HrmsOrgSection1;
use App\Models\HrmsOrgSection2;
use App\Models\HrmsOrgWing;
use App\Support\HrmsNavttcRoleLevels;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Wireframe-aligned demo logins (username + password) with HQ roles, designations, and organogram placement.
 *
 * Password for all accounts: 11223344 (same as wireframe DEMO_PASSWORD).
 */
class HrmsHierarchyDemoLoginSeeder extends Seeder
{
    public const DEMO_PASSWORD = '11223344';

    public function run(): void
    {
        if (! Schema::hasTable('login') || ! Schema::hasTable('hrms_employees')) {
            return;
        }

        $systemId = (int) config('hrms.system_id', 8);
        $head = HrmsOrgHead::query()->where('externalId', 'org-head')->first();
        if (! $head) {
            if ($this->command) {
                $this->command->warn('HrmsHierarchyDemoLoginSeeder: run HrmsOrgUnitsSeeder first (org-head missing).');
            }

            return;
        }

        $employeeTypeId = (int) (HrmsEmployeeType::query()->where('code', 'full_time')->value('id') ?? 1);
        $departments = [
            'HQ' => (int) (HrmsDepartment::query()->where('code', 'HQ')->value('id') ?? 1),
            'PD' => (int) (HrmsDepartment::query()->where('code', 'PD')->value('id') ?? 1),
            'AF' => (int) (HrmsDepartment::query()->where('code', 'AF')->value('id') ?? 1),
        ];

        $org = $this->resolveOrgIds();
        $managerIds = [];

        $accounts = [
            [
                'username' => 'executive.director',
                'employeeCode' => 'DEMO-ED',
                'firstName' => 'Demo',
                'lastName' => 'Executive Director',
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR,
                'designationTitle' => 'Executive Director',
                'departmentKey' => 'HQ',
                'hrmsRole' => 'HRMS_ADMIN',
                'orgRole' => 'ORG_EXECUTIVE_DIRECTOR',
                'placement' => ['orgHeadId' => $head->id],
            ],
            [
                'username' => 'director.general',
                'employeeCode' => 'DEMO-DG',
                'firstName' => 'Demo',
                'lastName' => 'Director General (P&D)',
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL,
                'designationTitle' => 'Director General (Planning & Development)',
                'departmentKey' => 'PD',
                'hrmsRole' => 'HRMS_HR',
                'orgRole' => 'ORG_DIRECTOR_GENERAL',
                'placement' => [
                    'orgHeadId' => $head->id,
                    'orgWingId' => $org['wingPd'],
                ],
                'managerKey' => 'executive.director',
            ],
            [
                'username' => 'director',
                'employeeCode' => 'DEMO-DIR',
                'firstName' => 'Demo',
                'lastName' => 'Director (NSIS)',
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_DIRECTOR,
                'designationTitle' => 'Director',
                'departmentKey' => 'PD',
                'hrmsRole' => 'HRMS_HR',
                'orgRole' => 'ORG_DIRECTOR',
                'placement' => [
                    'orgHeadId' => $head->id,
                    'orgWingId' => $org['wingPd'],
                    'orgSectionId' => $org['secNsis'],
                ],
                'managerKey' => 'director.general',
            ],
            [
                'username' => 'deputy.director',
                'employeeCode' => 'DEMO-DD',
                'firstName' => 'Demo',
                'lastName' => 'Deputy Director (NSIS)',
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR,
                'designationTitle' => 'Deputy Director',
                'departmentKey' => 'PD',
                'hrmsRole' => 'HRMS_HR',
                'orgRole' => 'ORG_DEPUTY_DIRECTOR',
                'placement' => [
                    'orgHeadId' => $head->id,
                    'orgWingId' => $org['wingPd'],
                    'orgSectionId' => $org['secNsis'],
                    'orgSubSection1Id' => $org['ddNsis'],
                ],
                'managerKey' => 'director',
            ],
            [
                'username' => 'assistant.director',
                'employeeCode' => 'DEMO-AD',
                'firstName' => 'Demo',
                'lastName' => 'Assistant Director (NSIS)',
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR,
                'designationTitle' => 'Assistant Director',
                'departmentKey' => 'PD',
                'hrmsRole' => 'HRMS_HR',
                'orgRole' => 'ORG_ASSISTANT_DIRECTOR',
                'placement' => [
                    'orgHeadId' => $head->id,
                    'orgWingId' => $org['wingPd'],
                    'orgSectionId' => $org['secNsis'],
                    'orgSubSection1Id' => $org['ddNsis'],
                    'orgSubSection2Id' => $org['adNsis'],
                ],
                'managerKey' => 'deputy.director',
            ],
            [
                'username' => 'aao.accounts',
                'employeeCode' => 'DEMO-AAO-A',
                'firstName' => 'Demo',
                'lastName' => 'AAO (Accounts)',
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_ASSISTANT,
                'designationTitle' => 'Assistant',
                'departmentKey' => 'AF',
                'hrmsRole' => 'HRMS_HR',
                'orgRole' => null,
                'placement' => [
                    'orgHeadId' => $head->id,
                    'orgWingId' => $org['wingAf'],
                    'orgSectionId' => $org['secAfFin'],
                ],
                'managerKey' => 'director',
            ],
            [
                'username' => 'aao.finance',
                'employeeCode' => 'DEMO-AAO-F',
                'firstName' => 'Demo',
                'lastName' => 'AAO (Finance)',
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_ASSISTANT,
                'designationTitle' => 'Assistant',
                'departmentKey' => 'AF',
                'hrmsRole' => 'HRMS_HR',
                'orgRole' => null,
                'placement' => [
                    'orgHeadId' => $head->id,
                    'orgWingId' => $org['wingAf'],
                    'orgSectionId' => $org['secAfFin'],
                ],
                'managerKey' => 'director',
            ],
            [
                'username' => 'emp.private-secretary',
                'employeeCode' => 'DEMO-PS',
                'firstName' => 'Demo',
                'lastName' => 'Private Secretary',
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_EMPLOYEE,
                'designationTitle' => 'Private Secretary',
                'departmentKey' => 'PD',
                'hrmsRole' => 'HRMS_EMPLOYEE',
                'orgRole' => null,
                'placement' => [
                    'orgHeadId' => $head->id,
                    'orgWingId' => $org['wingPd'],
                    'orgSectionId' => $org['secNsis'],
                    'orgSubSection1Id' => $org['ddNsis'],
                    'orgSubSection2Id' => $org['adNsis'],
                ],
                'managerKey' => 'assistant.director',
            ],
        ];

        foreach ($accounts as $row) {
            $loginId = $this->upsertLogin($row['username'], $row['firstName'].' '.$row['lastName'], $systemId);
            if ($loginId < 1) {
                continue;
            }

            $this->assignUserRole($loginId, $row['hrmsRole'], $systemId);
            if (filled($row['orgRole'] ?? null)) {
                $this->assignUserRole($loginId, (string) $row['orgRole'], $systemId);
            }

            $deptKey = (string) ($row['departmentKey'] ?? 'PD');
            $fallbackDeptId = $departments[$deptKey] ?? $departments['PD'];
            ['designationId' => $designationId, 'departmentId' => $departmentId] = $this->resolveDesignation(
                (string) $row['designationTitle'],
                $fallbackDeptId,
            );
            $managerId = isset($row['managerKey']) ? ($managerIds[$row['managerKey']] ?? null) : null;

            $employeeId = $this->upsertEmployee(
                $row,
                $loginId,
                $designationId,
                $departmentId,
                $employeeTypeId,
                $managerId,
            );

            if ($employeeId > 0) {
                $managerIds[$row['username']] = $employeeId;
            }
        }

        if ($this->command) {
            $this->command->newLine();
            $this->command->info('Hierarchy demo logins (password for all: '.self::DEMO_PASSWORD.')');
            foreach ($accounts as $row) {
                $this->command->line(sprintf(
                    '  • %-22s  %s  [%s]',
                    $row['username'],
                    $row['designationTitle'],
                    $row['roleLevelCode'],
                ));
            }
        }
    }

    /**
     * @return array{wingPd: ?int, wingAf: ?int, secNsis: ?int, ddNsis: ?int, adNsis: ?int, secAfFin: ?int}
     */
    private function resolveOrgIds(): array
    {
        return [
            'wingPd' => HrmsOrgWing::query()->where('externalId', 'org-wing-pd')->value('id'),
            'wingAf' => HrmsOrgWing::query()->where('externalId', 'org-wing-af')->value('id'),
            'secNsis' => HrmsOrgSection::query()->where('externalId', 'org-sec-pd-nsis')->value('id'),
            'ddNsis' => HrmsOrgSection1::query()->where('externalId', 'org-ss1-pd-nsis-dd')->value('id'),
            'adNsis' => HrmsOrgSection2::query()->where('externalId', 'org-ss2-pd-nsis-ad')->value('id'),
            'secAfFin' => HrmsOrgSection::query()->where('externalId', 'org-sec-af-finance')->value('id'),
        ];
    }

    private function upsertLogin(string $username, string $displayName, int $systemId): int
    {
        $email = strtolower($username).'@hrms.demo';
        $columns = collect(Schema::getColumnListing('login'));

        $payload = [
            'Name' => $displayName,
            'email' => $email,
            'username' => $username,
            'password' => Hash::make(self::DEMO_PASSWORD),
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

        $existing = DB::table('login')->where('username', $username)->value('loginId');
        if ($existing) {
            DB::table('login')->where('loginId', $existing)->update(
                collect($payload)->filter(fn ($v, $k) => $columns->contains($k) && $k !== 'password')->all()
            );
            DB::table('login')->where('loginId', $existing)->update(['password' => Hash::make(self::DEMO_PASSWORD)]);

            return (int) $existing;
        }

        $payload['createdAt'] = now();
        $filtered = collect($payload)->filter(fn ($v, $k) => $columns->contains($k))->all();
        DB::table('login')->insert($filtered);

        return (int) DB::table('login')->where('username', $username)->value('loginId');
    }

    private function assignUserRole(int $loginId, string $roleCode, int $systemId): void
    {
        if (! Schema::hasTable('sys_user_roles') || ! Schema::hasTable('sys_roles')) {
            return;
        }

        $roleId = DB::table('sys_roles')
            ->where('systemId', $systemId)
            ->where('roleCode', $roleCode)
            ->value('roleId');

        if (! $roleId) {
            return;
        }

        $columns = collect(Schema::getColumnListing('sys_user_roles'));
        $payload = [
            'uid' => $loginId,
            'roleId' => (int) $roleId,
            'systemId' => $systemId,
            'scopeId' => null,
            'scopeType' => 'global',
            'assignedBy' => $loginId,
            'assignedAt' => now(),
            'expiresAt' => null,
            'isActive' => 1,
            'notes' => 'HrmsHierarchyDemoLoginSeeder',
            'createdAt' => now(),
            'updatedAt' => now(),
        ];

        DB::table('sys_user_roles')->updateOrInsert(
            [
                'uid' => $loginId,
                'roleId' => (int) $roleId,
                'systemId' => $systemId,
                'scopeType' => 'global',
            ],
            collect($payload)->filter(fn ($v, $k) => $columns->contains($k))->all(),
        );
    }

    /**
     * @return array{designationId: int, departmentId: int}
     */
    private function resolveDesignation(string $title, int $fallbackDepartmentId): array
    {
        $des = HrmsDesignation::query()->where('name', $title)->first();

        if (! $des) {
            $des = HrmsDesignation::query()
                ->where('name', 'like', '%'.explode(' ', $title)[0].'%')
                ->first();
        }

        if (! $des) {
            $des = HrmsDesignation::query()->create([
                'name' => $title,
                'departmentId' => $fallbackDepartmentId,
                'level' => 'HQ',
                'status' => 'active',
            ]);
        }

        return [
            'designationId' => (int) $des->id,
            'departmentId' => (int) $des->departmentId,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function upsertEmployee(
        array $row,
        int $loginId,
        int $designationId,
        int $departmentId,
        int $employeeTypeId,
        ?int $managerId,
    ): int {
        $email = strtolower($row['username']).'@hrms.demo';
        $code = (string) ($row['employeeCode'] ?? 'DEMO-'.substr(strtoupper(preg_replace('/[^A-Z]/', '', $row['lastName'])), 0, 6));

        $attributes = [
            'employeeCode' => $code,
            'firstName' => $row['firstName'],
            'lastName' => $row['lastName'],
            'email' => $email,
            'phone' => '03001234567',
            'departmentId' => $departmentId,
            'designationId' => $designationId,
            'roleLevelCode' => $row['roleLevelCode'],
            'employeeTypeId' => $employeeTypeId,
            'managerId' => $managerId,
            'joiningDate' => now()->subYears(2)->toDateString(),
            'status' => 'active',
            'isActive' => true,
            'userId' => $loginId,
            ...($row['placement'] ?? []),
        ];

        $existing = HrmsEmployee::query()->where('email', $email)->first();
        if ($existing) {
            $existing->fill($attributes);
            $existing->save();

            return (int) $existing->id;
        }

        return (int) HrmsEmployee::query()->create($attributes)->id;
    }
}

<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsEmployeeType;
use App\Models\HrmsOrgHead;
use App\Support\HrmsNavttcRoleLevels;
use Database\Seeders\Concerns\SeedsHrmsWireframeDemoAccounts;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Wireframe leadership demo logins (username + password) with HQ roles, designations, and organogram placement.
 *
 * Employee ESS accounts: {@see HrmsEmployeeDemoLoginSeeder}.
 * Password: {@see DEMO_PASSWORD} (wireframe leadership default; employees use 112233344).
 */
class HrmsHierarchyDemoLoginSeeder extends Seeder
{
    use SeedsHrmsWireframeDemoAccounts;

    public const DEMO_PASSWORD = '11223344';

    public function run(): void
    {
        if (! Schema::hasTable('login') || ! Schema::hasTable('hrms_employees')) {
            return;
        }

        $head = HrmsOrgHead::query()->where('externalId', 'org-head')->first();
        if (! $head) {
            if ($this->command) {
                $this->command->warn('HrmsHierarchyDemoLoginSeeder: run HrmsOrgUnitsSeeder first (org-head missing).');
            }

            return;
        }

        $headId = (int) $head->id;
        $employeeTypeId = (int) (HrmsEmployeeType::query()->where('code', 'regular')->value('id') ?? 1);
        $org = $this->resolveWireframeOrgIds();

        $accounts = [
            [
                'username' => 'executive.director',
                'employeeCode' => 'DEMO-ED',
                'firstName' => 'Demo',
                'lastName' => 'Executive Director',
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR,
                'designationTitle' => 'Executive Director',
                'wingKey' => 'HQ',
                'hrmsRole' => 'HRMS_ADMIN',
                'orgRole' => 'ORG_EXECUTIVE_DIRECTOR',
                'placement' => ['orgHeadId' => $headId],
            ],
            [
                'username' => 'director.general',
                'employeeCode' => 'DEMO-DG',
                'firstName' => 'Demo',
                'lastName' => 'Director General (P&D)',
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL,
                'designationTitle' => 'Director General (Planning & Development)',
                'wingKey' => 'PD',
                'hrmsRole' => 'HRMS_DIRECTOR',
                'orgRole' => 'ORG_DIRECTOR_GENERAL',
                'placement' => [
                    'orgHeadId' => $headId,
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
                'wingKey' => 'PD',
                'hrmsRole' => 'HRMS_DIRECTOR',
                'orgRole' => 'ORG_DIRECTOR',
                'placement' => [
                    'orgHeadId' => $headId,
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
                'wingKey' => 'PD',
                'hrmsRole' => 'HRMS_DIRECTOR',
                'orgRole' => 'ORG_DEPUTY_DIRECTOR',
                'placement' => [
                    'orgHeadId' => $headId,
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
                'wingKey' => 'PD',
                'hrmsRole' => 'HRMS_DIRECTOR',
                'orgRole' => 'ORG_ASSISTANT_DIRECTOR',
                'placement' => [
                    'orgHeadId' => $headId,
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
                'designationTitle' => 'Assistant Accounts Officer',
                'wingKey' => 'AF',
                'hrmsRole' => 'HRMS_HR',
                'orgRole' => null,
                'placement' => [
                    'orgHeadId' => $headId,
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
                'designationTitle' => 'Assistant (Finance)',
                'wingKey' => 'AF',
                'hrmsRole' => 'HRMS_HR',
                'orgRole' => null,
                'placement' => [
                    'orgHeadId' => $headId,
                    'orgWingId' => $org['wingAf'],
                    'orgSectionId' => $org['secAfFin'],
                ],
                'managerKey' => 'director',
            ],
        ];

        $this->seedWireframeDemoAccounts(
            $accounts,
            self::DEMO_PASSWORD,
            'HrmsHierarchyDemoLoginSeeder',
            $employeeTypeId,
        );
    }
}

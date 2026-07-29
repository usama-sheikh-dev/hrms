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
 * Wireframe portal demo logins — exactly one login per HRMS portal role.
 *
 * Usernames: executive.director, director.general, AD1, AD2
 * Password: {@see DEMO_PASSWORD}
 */
class HrmsHierarchyDemoLoginSeeder extends Seeder
{
    use SeedsHrmsWireframeDemoAccounts;

    public const DEMO_PASSWORD = '11223344';

    /** Canonical portal usernames (one per role). */
    public const PORTAL_USERNAMES = [
        'executive.director',
        'director.general',
        'AD1',
        'AD2',
    ];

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
                'fullName' => 'Executive Director',
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR,
                'designationTitle' => 'Executive Director',
                'wingKey' => 'HQ',
                'hrmsRole' => 'HRMS_ADMIN',
                'placement' => ['orgHeadId' => $headId],
            ],
            [
                'username' => 'director.general',
                'employeeCode' => 'DEMO-DG',
                'fullName' => 'Director General',
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL,
                'designationTitle' => 'Director General (Planning & Development)',
                'wingKey' => 'PD',
                'hrmsRole' => 'HRMS_DIRECTOR',
                'placement' => [
                    'orgHeadId' => $headId,
                    'orgWingId' => $org['wingPd'],
                ],
                'managerKey' => 'executive.director',
            ],
            [
                'username' => 'AD1',
                'employeeCode' => 'DEMO-AD1',
                'fullName' => 'AD I',
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_ASSISTANT,
                'designationTitle' => 'Assistant Accounts Officer',
                'wingKey' => 'AF',
                'hrmsRole' => 'HRMS_AD_I',
                'placement' => [
                    'orgHeadId' => $headId,
                    'orgWingId' => $org['wingAf'],
                    'orgSectionId' => $org['secAfFin'],
                ],
                'managerKey' => 'director.general',
            ],
            [
                'username' => 'AD2',
                'employeeCode' => 'DEMO-AD2',
                'fullName' => 'AD II',
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_ASSISTANT,
                'designationTitle' => 'Assistant (Finance)',
                'wingKey' => 'AF',
                'hrmsRole' => 'HRMS_AD_II',
                'placement' => [
                    'orgHeadId' => $headId,
                    'orgWingId' => $org['wingAf'],
                    'orgSectionId' => $org['secAfFin'],
                ],
                'managerKey' => 'director.general',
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

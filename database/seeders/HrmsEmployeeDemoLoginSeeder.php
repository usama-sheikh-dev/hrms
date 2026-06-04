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
 * Wireframe employee-role demo logins only (ESS / HRMS_EMPLOYEE).
 *
 * Source: hrms_wireframe-main/src/auth/clientRoles.ts → EMPLOYEE_DESIGNATIONS.
 * Usernames: emp.<slug> (e.g. emp.driver). Password: {@see DEMO_PASSWORD} (wireframe DEMO_PASSWORD).
 */
class HrmsEmployeeDemoLoginSeeder extends Seeder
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
                $this->command->warn('HrmsEmployeeDemoLoginSeeder: run HrmsOrgUnitsSeeder first (org-head missing).');
            }

            return;
        }

        $org = $this->resolveWireframeOrgIds();
        $placement = $this->defaultEmployeeOrgPlacement((int) $head->id, $org);
        $employeeTypeId = (int) (HrmsEmployeeType::query()->where('code', 'full_time')->value('id') ?? 1);

        /** @var list<array{slug: string, title: string}> $designations */
        $designations = require database_path('seeders/data/wireframe_employee_demo_logins.php');

        $accounts = [];
        foreach ($designations as $index => $row) {
            $slug = (string) $row['slug'];
            $title = (string) $row['title'];
            $accounts[] = [
                'username' => 'emp.'.$slug,
                'employeeCode' => sprintf('DEMO-E%02d', $index + 1),
                'firstName' => 'Demo',
                'lastName' => $title,
                'roleLevelCode' => HrmsNavttcRoleLevels::ROLE_EMPLOYEE,
                'designationTitle' => $title,
                'departmentKey' => 'PD',
                'hrmsRole' => 'HRMS_EMPLOYEE',
                'orgRole' => null,
                'placement' => $placement,
                'managerKey' => 'assistant.director',
            ];
        }

        $this->seedWireframeDemoAccounts(
            $accounts,
            self::DEMO_PASSWORD,
            'HrmsEmployeeDemoLoginSeeder',
            $employeeTypeId,
        );
    }
}

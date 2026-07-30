<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Support\HrmsEmployeeDemoProfileData;
use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgSection;
use App\Models\HrmsOrgSection1;
use App\Models\HrmsOrgSection2;
use App\Models\HrmsOrgWing;
use Database\Seeders\HrmsRolesSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

trait SeedsHrmsWireframeDemoAccounts
{
    /**
     * @param  list<array<string, mixed>>  $accounts
     */
    protected function seedWireframeDemoAccounts(
        array $accounts,
        string $password,
        string $seederNotes,
        int $employeeTypeId,
    ): void {
        $systemId = (int) config('hrms.system_id', 8);
        $head = HrmsOrgHead::query()->where('externalId', 'org-head')->first();
        if (! $head) {
            if ($this->command) {
                $this->command->warn($seederNotes.': run HrmsOrgUnitsSeeder first (org-head missing).');
            }

            return;
        }

        $wings = [
            'HQ' => (int) (HrmsOrgWing::query()->where('externalId', 'org-head')->value('id')
                ?? HrmsOrgWing::query()->orderBy('id')->value('id')
                ?? 0),
            'PD' => (int) (HrmsOrgWing::query()->where('externalId', 'org-wing-pd')->value('id') ?? 0),
            'AF' => (int) (HrmsOrgWing::query()->where('externalId', 'org-wing-af')->value('id') ?? 0),
        ];

        foreach ($accounts as $row) {
            $loginId = $this->upsertDemoLogin(
                (string) $row['username'],
                $this->resolveDemoDisplayName($row),
                $password,
                $systemId,
                isset($row['email']) ? (string) $row['email'] : null,
            );
            if ($loginId < 1) {
                continue;
            }

            $roleCode = trim((string) ($row['hrmsRole'] ?? ''));
            if ($roleCode !== '') {
                $this->assignDemoUserRole($loginId, $roleCode, $systemId, $seederNotes);
            }


            $wingKey = (string) ($row['wingKey'] ?? 'PD');
            $fallbackWingId = $wings[$wingKey] ?? $wings['PD'];
            ['designationId' => $designationId, 'orgWingId' => $orgWingId] = $this->resolveDemoDesignation(
                (string) $row['designationTitle'],
                $fallbackWingId,
            );

            $this->upsertDemoEmployee(
                $row,
                $loginId,
                $designationId,
                $orgWingId,
                $employeeTypeId,
            );
        }

        if ($this->command) {
            $this->command->newLine();
            $this->command->info($seederNotes.' (password for all: '.$password.')');
            foreach ($accounts as $row) {
                $this->command->line(sprintf(
                    '  • %-28s  %s',
                    $row['username'],
                    $row['designationTitle'],
                ));
            }
        }
    }

    /**
     * @return array{wingPd: ?int, wingAf: ?int, secNsis: ?int, ddNsis: ?int, adNsis: ?int, secAfFin: ?int}
     */
    protected function resolveWireframeOrgIds(): array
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

    /**
     * @return array{orgHeadId: int, orgWingId: mixed, orgSectionId: mixed, orgSubSection1Id: mixed, orgSubSection2Id: mixed}
     */
    protected function defaultEmployeeOrgPlacement(int $headId, array $org): array
    {
        return [
            'orgHeadId' => $headId,
            'orgWingId' => $org['wingPd'],
            'orgSectionId' => $org['secNsis'],
            'orgSubSection1Id' => $org['ddNsis'],
            'orgSubSection2Id' => $org['adNsis'],
        ];
    }

    private function upsertDemoLogin(
        string $username,
        string $displayName,
        string $password,
        int $systemId,
        ?string $email = null,
    ): int {
        $email = filled($email) ? strtolower(trim($email)) : strtolower($username).'@hrms.demo';
        $columns = collect(Schema::getColumnListing('login'));

        $payload = [
            'Name' => $displayName,
            'email' => $email,
            'username' => $username,
            'password' => Hash::make($password),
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
            DB::table('login')->where('loginId', $existing)->update(['password' => Hash::make($password)]);

            return (int) $existing;
        }

        $payload['createdAt'] = now();
        $filtered = collect($payload)->filter(fn ($v, $k) => $columns->contains($k))->all();
        DB::table('login')->insert($filtered);

        return (int) DB::table('login')->where('username', $username)->value('loginId');
    }

    private function assignDemoUserRole(int $loginId, string $roleCode, int $systemId, string $seederNotes): void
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

        // Portal access roles are mutually exclusive.
        $portalRoleCodes = HrmsRolesSeeder::portalRoleCodes();
        if (in_array($roleCode, $portalRoleCodes, true) && $columns->contains('isActive')) {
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
            'roleId' => (int) $roleId,
            'systemId' => $systemId,
            'scopeId' => null,
            'scopeType' => 'global',
            'assignedBy' => $loginId,
            'assignedAt' => now(),
            'expiresAt' => null,
            'isActive' => 1,
            'notes' => $seederNotes,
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
     * @param  array<string, mixed>  $row
     */
    private function resolveDemoDisplayName(array $row): string
    {
        return trim((string) ($row['fullName'] ?? ''));
    }

    /**
     * @return array{designationId: int, orgWingId: int}
     */
    private function resolveDemoDesignation(string $title, int $fallbackOrgWingId): array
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
                'orgWingId' => $fallbackOrgWingId > 0 ? $fallbackOrgWingId : null,
                'status' => 'active',
            ]);
        }

        return [
            'designationId' => (int) $des->id,
            'orgWingId' => (int) ($des->orgWingId ?? $fallbackOrgWingId),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function upsertDemoEmployee(
        array $row,
        int $loginId,
        int $designationId,
        int $orgWingId,
        int $employeeTypeId,
    ): int {
        $username = (string) ($row['username'] ?? '');
        $email = filled($row['email'] ?? null)
            ? strtolower(trim((string) $row['email']))
            : strtolower($username).'@hrms.demo';
        $legacyEmail = strtolower($username).'@hrms.demo';
        $code = (string) ($row['employeeCode'] ?? 'DEMO-'.substr(strtoupper(preg_replace('/[^A-Z0-9]/', '', $username)), 0, 6));
        $legacyCode = (string) ($row['legacyEmployeeCode'] ?? '');
        $priorCodes = array_values(array_filter(array_unique([
            $legacyCode,
            ...array_map('strval', $row['priorEmployeeCodes'] ?? []),
        ])));

        $attributes = [
            'employeeCode' => $code,
            'fullName' => $this->resolveDemoDisplayName($row),
            'email' => $email,
            'phone' => filled($row['phone'] ?? null) ? (string) $row['phone'] : '03001234567',
            'orgWingId' => $orgWingId > 0 ? $orgWingId : null,
            'designationId' => $designationId,
            'roleLevelCode' => $row['roleLevelCode'],
            'employeeTypeId' => $employeeTypeId,
            'joiningDate' => now()->subYears(2)->toDateString(),
            'status' => 'active',
            'isActive' => true,
            'uid' => $loginId,
            ...($row['placement'] ?? []),
        ];

        $existing = HrmsEmployee::query()
            ->where(function ($q) use ($code, $email, $legacyEmail, $priorCodes, $loginId): void {
                $q->where('employeeCode', $code)
                    ->orWhere('email', $email)
                    ->orWhere('uid', $loginId);
                if ($legacyEmail !== $email) {
                    $q->orWhere('email', $legacyEmail);
                }
                if ($priorCodes !== []) {
                    $q->orWhereIn('employeeCode', $priorCodes);
                }
            })
            ->first();

        if ($existing) {
            $existing->fill($attributes);
            $existing->save();
            HrmsEmployeeDemoProfileData::applyMissing($existing);

            return (int) $existing->id;
        }

        $employee = HrmsEmployee::query()->create($attributes);
        HrmsEmployeeDemoProfileData::applyMissing($employee);

        return (int) $employee->id;
    }
}

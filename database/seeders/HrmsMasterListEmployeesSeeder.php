<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsQualification;
use App\Models\HrmsDesignation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsOrgRegionalOffice;
use App\Support\HrmsDesignationPlacement;
use App\Support\HrmsNavttcRoleLevels;
use App\Support\HrmsOrganogram;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Seed anonymized employees from Master Data MasterList (BPS/post aligned for analytics).
 */
class HrmsMasterListEmployeesSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        $path = database_path('seeders/data/navttc_master_list_employees.php');
        if (! is_file($path)) {
            $this->command?->warn('HrmsMasterListEmployeesSeeder: run hrms:export-master-list-employees first.');

            return;
        }

        /** @var list<array<string, mixed>> $rows */
        $rows = require $path;
        if ($rows === []) {
            return;
        }

        $previousSkip = HrmsEmployee::$skipDesignationPlacementValidation;
        HrmsEmployee::$skipDesignationPlacementValidation = true;

        try {
            $this->seedRows($rows);
        } finally {
            HrmsEmployee::$skipDesignationPlacementValidation = $previousSkip;
        }
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function seedRows(array $rows): void
    {
        $headId = HrmsOrganogram::headUnitId();
        $defaultTypeId = (int) (HrmsEmployeeType::query()->where('code', 'regular')->value('id') ?? 0);
        $designationCache = [];
        $regionalOfficeCache = [];
        $qualificationCache = [];

        foreach ($rows as $row) {
            $email = (string) ($row['email'] ?? '');
            if ($email === '') {
                continue;
            }

            $sanctionedPost = trim((string) ($row['sanctionedPost'] ?? ''));
            $sanctionedBps = isset($row['sanctionedBps']) ? (int) $row['sanctionedBps'] : null;
            $appointmentMode = (string) ($row['appointmentMode'] ?? 'regular');

            $designationId = $this->resolveDesignationId(
                $sanctionedPost,
                $sanctionedBps,
                $designationCache,
            );

            $employeeTypeId = $this->resolveEmployeeTypeId($appointmentMode) ?? $defaultTypeId;
            $regionalOfficeId = $this->resolveRegionalOfficeId((string) ($row['centre'] ?? ''), $regionalOfficeCache);
            $qualificationId = $this->resolveQualificationId((string) ($row['qualification'] ?? ''), $qualificationCache);

            $attributes = [
                'employeeCode' => (string) ($row['empNumber'] ?? ''),
                'empNumber' => (string) ($row['empNumber'] ?? ''),
                'fullName' => filled($row['fullName'] ?? null)
                    ? trim((string) $row['fullName'])
                    : trim(((string) ($row['firstName'] ?? 'Employee')).' '.((string) ($row['lastName'] ?? ''))),
                'email' => $email,
                'phone' => '0300-'.str_pad((string) ($row['serial'] ?? '0'), 7, '0', STR_PAD_LEFT),
                'gender' => filled($row['gender'] ?? null) ? (string) $row['gender'] : null,
                'designationId' => $designationId,
                'roleLevelCode' => $this->inferRoleLevelCode($sanctionedPost, $sanctionedBps),
                'employeeTypeId' => $employeeTypeId > 0 ? $employeeTypeId : null,
                'qualificationId' => $qualificationId,
                'orgHeadId' => $headId,
                'joiningDate' => now()->subYears(3)->toDateString(),
                'status' => 'active',
                'isActive' => true,
            ];

            $designation = $designationId
                ? HrmsDesignation::query()->find($designationId)
                : null;

            if ($designation && HrmsDesignationPlacement::hasStoredPlacement($designation)) {
                foreach (HrmsDesignationPlacement::fromRecord($designation) as $field => $value) {
                    if (filled($value)) {
                        $attributes[$field] = $value;
                    }
                }
                if (filled($designation->roleLevelCode)) {
                    $attributes['roleLevelCode'] = $designation->roleLevelCode;
                }
            } elseif ($regionalOfficeId) {
                $attributes['orgRegionalOfficeId'] = $regionalOfficeId;
            }

            HrmsEmployee::query()->updateOrCreate(
                ['email' => $email],
                $attributes,
            );
        }

        HrmsEmployee::query()
            ->where(function ($q): void {
                $q->where('email', 'like', '%@hrms.demo')
                    ->orWhere('email', 'like', '%@hrms-sample.local');
            })
            ->where('email', 'not like', '%@hrms-analytics.local')
            ->where(function ($q): void {
                $q->whereNull('uid')->orWhere('uid', 0);
            })
            ->update(['isActive' => false]);

        // ESS demo logins (uid linked) must stay active for employee self-service.
        HrmsEmployee::query()
            ->where(function ($q): void {
                $q->where('email', 'like', '%@hrms.demo')
                    ->orWhere('email', 'like', '%@hrms-sample.local');
            })
            ->where('uid', '>', 0)
            ->update(['isActive' => true]);

        $this->command?->info('HrmsMasterListEmployeesSeeder: synced '.count($rows).' MasterList employees (unlinked demo accounts deactivated for analytics).');
    }

    /**
     * @param  array<string, int>  $cache
     */
    private function resolveDesignationId(string $title, ?int $bps, array &$cache): ?int
    {
        $title = trim($title);
        if ($title === '') {
            return null;
        }

        $key = mb_strtolower($title).'|'.($bps ?? 'na');
        if (isset($cache[$key])) {
            return $cache[$key];
        }

        $payScaleGrade = $bps !== null ? 'BPS-'.$bps : null;

        $designation = HrmsDesignation::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($title)])
            ->first();

        if ($designation) {
            if ($payScaleGrade !== null && $designation->payScaleGrade !== $payScaleGrade) {
                $designation->payScaleGrade = $payScaleGrade;
                $designation->save();
            }

            return $cache[$key] = (int) $designation->id;
        }

        $created = HrmsDesignation::query()->create([
            'name' => mb_substr($title, 0, 100),
            'payScaleGrade' => $payScaleGrade,
            'status' => 'active',
            'orgHeadId' => HrmsOrganogram::headUnitId(),
        ]);

        return $cache[$key] = (int) $created->id;
    }

    private function resolveEmployeeTypeId(string $mode): ?int
    {
        $code = match ($mode) {
            'deputation' => 'deputation',
            'contract' => 'pps_1_year',
            'charge' => 'acting_charge',
            default => 'regular',
        };

        $id = HrmsEmployeeType::query()->where('code', $code)->value('id');

        return $id ? (int) $id : null;
    }

    /**
     * @param  array<string, int|null>  $cache
     */
    private function resolveRegionalOfficeId(string $centre, array &$cache): ?int
    {
        $centre = trim($centre);
        if ($centre === '' || stripos($centre, 'HQ') !== false) {
            return null;
        }

        if (isset($cache[$centre])) {
            return $cache[$centre];
        }

        $name = preg_replace('/^RO,\s*/i', '', $centre) ?? $centre;
        $officeId = HrmsOrgRegionalOffice::query()
            ->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower(trim($name)).'%'])
            ->value('id');

        return $cache[$centre] = $officeId ? (int) $officeId : null;
    }

    /**
     * @param  array<string, int|null>  $cache
     */
    private function resolveQualificationId(string $qualification, array &$cache): ?int
    {
        $qualification = trim($qualification);
        if ($qualification === '') {
            return null;
        }

        $key = mb_strtolower($qualification);
        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }

        $id = HrmsQualification::query()
            ->whereRaw('LOWER(name) = ?', [$key])
            ->value('id');

        return $cache[$key] = $id ? (int) $id : null;
    }

    private function inferRoleLevelCode(string $postName, ?int $bps): ?string
    {
        $post = strtolower(trim($postName));

        return match (true) {
            str_contains($post, 'executive director') => HrmsNavttcRoleLevels::ROLE_EXECUTIVE_DIRECTOR,
            str_contains($post, 'director general') => HrmsNavttcRoleLevels::ROLE_DIRECTOR_GENERAL,
            str_contains($post, 'deputy director') => HrmsNavttcRoleLevels::ROLE_DEPUTY_DIRECTOR,
            str_contains($post, 'assistant director') => HrmsNavttcRoleLevels::ROLE_ASSISTANT_DIRECTOR,
            str_contains($post, 'director') && ! str_contains($post, 'general') && ! str_contains($post, 'deputy') && ! str_contains($post, 'assistant') => HrmsNavttcRoleLevels::ROLE_DIRECTOR,
            $post === 'assistant' || str_starts_with($post, 'assistant ') => HrmsNavttcRoleLevels::ROLE_ASSISTANT,
            default => null,
        };
    }
}

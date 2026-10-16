<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsQualification;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Models\Province;
use App\Services\HrmsEmployeeFileNumber;
use Carbon\Carbon;

final class HrmsEmployeeDemoProfileData
{
    /** @var list<string>|null */
    private static ?array $provinceIds = null;

    /** @var list<int>|null */
    private static ?array $qualificationIds = null;

    /**
     * Fill missing personal / service fields for demo and wireframe employees.
     *
     * @return list<string> Updated field names
     */
    public static function applyMissing(HrmsEmployee $employee, bool $force = false): array
    {
        $employee->loadMissing(['employeeType', 'designation']);
        $seed = (int) $employee->id;
        $updates = [];

        if ($force || blank($employee->cnic)) {
            $updates['cnic'] = self::cnicForSeed($seed);
        }

        if ($force || blank($employee->dateOfBirth)) {
            $updates['dateOfBirth'] = self::dateOfBirthForSeed($seed);
        }

        if ($force || blank($employee->gender)) {
            $updates['gender'] = self::genderForSeed($seed);
        }

        if ($force || blank($employee->address)) {
            $updates['address'] = self::addressForSeed($seed);
        }

        if ($force || blank($employee->phone)) {
            $updates['phone'] = self::phoneForSeed($seed);
        }

        if ($force || blank($employee->empNumber) || ! HrmsEmployeeFileNumber::isStandardFormat((string) $employee->empNumber)) {
            $updates['empNumber'] = self::empNumberForSeed($employee);
        }

        if ($force || blank($employee->specialization)) {
            $updates['specialization'] = self::specializationForSeed($seed, $employee);
        }

        $provinceId = self::provinceIdForSeed($seed);
        if ($provinceId && ($force || blank($employee->domicileProvinceId))) {
            $updates['domicileProvinceId'] = $provinceId;
        }

        $qualificationId = self::qualificationIdForSeed($seed);
        if ($qualificationId && ($force || blank($employee->qualificationId))) {
            $updates['qualificationId'] = $qualificationId;
        }

        if ($updates === []) {
            return [];
        }

        $employee->fill($updates);
        $employee->save();

        $dob = $employee->dateOfBirth;
        $type = $employee->employeeType;
        $typeForm = [];
        if ($type instanceof HrmsEmployeeType && blank(HrmsEmployeeTypeDetail::endDateString($employee))) {
            $terms = HrmsEmployeeTypeTerms::resolve($type, $dob, $employee->joiningDate);
            if (filled($terms['dateOfRetirement'] ?? null)) {
                $typeForm['dateOfRetirement'] = $terms['dateOfRetirement'];
                $updates['dateOfRetirement'] = $terms['dateOfRetirement'];
            }
            if (filled($terms['duration'] ?? null) && blank(HrmsEmployeeTypeDetail::durationLabel($employee))) {
                $updates['duration'] = $terms['duration'];
            }
        }

        if ($typeForm !== []) {
            app(HrmsEmployeeTypeDetailWriter::class)->syncFromEmployeeForm(
                $employee->refresh(),
                $typeForm,
            );
        }

        return array_keys($updates);
    }

    public static function cnicForSeed(int $seed): string
    {
        $middle = str_pad((string) ($seed % 10_000_000), 7, '0', STR_PAD_LEFT);
        $check = (($seed % 8) + 1);

        return sprintf('35201-%s-%d', $middle, $check);
    }

    public static function dateOfBirthForSeed(int $seed): string
    {
        $age = 28 + ($seed % 22);

        return Carbon::today()->subYears($age)->subDays($seed % 180)->toDateString();
    }

    public static function genderForSeed(int $seed): int
    {
        // Prefer tbl_ref_gender ids; fall back to Male=1 / Female=2.
        $femaleId = \App\Models\RefGender::idFor('female') ?? 2;
        $maleId = \App\Models\RefGender::idFor('male') ?? 1;

        return ($seed % 3) === 0 ? $femaleId : $maleId;
    }

    public static function phoneForSeed(int $seed): string
    {
        return sprintf('030%d-%07d', $seed % 10, 1_000_000 + ($seed % 9_000_000));
    }

    public static function empNumberForSeed(HrmsEmployee $employee): string
    {
        return HrmsEmployeeFileNumber::ensureStandard(
            filled($employee->empNumber) ? (string) $employee->empNumber : null
        );
    }

    public static function addressForSeed(int $seed): string
    {
        $streets = [
            'House 12, Street 4, G-9/2, Islamabad',
            'Plot 45, Model Town, Lahore, Punjab',
            'Flat 3B, Askari Towers, Rawalpindi',
            'H.No. 78, University Road, Peshawar, KPK',
            'Sector B, Naval Housing, Karachi, Sindh',
            'Mohallah Shah Faisal, Quetta, Balochistan',
            'Civic Centre, Satellite Town, Gujranwala',
            'Block C, Hayatabad, Peshawar',
        ];

        return $streets[$seed % count($streets)];
    }

    public static function specializationForSeed(int $seed, HrmsEmployee $employee): string
    {
        if (filled($employee->designation?->name)) {
            return (string) $employee->designation->name;
        }

        $options = [
            'Public Administration',
            'Finance & Accounts',
            'Human Resource Management',
            'Information Technology',
            'Technical & Vocational Education',
            'Project Management',
            'Office Management',
        ];

        return $options[$seed % count($options)];
    }

    public static function provinceIdForSeed(int $seed): ?int
    {
        $ids = self::provinceIds();
        if ($ids === []) {
            return null;
        }

        return (int) $ids[$seed % count($ids)];
    }

    public static function qualificationIdForSeed(int $seed): ?int
    {
        $ids = self::qualificationIds();
        if ($ids === []) {
            return null;
        }

        return (int) $ids[$seed % count($ids)];
    }

    /** @return list<int> */
    private static function provinceIds(): array
    {
        if (self::$provinceIds === null) {
            self::$provinceIds = Province::query()
                ->orderBy('provinceName')
                ->pluck('provinceId')
                ->map(fn ($id): int => (int) $id)
                ->all();
        }

        return self::$provinceIds;
    }

    /** @return list<int> */
    private static function qualificationIds(): array
    {
        if (self::$qualificationIds === null) {
            self::$qualificationIds = HrmsQualification::query()
                ->where('active', 1)
                ->orderBy('index_no')
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();
        }

        return self::$qualificationIds;
    }
}

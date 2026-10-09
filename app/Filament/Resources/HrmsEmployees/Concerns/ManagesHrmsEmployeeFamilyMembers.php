<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsEmployees\Concerns;

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeFamilyMember;
use App\Models\RefGender;
use Carbon\Carbon;
use Illuminate\Support\Str;

trait ManagesHrmsEmployeeFamilyMembers
{
    /**
     * @var array<string, array{dbId: string, name: string, dateOfBirth: string, gender: string, relationship: string}>
     */
    public array $familyMemberRows = [];

    /**
     * Kept for backwards compatibility. Family Tree UI now adds/removes rows in Alpine
     * (instant) and syncs via $wire.entangle('familyMemberRows') on Save.
     */
    public function addFamilyMember(): void
    {
        $key = 'fm_'.Str::lower(Str::random(8));
        $this->familyMemberRows[$key] = [
            'dbId' => '',
            'name' => '',
            'dateOfBirth' => '',
            'gender' => '',
            'relationship' => '',
        ];
    }

    public function removeFamilyMember(string $key): void
    {
        unset($this->familyMemberRows[$key]);
    }

    public function hydrateFamilyMembersFromEmployee(HrmsEmployee $employee): void
    {
        $this->familyMemberRows = [];

        $records = $employee->relationLoaded('familyMembers')
            ? $employee->familyMembers
            : $employee->familyMembers()->get();

        foreach ($records as $record) {
            $key = 'fm_'.Str::lower(Str::random(8));
            $this->familyMemberRows[$key] = [
                'dbId' => (string) $record->id,
                'name' => (string) ($record->name ?? ''),
                'dateOfBirth' => $record->dateOfBirth?->format('d-m-Y') ?? '',
                'gender' => (string) ($record->gender ?? ''),
                'relationship' => (string) ($record->relationship ?? ''),
            ];
        }
    }

    protected function validateFamilyMembers(): void
    {
        $allowedGenders = RefGender::allowedStorageValues();
        $allowedRelationships = array_keys(HrmsEmployeeFamilyMember::relationshipOptions());

        foreach ($this->familyMemberRows as $key => $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $dob = trim((string) ($row['dateOfBirth'] ?? ''));
            $gender = trim((string) ($row['gender'] ?? ''));
            $relationship = trim((string) ($row['relationship'] ?? ''));

            if ($name === '' && $dob === '' && $gender === '' && $relationship === '') {
                continue;
            }

            if ($name === '') {
                $this->addError('familyMemberRows.'.$key.'.name', __('Name is required for a family member row.'));
            }

            if ($relationship === '') {
                $this->addError('familyMemberRows.'.$key.'.relationship', __('Relationship is required.'));
            } elseif (! in_array($relationship, $allowedRelationships, true)) {
                $this->addError('familyMemberRows.'.$key.'.relationship', __('Select a valid relationship.'));
            }

            if ($gender !== '' && ! in_array($gender, $allowedGenders, true)) {
                $this->addError('familyMemberRows.'.$key.'.gender', __('Select a valid gender.'));
            }

            if ($dob !== '' && $this->parseFamilyMemberDate($dob) === null) {
                $this->addError('familyMemberRows.'.$key.'.dateOfBirth', __('Enter a valid date (dd-mm-yyyy).'));
            }
        }
    }

    protected function syncFamilyMembersForEmployee(HrmsEmployee $employee): void
    {
        $employeeId = (int) $employee->getKey();
        $keptIds = [];
        $sortOrder = 0;

        foreach ($this->familyMemberRows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $dob = trim((string) ($row['dateOfBirth'] ?? ''));
            $gender = trim((string) ($row['gender'] ?? ''));
            $relationship = trim((string) ($row['relationship'] ?? ''));

            if ($name === '' && $dob === '' && $gender === '' && $relationship === '') {
                continue;
            }

            $payload = [
                'employeeId' => $employeeId,
                'name' => $name,
                'dateOfBirth' => $this->parseFamilyMemberDate($dob),
                'gender' => $gender !== '' ? RefGender::idFor($gender) : null,
                'relationship' => $relationship !== '' ? $relationship : null,
                'sortOrder' => $sortOrder++,
            ];

            $dbId = trim((string) ($row['dbId'] ?? ''));
            if ($dbId !== '' && ctype_digit($dbId)) {
                HrmsEmployeeFamilyMember::query()
                    ->whereKey((int) $dbId)
                    ->where('employeeId', $employeeId)
                    ->update($payload);
                $keptIds[] = (int) $dbId;
            } else {
                $created = HrmsEmployeeFamilyMember::query()->create($payload);
                $keptIds[] = (int) $created->getKey();
            }
        }

        HrmsEmployeeFamilyMember::query()
            ->where('employeeId', $employeeId)
            ->when($keptIds !== [], fn ($q) => $q->whereNotIn('id', $keptIds))
            ->delete();
    }

    protected function parseFamilyMemberDate(?string $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        $value = trim((string) $value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }

        try {
            return Carbon::createFromFormat('d-m-Y', $value)->format('Y-m-d');
        } catch (\Throwable) {
            try {
                return Carbon::parse($value)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }
    }
}

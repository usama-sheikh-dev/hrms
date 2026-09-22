<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeFamilyMember;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\Response;

final class HrmsHospitalRegistrationFormService
{
    public function download(HrmsEmployee $employee): Response
    {
        $data = $this->viewData($employee);
        $safeName = preg_replace('/[^A-Za-z0-9_\-]+/', '-', (string) ($data['fileNumber'] ?: $employee->id)) ?: (string) $employee->id;
        $filename = 'hospital-registration-'.$safeName.'.pdf';

        return Pdf::loadView('filament.resources.hrms.employees.hospital-registration-form', [
            ...$data,
            'forPdf' => true,
        ])
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }

    /**
     * @return array{
     *     employeeId: int,
     *     fileNumber: string,
     *     fullName: string,
     *     fatherName: string,
     *     designation: string,
     *     payScale: string,
     *     cnic: string,
     *     presentAddress: string,
     *     familyMembers: list<array{name: string, age: string, gender: string, relationship: string}>,
     *     issuedAtLabel: string,
     *     emblemPath: string,
     *     logoPath: string,
     *     emblemUrl: string,
     *     logoUrl: string
     * }
     */
    public function viewData(HrmsEmployee $employee): array
    {
        $employee->loadMissing(['designation', 'familyMembers']);

        $familyMembers = $employee->familyMembers
            ->map(function (HrmsEmployeeFamilyMember $member): array {
                $age = '';
                if ($member->dateOfBirth) {
                    $age = (string) Carbon::parse($member->dateOfBirth)->age;
                }

                return [
                    'name' => trim((string) $member->name),
                    'age' => $age,
                    'gender' => HrmsEmployeeFamilyMember::genderLabel($member->gender),
                    'relationship' => HrmsEmployeeFamilyMember::relationshipLabel($member->relationship),
                ];
            })
            ->sortByDesc(static function (array $member): int {
                return filled($member['age'] ?? null) ? (int) $member['age'] : -1;
            })
            ->values()
            ->all();

        while (count($familyMembers) < 6) {
            $familyMembers[] = [
                'name' => '',
                'age' => '',
                'gender' => '',
                'relationship' => '',
            ];
        }

        $fileNumber = trim((string) ($employee->empNumber ?: $employee->employeeCode ?: ''));
        $fileNumber = trim((string) preg_replace('/^F\.?\s*NO\.?\s*/i', '', $fileNumber));

        return [
            'employeeId' => (int) $employee->id,
            'fileNumber' => $fileNumber,
            'fullName' => trim((string) ($employee->full_name ?: $employee->fullName ?: '')),
            'fatherName' => trim((string) ($employee->fatherName ?: '')),
            'designation' => trim((string) ($employee->designation?->name ?: '')),
            'payScale' => trim((string) ($employee->resolvedPayScaleGrade() ?: '')),
            'cnic' => trim((string) ($employee->cnic ?: '')),
            'presentAddress' => trim((string) ($employee->address ?: $employee->permanentAddress ?: '')),
            'familyMembers' => $familyMembers,
            'issuedAtLabel' => now()->format('j F, Y'),
            'emblemPath' => public_path('images/hrms/pakistan-emblem.jpeg'),
            'logoPath' => public_path('images/hrms/navttc-logo.jpeg'),
            'emblemUrl' => asset('images/hrms/pakistan-emblem.jpeg'),
            'logoUrl' => asset('images/hrms/navttc-logo.jpeg'),
        ];
    }
}

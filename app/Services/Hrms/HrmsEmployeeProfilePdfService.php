<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsDeputation;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeAppointmentPeriod;
use App\Models\HrmsEmployeeDeathCase;
use App\Models\HrmsEmployeeDisciplinaryAction;
use App\Models\HrmsEmployeeDocument;
use App\Models\HrmsEmployeeEducation;
use App\Models\HrmsEmployeeHouseRequisition;
use App\Models\HrmsEmployeeMedicalReimbursement;
use App\Models\HrmsEmployeePosting;
use App\Models\HrmsEmployeeServiceRecord;
use App\Models\HrmsEmployeeTraining;
use App\Models\HrmsEmployeeTransfer;
use App\Support\HrmsDeathCaseOptions;
use App\Support\HrmsDisciplinaryPenalties;
use App\Support\HrmsEmployeeEmploymentEnd;
use App\Support\HrmsEmployeeOrgPlacement;
use App\Support\HrmsEmployeeProfilePdfSections;
use App\Support\HrmsEmployeeViewData;
use App\Support\HrmsHouseRequisitionOptions;
use App\Support\HrmsMedicalReimbursementOptions;
use App\Support\HrmsOfficeScope;
use App\Support\HrmsPostingChargeTypes;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

final class HrmsEmployeeProfilePdfService
{
    private const EMPTY = 'N/A';

    /**
     * @param  list<string>  $sections
     */
    public function download(HrmsEmployee $employee, array $sections): Response
    {
        $data = $this->viewData($employee, $sections);
        $filename = $this->filename($employee, $data);

        return Pdf::loadView('filament.resources.hrms.employees.employee-profile-cv-pdf', $data)
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }

    /**
     * Write the PDF to an absolute path (used by the queue worker).
     *
     * @param  list<string>  $sections
     */
    public function write(string $absolutePath, HrmsEmployee $employee, array $sections): void
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(0);

        $data = $this->viewData($employee, $sections);
        $pdf = Pdf::loadView('filament.resources.hrms.employees.employee-profile-cv-pdf', $data)
            ->setPaper('a4', 'portrait');

        $directory = dirname($absolutePath);
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        file_put_contents($absolutePath, $pdf->output());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function filename(HrmsEmployee $employee, ?array $data = null): string
    {
        $code = (string) (($data['header']['employeeCode'] ?? null) ?: $employee->employeeCode ?: '');
        $safe = preg_replace(
            '/[^A-Za-z0-9_\-]+/',
            '-',
            $code !== '' && $code !== self::EMPTY ? $code : (string) $employee->id,
        ) ?: (string) $employee->id;

        return 'employee-profile-'.$safe.'.pdf';
    }

    /**
     * @param  list<string>  $sections
     * @return array<string, mixed>
     */
    public function viewData(HrmsEmployee $employee, array $sections): array
    {
        $employee->loadMissing(HrmsEmployeeViewData::relations());
        $sections = HrmsEmployeeProfilePdfSections::sanitize($sections);

        $designationLabel = $employee->designation
            ? trim($employee->designation->name.(filled($employee->designation->payScaleGrade) ? ' — '.$employee->designation->payScaleGrade : ''))
            : self::EMPTY;

        $isActive = $employee->isCurrentlyActive();
        $placementPath = HrmsEmployeeOrgPlacement::formatPlacementPath(
            $employee->orgHeadId,
            $employee->orgRegionalOfficeId ?? null,
            $employee->orgSubOfficeId ?? null,
            $employee->orgWingId,
            $employee->orgSectionId,
            $employee->orgSubSection1Id,
            $employee->orgSubSection2Id,
        );
        $employmentEndsIn = HrmsEmployeeEmploymentEnd::summarize($employee)['label'] ?? self::EMPTY;

        $sectionMeta = collect(HrmsEmployeeProfilePdfSections::catalog())
            ->keyBy('key')
            ->all();

        $payload = [
            'sections' => $sections,
            'sectionMeta' => $sectionMeta,
            'generatedAt' => now()->format('d F Y, H:i'),
            'emptyValue' => self::EMPTY,
            'header' => [
                'name' => $this->display(HrmsEmployeeViewData::headingName($employee)),
                'employeeCode' => $this->display($employee->employeeCode),
                'designation' => $this->display($designationLabel !== self::EMPTY ? $designationLabel : null),
                'employeeType' => $this->display($employee->employeeType?->name),
                'email' => $this->display($employee->email ?: $employee->officialEmail),
                'phone' => $this->display($employee->phone),
                'status' => $isActive ? __('Active') : __('Inactive'),
                'isActive' => $isActive,
            ],
            'profilePhotoDataUri' => $this->profilePhotoDataUri($employee),
        ];

        if (in_array(HrmsEmployeeProfilePdfSections::PERSONAL, $sections, true)) {
            $payload['personalFields'] = $this->personalFields($employee);
        }

        if (in_array(HrmsEmployeeProfilePdfSections::EMPLOYMENT, $sections, true)) {
            $payload['employmentFields'] = $this->employmentFields(
                $employee,
                $designationLabel,
                $placementPath,
                $employmentEndsIn,
            );
        }

        if (in_array(HrmsEmployeeProfilePdfSections::POSTING, $sections, true)) {
            $payload['postingRows'] = $this->postingRows($employee);
        }

        if (in_array(HrmsEmployeeProfilePdfSections::SERVICE_RECORDS, $sections, true)) {
            $payload['serviceRecordRows'] = $this->serviceRecordRows($employee);
        }

        if (in_array(HrmsEmployeeProfilePdfSections::EDUCATION, $sections, true)) {
            $payload['educationRows'] = $this->educationRows($employee);
        }

        if (in_array(HrmsEmployeeProfilePdfSections::TRAINING, $sections, true)) {
            $payload['trainingRows'] = $this->trainingRows($employee);
        }

        if (in_array(HrmsEmployeeProfilePdfSections::TRANSFER, $sections, true)) {
            $payload['transferRows'] = $this->transferRows($employee);
        }

        if (in_array(HrmsEmployeeProfilePdfSections::DEPUTATION, $sections, true)) {
            $payload['deputationRows'] = $this->deputationRows($employee);
        }

        if (in_array(HrmsEmployeeProfilePdfSections::DISCIPLINARY, $sections, true)) {
            $payload['disciplinaryRows'] = $this->disciplinaryRows($employee);
        }

        if (in_array(HrmsEmployeeProfilePdfSections::EXTENSION, $sections, true)) {
            $payload['extensionRows'] = $this->extensionRows($employee);
        }

        if (in_array(HrmsEmployeeProfilePdfSections::DOCUMENTS, $sections, true)) {
            $payload['documentRows'] = $this->documentRows($employee);
        }

        if (in_array(HrmsEmployeeProfilePdfSections::DEATH_CASE, $sections, true)) {
            $payload['deathCaseRows'] = $this->deathCaseRows($employee);
        }

        if (in_array(HrmsEmployeeProfilePdfSections::HOUSE_REQUISITION, $sections, true)) {
            $payload['houseRequisitionRows'] = $this->houseRequisitionRows($employee);
        }

        if (in_array(HrmsEmployeeProfilePdfSections::MEDICAL_REIMBURSEMENT, $sections, true)) {
            $payload['medicalReimbursementRows'] = $this->medicalReimbursementRows($employee);
        }

        return $payload;
    }

    /**
     * Always returns a data URI so the PDF header never looks empty.
     * Uses a passport-ratio crop when a photo exists; otherwise an initials placeholder.
     */
    private function profilePhotoDataUri(HrmsEmployee $employee): string
    {
        $relative = is_string($employee->profilePhoto) ? trim((string) $employee->profilePhoto) : '';
        if ($relative !== '') {
            $absolute = null;
            $disk = Storage::disk('public');
            if ($disk->exists($relative)) {
                $absolute = $disk->path($relative);
            } else {
                $fallback = storage_path('app/public/'.ltrim($relative, '/\\'));
                if (is_file($fallback)) {
                    $absolute = $fallback;
                }
            }

            if ($absolute !== null && is_file($absolute)) {
                $circular = $this->circularProfilePhotoPng($absolute);
                if ($circular !== null) {
                    return 'data:image/png;base64,'.base64_encode($circular);
                }

                $contents = @file_get_contents($absolute);
                if ($contents !== false && $contents !== '') {
                    $mime = @mime_content_type($absolute) ?: 'image/jpeg';

                    return 'data:'.$mime.';base64,'.base64_encode($contents);
                }
            }
        }

        $default = $this->defaultAvatarPng($employee);
        if ($default !== null) {
            return 'data:image/png;base64,'.base64_encode($default);
        }

        // Last-resort static asset if GD is unavailable.
        $noImage = public_path('images/no-image.png');
        if (is_file($noImage)) {
            $contents = @file_get_contents($noImage);
            if ($contents !== false && $contents !== '') {
                return 'data:image/png;base64,'.base64_encode($contents);
            }
        }

        return '';
    }

    /**
     * Circular branded avatar with employee initials (used when no profile photo exists).
     */
    private function defaultAvatarPng(HrmsEmployee $employee): ?string
    {
        if (! function_exists('imagecreatetruecolor') || ! function_exists('imagepng')) {
            return null;
        }

        $size = 220;
        $image = imagecreatetruecolor($size, $size);
        if ($image === false) {
            return null;
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);
        $clear = imagecolorallocatealpha($image, 0, 0, 0, 127);
        imagefilledrectangle($image, 0, 0, $size, $size, $clear);

        $fill = imagecolorallocate($image, 30, 58, 95);
        imagefilledellipse($image, (int) floor($size / 2), (int) floor($size / 2), $size, $size, $fill);

        imagealphablending($image, true);
        $textColor = imagecolorallocate($image, 232, 237, 248);
        $initials = $this->avatarInitials($employee);
        $this->drawScaledInitials($image, $initials, $size, $size, $textColor, $fill);

        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();
        imagepng($image, null, 6);
        $png = ob_get_clean();
        imagedestroy($image);

        return is_string($png) && $png !== '' ? $png : null;
    }

    /**
     * @param  \GdImage|resource  $image
     */
    private function drawScaledInitials(
        mixed $image,
        string $initials,
        int $canvasW,
        int $canvasH,
        mixed $textColor,
        mixed $bgColor,
    ): void {
        $font = 5;
        $pad = 2;
        $charW = imagefontwidth($font);
        $charH = imagefontheight($font);
        $textW = max(1, ($charW * strlen($initials)) + ($pad * 2));
        $textH = $charH + ($pad * 2);

        $tiny = imagecreatetruecolor($textW, $textH);
        if ($tiny === false) {
            return;
        }

        imagefilledrectangle($tiny, 0, 0, $textW, $textH, $bgColor);
        imagestring($tiny, $font, $pad, $pad, $initials, $textColor);

        $targetW = (int) floor($canvasW * 0.48);
        $targetH = (int) floor($canvasH * 0.40);
        $dstX = (int) floor(($canvasW - $targetW) / 2);
        $dstY = (int) floor(($canvasH - $targetH) / 2) - 2;
        imagecopyresampled($image, $tiny, $dstX, $dstY, 0, 0, $targetW, $targetH, $textW, $textH);
        imagedestroy($tiny);
    }

    private function avatarInitials(HrmsEmployee $employee): string
    {
        $name = trim((string) (HrmsEmployeeViewData::headingName($employee) ?: $employee->fullName ?: ''));
        if ($name === '' || $name === self::EMPTY) {
            $code = trim((string) ($employee->employeeCode ?? ''));

            return $code !== '' ? strtoupper(mb_substr($code, 0, 2)) : 'NA';
        }

        $parts = preg_split('/\s+/u', $name) ?: [];
        $parts = array_values(array_filter($parts, static fn ($part): bool => is_string($part) && $part !== ''));
        if ($parts === []) {
            return 'NA';
        }

        if (count($parts) === 1) {
            return strtoupper(mb_substr($parts[0], 0, 2));
        }

        return strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[array_key_last($parts)], 0, 1));
    }

    /**
     * Build a circular PNG (transparent corners) so DomPDF can render a round avatar
     * inside the circular header frame.
     */
    private function circularProfilePhotoPng(string $absolutePath): ?string
    {
        if (! function_exists('imagecreatetruecolor') || ! function_exists('imagepng')) {
            return null;
        }

        $binary = @file_get_contents($absolutePath);
        if ($binary === false || $binary === '') {
            return null;
        }

        $source = @imagecreatefromstring($binary);
        if ($source === false) {
            return null;
        }

        $srcW = imagesx($source);
        $srcH = imagesy($source);
        if ($srcW < 1 || $srcH < 1) {
            imagedestroy($source);

            return null;
        }

        $size = 220;
        $side = min($srcW, $srcH);
        $srcX = (int) floor(($srcW - $side) / 2);
        $srcY = (int) floor(($srcH - $side) / 2);

        $square = imagecreatetruecolor($size, $size);
        if ($square === false) {
            imagedestroy($source);

            return null;
        }

        imagealphablending($square, false);
        imagesavealpha($square, true);
        $transparent = imagecolorallocatealpha($square, 0, 0, 0, 127);
        imagefilledrectangle($square, 0, 0, $size, $size, $transparent);
        imagecopyresampled($square, $source, 0, 0, $srcX, $srcY, $size, $size, $side, $side);
        imagedestroy($source);

        $circle = imagecreatetruecolor($size, $size);
        if ($circle === false) {
            imagedestroy($square);

            return null;
        }

        imagealphablending($circle, false);
        imagesavealpha($circle, true);
        $clear = imagecolorallocatealpha($circle, 0, 0, 0, 127);
        imagefilledrectangle($circle, 0, 0, $size, $size, $clear);

        $radius = (int) floor($size / 2);
        $center = $radius;
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                $dx = $x - $center + 0.5;
                $dy = $y - $center + 0.5;
                if (($dx * $dx) + ($dy * $dy) <= ($radius * $radius)) {
                    $color = imagecolorat($square, $x, $y);
                    imagesetpixel($circle, $x, $y, $color);
                }
            }
        }
        imagedestroy($square);

        ob_start();
        imagepng($circle, null, 6);
        $png = ob_get_clean();
        imagedestroy($circle);

        return is_string($png) && $png !== '' ? $png : null;
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    private function personalFields(HrmsEmployee $employee): array
    {
        $yesNoLabel = fn (?string $value): string => match ($value) {
            'yes' => __('Yes'),
            'no' => __('No'),
            default => self::EMPTY,
        };
        $maritalStatusLabel = fn (?string $value): string => match ($value) {
            'married', 'yes' => __('Married'),
            'single', 'no' => __('Single'),
            default => self::EMPTY,
        };

        $fields = [
            ['label' => __('Full Name'), 'value' => $employee->full_name ?: $employee->fullName],
            ['label' => __("Father's name"), 'value' => $employee->fatherName],
            ['label' => __('Marital status'), 'value' => $maritalStatusLabel($employee->maritalStatus)],
            [
                'label' => __('Spouse Name'),
                'value' => $employee->spouseName,
                'visible' => in_array($employee->maritalStatus, ['married', 'yes'], true),
            ],
            [
                'label' => __('Whether spouse is in-service?'),
                'value' => $yesNoLabel($employee->spouseInService),
                'visible' => in_array($employee->maritalStatus, ['married', 'yes'], true),
            ],
            [
                'label' => __('Name of department with city'),
                'value' => $employee->spouseDepartment,
                'visible' => in_array($employee->maritalStatus, ['married', 'yes'], true) && $employee->spouseInService === 'yes',
            ],
            ['key' => 'email', 'label' => __('Email Address (Personal)'), 'value' => $employee->email],
            ['label' => __('Email Address (Official) (If any)'), 'value' => $employee->officialEmail],
            ['label' => __('Mobile Number'), 'value' => $employee->phone],
            ['label' => __('Office Phone No. (If any)'), 'value' => $employee->officePhone],
            ['label' => __('Emergency contact number'), 'value' => $employee->emergencyContactNumber],
            ['label' => __('Name of the person to contact in case of emergency'), 'value' => $employee->emergencyContactName],
            ['label' => __('Relationship'), 'value' => $employee->emergencyContactRelationship],
            ['label' => __('Dual Nationality'), 'value' => $yesNoLabel($employee->dualNationality)],
            [
                'label' => __('Name of the Country'),
                'value' => $employee->dualNationalityCountry,
                'visible' => $employee->dualNationality === 'yes',
            ],
            ['label' => __('CNIC No.'), 'value' => $employee->cnic],
            ['label' => __('Passport No. (Optional)'), 'value' => $employee->passportNo],
            ['label' => __('Date of Birth'), 'value' => $this->formatDate($employee->dateOfBirth)],
            ['label' => __('Domicile (Province)'), 'value' => $employee->domicileProvince?->provinceName],
            ['label' => __('Domicile (District)'), 'value' => $employee->domicileDistrict?->districtName],
            ['label' => __('Place of Birth'), 'value' => $employee->placeOfBirth],
            ['label' => __('Gender'), 'value' => $employee->gender ? ucfirst((string) $employee->gender) : null],
            ['label' => __('Blood group'), 'value' => $employee->bloodGroup],
            ['key' => 'profile_photo', 'label' => __('Profile photo'), 'value' => $employee->profilePhoto],
            ['label' => __('Chronic Disease (if any)'), 'value' => $employee->chronicDisease],
            ['label' => __('Residential/Postal Address'), 'value' => $employee->address],
            ['label' => __('Permanent Address'), 'value' => $employee->permanentAddress],
            ['label' => __('Bank / Branch Name'), 'value' => $employee->bankBranchName],
            ['label' => __('Account Number (IBAN)'), 'value' => $employee->accountNumberIban],
            ['label' => __('Title of Account'), 'value' => $employee->accountTitle],
            [
                'label' => __('Inactive Reason'),
                'value' => $employee->inactiveReason,
                'visible' => ! $employee->isCurrentlyActive() && filled($employee->inactiveReason),
            ],
            [
                'label' => __('Inactive Date'),
                'value' => $this->formatDate($employee->inactiveDate),
                'visible' => ! $employee->isCurrentlyActive() && filled($employee->inactiveDate),
            ],
        ];

        $out = [];
        foreach ($fields as $field) {
            if (($field['key'] ?? null) === 'profile_photo') {
                continue;
            }
            if (array_key_exists('visible', $field) && ! $field['visible']) {
                continue;
            }

            $out[] = [
                'label' => (string) $field['label'],
                'value' => $this->display($field['value'] ?? null),
            ];
        }

        return $out;
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    private function employmentFields(
        HrmsEmployee $employee,
        string $designationLabel,
        string $placementPath,
        string $employmentEndsIn,
    ): array {
        $fields = [
            ['label' => __('Type of Employment'), 'value' => $employee->employeeType?->name],
            ['label' => __('Designation'), 'value' => $designationLabel !== self::EMPTY ? $designationLabel : null],
            ['label' => __('Date of joining in NAVTTC'), 'value' => $this->formatDate($employee->joiningDate)],
            ['label' => __('Pay scale'), 'value' => $employee->resolvedPayScaleGrade() ?: $employee->payScaleGrade],
            ['label' => __('Employment ends in'), 'value' => $employmentEndsIn !== '—' ? $employmentEndsIn : null],
            ['label' => __('Organizational placement'), 'value' => $placementPath !== '' ? $placementPath : null],
        ];

        if (filled($employee->project?->name) || filled($employee->projectId)) {
            $fields[] = ['label' => __('Project Name'), 'value' => $employee->project?->name];
        }

        return array_map(
            fn (array $field): array => [
                'label' => (string) $field['label'],
                'value' => $this->display($field['value'] ?? null),
            ],
            $fields,
        );
    }

    /**
     * @return list<array{date: string, designation: string, placement: string}>
     */
    private function postingRows(HrmsEmployee $employee): array
    {
        return $employee->postings
            ->map(function (HrmsEmployeePosting $row): array {
                $designation = $row->sanctionedDesignation
                    ?: $row->workingAsDesignation
                    ?: $row->designation?->name;

                $placement = HrmsEmployeeOrgPlacement::formatPlacementPath(
                    $row->orgHeadId,
                    $row->orgRegionalOfficeId,
                    $row->orgSubOfficeId,
                    $row->orgWingId,
                    $row->orgSectionId,
                    $row->orgSubSection1Id,
                    $row->orgSubSection2Id,
                );
                if ($placement === '' && filled($row->officeScope)) {
                    $placement = HrmsOfficeScope::label($row->officeScope);
                }

                $date = $this->formatDate($row->dateFrom);
                if ($row->dateTo) {
                    $date .= ' – '.$this->formatDate($row->dateTo);
                } elseif ($row->isCurrent) {
                    $date .= ' – '.__('Present');
                }

                return [
                    'date' => $date,
                    'designation' => $this->display($designation),
                    'placement' => $this->display($placement !== '' ? $placement : null),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return list<array{designation: string, workingAs: string, from: string, to: string, current: string}>
     */
    private function serviceRecordRows(HrmsEmployee $employee): array
    {
        return $employee->serviceRecords
            ->map(fn (HrmsEmployeeServiceRecord $row): array => [
                'designation' => $this->display($row->sanctionedDesignation),
                'workingAs' => $this->display($row->workingAsDesignation),
                'from' => $this->formatDate($row->dateFrom),
                'to' => $row->dateTo ? $this->formatDate($row->dateTo) : __('Present'),
                'current' => $row->isCurrent ? __('Yes') : __('No'),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{qualification: string, degree: string, specialization: string, technical: string}>
     */
    private function educationRows(HrmsEmployee $employee): array
    {
        if ($employee->educations->isNotEmpty()) {
            return $employee->educations
                ->map(fn (HrmsEmployeeEducation $row): array => [
                    'qualification' => $this->display($row->qualification?->name),
                    'degree' => $this->display($row->degreeName),
                    'specialization' => $this->display($row->specialization),
                    'technical' => $this->display($row->technicalQualification),
                ])
                ->values()
                ->all();
        }

        $hasLegacy = filled($employee->qualificationId)
            || filled($employee->degreeName)
            || filled($employee->specialization)
            || filled($employee->technicalQualification);

        if (! $hasLegacy) {
            return [];
        }

        return [[
            'qualification' => $this->display($employee->hrQualification?->name),
            'degree' => $this->display($employee->degreeName),
            'specialization' => $this->display($employee->specialization),
            'technical' => $this->display($employee->technicalQualification),
        ]];
    }

    /**
     * @return list<array{title: string, place: string, dates: string, type: string}>
     */
    private function trainingRows(HrmsEmployee $employee): array
    {
        return $employee->trainings
            ->map(function (HrmsEmployeeTraining $row): array {
                $placeParts = array_filter([
                    filled($row->organizedBy) ? (string) $row->organizedBy : null,
                    filled($row->countryCity) ? (string) $row->countryCity : null,
                ]);
                $dates = $this->formatDate($row->dateFrom);
                if ($row->dateTo) {
                    $dates .= ' – '.$this->formatDate($row->dateTo);
                }

                return [
                    'title' => $this->display($row->title),
                    'place' => $this->display($placeParts !== [] ? implode(', ', $placeParts) : null),
                    'dates' => $dates,
                    'type' => $this->display($row->locationTypeLabel()),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return list<array{effectiveDate: string, from: string, to: string, orderNumber: string, status: string}>
     */
    private function transferRows(HrmsEmployee $employee): array
    {
        return $employee->transfers
            ->map(fn (HrmsEmployeeTransfer $row): array => [
                'effectiveDate' => $this->formatDate($row->effectiveDate),
                'from' => $this->display($row->fromPlacementSummary() ?: $row->fromDesignation?->name),
                'to' => $this->display($row->toPlacementSummary() ?: $row->toDesignation?->name),
                'orderNumber' => $this->display($row->orderNumber),
                'status' => $this->display(filled($row->status) ? ucfirst((string) $row->status) : null),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{parentOffice: string, joining: string, against: string, payScale: string, status: string}>
     */
    private function deputationRows(HrmsEmployee $employee): array
    {
        return $employee->deputations
            ->map(fn (HrmsDeputation $row): array => [
                'parentOffice' => $this->display($row->parentOffice),
                'joining' => $this->formatDate($row->dateOfJoiningInNavttc),
                'against' => $this->display($row->deputationAgainstDesignation?->name),
                'payScale' => $this->display($row->payScaleInNavttc),
                'status' => $this->display(filled($row->status) ? ucfirst((string) $row->status) : null),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{type: string, penalty: string, date: string, authority: string}>
     */
    private function disciplinaryRows(HrmsEmployee $employee): array
    {
        return $employee->disciplinaryActions
            ->map(function (HrmsEmployeeDisciplinaryAction $row): array {
                $type = in_array($row->severity, ['major', 'minor'], true) ? $row->severity : null;

                return [
                    'type' => $this->display(HrmsDisciplinaryPenalties::typeLabel($type)),
                    'penalty' => $this->display(HrmsDisciplinaryPenalties::penaltyLabel($row->actionType)),
                    'date' => $this->formatDate($row->actionDate),
                    'authority' => $this->display($row->authority),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return list<array{chargeType: string, designation: string, from: string, to: string, duration: string}>
     */
    private function extensionRows(HrmsEmployee $employee): array
    {
        return $employee->appointmentPeriods
            ->filter(fn (HrmsEmployeeAppointmentPeriod $row): bool => $row->isExtensionRecord())
            ->values()
            ->map(function (HrmsEmployeeAppointmentPeriod $row): array {
                $ctx = is_array($row->context) ? $row->context : [];
                $chargeTypeCode = (string) ($ctx['chargeType'] ?? '');
                $chargeTypeLabel = $chargeTypeCode !== ''
                    ? (HrmsPostingChargeTypes::options()[$chargeTypeCode] ?? $chargeTypeCode)
                    : null;
                $chargeDesignation = filled($ctx['chargeDesignationName'] ?? null)
                    ? (string) $ctx['chargeDesignationName']
                    : null;
                $from = $this->formatAnyDate($ctx['chargePeriodFrom'] ?? null)
                    ?? $this->formatDate($row->periodFrom ?? $row->extensionFrom);
                $to = $this->formatAnyDate($ctx['chargePeriodTo'] ?? null)
                    ?? $this->formatDate($row->periodTo ?? $row->extensionTo);
                $duration = filled($ctx['chargeDuration'] ?? null) ? (string) $ctx['chargeDuration'] : null;

                return [
                    'chargeType' => $this->display($chargeTypeLabel),
                    'designation' => $this->display($chargeDesignation),
                    'from' => $from,
                    'to' => $to,
                    'duration' => $this->display($duration),
                ];
            })
            ->all();
    }

    /**
     * @return list<array{name: string, type: string}>
     */
    private function documentRows(HrmsEmployee $employee): array
    {
        return $employee->documents
            ->map(fn (HrmsEmployeeDocument $row): array => [
                'name' => $this->display($row->fileName),
                'type' => $this->display($row->documentType),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{date: string, place: string, cause: string, nextOfKin: string}>
     */
    private function deathCaseRows(HrmsEmployee $employee): array
    {
        return $employee->deathCases
            ->map(fn (HrmsEmployeeDeathCase $row): array => [
                'date' => $this->formatDate($row->dateOfDeath),
                'place' => $this->display($row->placeOfDeath),
                'cause' => $this->display(HrmsDeathCaseOptions::causeLabel($row->causeOfDeath)),
                'nextOfKin' => $this->display(
                    filled($row->nextOfKinName)
                        ? trim($row->nextOfKinName.(filled($row->nextOfKinRelation) ? ' ('.HrmsDeathCaseOptions::relationLabel($row->nextOfKinRelation).')' : ''))
                        : null
                ),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{type: string, address: string, period: string}>
     */
    private function houseRequisitionRows(HrmsEmployee $employee): array
    {
        return $employee->houseRequisitions
            ->map(function (HrmsEmployeeHouseRequisition $row): array {
                $type = HrmsHouseRequisitionOptions::accommodationLabel($row->typeOfAccommodation);
                $isGov = HrmsHouseRequisitionOptions::isGovernmentOwned($row->typeOfAccommodation);
                $address = $isGov ? $row->allottedAccommodationAddress : $row->hiredHouseAddress;
                if ($isGov) {
                    $period = trim($this->formatDate($row->paidFromDate).' – '.$this->formatDate($row->paidToDate));
                } else {
                    $period = trim($this->formatDate($row->startDateOfLeaseAgreement).' – '.$this->formatDate($row->endDateOfLeaseAgreement));
                }

                return [
                    'type' => $this->display($type),
                    'address' => $this->display($address),
                    'period' => $period === 'N/A – N/A' ? self::EMPTY : $period,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return list<array{amount: string, date: string, nature: string}>
     */
    private function medicalReimbursementRows(HrmsEmployee $employee): array
    {
        return $employee->medicalReimbursements
            ->map(fn (HrmsEmployeeMedicalReimbursement $row): array => [
                'amount' => $row->reimbursementAmount !== null
                    ? number_format((float) $row->reimbursementAmount, 2)
                    : self::EMPTY,
                'date' => $this->formatDate($row->dateOfSanction),
                'nature' => $this->display(HrmsMedicalReimbursementOptions::natureLabel($row->natureOfTreatment)),
            ])
            ->values()
            ->all();
    }

    private function display(mixed $value): string
    {
        if ($value instanceof CarbonInterface) {
            return $value->format('d-m-Y');
        }

        if (is_bool($value)) {
            return $value ? __('Yes') : __('No');
        }

        if ($value === null) {
            return self::EMPTY;
        }

        $string = trim((string) $value);

        return $string !== '' ? $string : self::EMPTY;
    }

    private function formatDate(mixed $date): string
    {
        if ($date instanceof CarbonInterface) {
            return $date->format('d-m-Y');
        }

        if (! filled($date)) {
            return self::EMPTY;
        }

        try {
            return Carbon::parse((string) $date)->format('d-m-Y');
        } catch (\Throwable) {
            return (string) $date;
        }
    }

    private function formatAnyDate(mixed $value): ?string
    {
        if ($value instanceof CarbonInterface) {
            return $value->format('d-m-Y');
        }

        if (! filled($value)) {
            return null;
        }

        try {
            return Carbon::parse((string) $value)->format('d-m-Y');
        } catch (\Throwable) {
            return (string) $value;
        }
    }
}

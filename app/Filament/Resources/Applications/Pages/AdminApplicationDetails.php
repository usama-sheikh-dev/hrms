<?php

namespace App\Filament\Resources\Applications\Pages;

use App\Models\AdministrativeStaff;
use App\Models\AdminStaffMember;
use App\Models\Bank;
use App\Models\ClassroomDetail;
use App\Models\IssuingAuthority;
use App\Models\LabsWorkshopDetail;
use App\Models\LegalEntityType;
use App\Models\OwnershipStatus;
use App\Models\RegFacilitiesCompliance;
use App\Models\RegRegistrationDocuments;
use App\Models\Tevta;
use App\Models\Qualification;
use App\Models\User;
use App\Models\InstituteApplication;
use App\Models\VisitRecommendationBatch;
use App\Models\VisitRecommendationItem;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use App\Helpers\RegistrationHelper;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;

class AdminApplicationDetails extends Page
{
    protected static ?string $title = 'Application Details';
    protected static ?string $navigationLabel = 'Application Details';
    protected static ?int $navigationSort = 4;
    protected static string $routePath = 'admin-application-details';
    protected string $view = 'filament.resources.applications.admin-application-details';

    public array $sections = [];
    public int $userId;

    /** Breadcrumb parent: `applications` (default) or `initiated` when opened from Initiated Applications */
    public string $breadcrumbFrom = 'applications';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();
        return $user && $user->hasRole('INST_REG_ADMIN');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false; // Hidden from navigation, only accessible via direct link
    }

    /**
     * Format file path as clickable link.
     *
     * @param  string|null  $linkText  When set, shown as anchor text instead of the file name (e.g. "View file").
     * @param  bool  $openInMediaPreviewModal  When true, renders a button that opens the shared media preview modal (x-media-preview-modal) via window.openMediaPreview; the Blade view must include that component.
     */
    private function formatFileLink(?string $path, ?string $linkText = null, bool $openInMediaPreviewModal = false): ?string
    {
        if (!$path) return null;
        
        // Clean the path - remove any storage/ prefix or leading slashes
        $cleanPath = ltrim($path, '/');
        $cleanPath = preg_replace('#^storage/#', '', $cleanPath);
        
        // Check if file exists
        if (!Storage::disk('public')->exists($cleanPath)) {
            return null;
        }
        
        // Use the FileViewController route
        $url = route('file.view', ['path' => $cleanPath]);
        $fileName = basename($cleanPath);
        // Remove timestamp prefix if present
        if (preg_match('/^\d{14}_(.+)$/', $fileName, $matches)) {
            $fileName = $matches[1];
        }
        $display = $linkText !== null && $linkText !== '' ? $linkText : $fileName;

        if ($openInMediaPreviewModal) {
            return '<button type="button" class="vrec-file-preview text-primary hover:underline text-sm font-medium bg-transparent p-0 border-0 cursor-pointer inline text-start" data-open-media-preview data-preview-path="'.e($cleanPath).'" data-preview-title="'.e($fileName).'">'.e($display).'</button>';
        }

        return '<a href="'.e($url).'" target="_blank" class="text-primary hover:underline">'.e($display).'</a>';
    }

    /**
     * Format array/JSON field as comma-separated string
     */
    private function formatArray(?array $value): ?string
    {
        if (!$value || !is_array($value)) return null;
        return implode(', ', array_filter($value));
    }

    /**
     * Format value with fallback for null/empty
     */
    private function formatValue($value): ?string
    {
        if ($value === null || $value === '') return null;
        if (is_bool($value)) return $value ? 'Yes' : 'No';
        return (string) $value;
    }

    public function mount(Request $request): void
    {
        $this->userId = (int) $request->query('userId', 0);
        $this->breadcrumbFrom = match ((string) $request->query('from', '')) {
            'initiated' => 'initiated',
            'institutes' => 'institutes',
            default => 'applications',
        };

        if (!$this->userId) {
            abort(404, 'User ID is required');
        }

        $user = User::find($this->userId);
        if (!$user) {
            abort(404, 'User not found');
        }

        $instituteUserId = RegistrationHelper::getInstituteUserIdByLoginId($this->userId);
        $docs = $instituteUserId ? RegRegistrationDocuments::query()->where('instituteUserId', $instituteUserId)->first() : null;
        $fac = $instituteUserId ? RegFacilitiesCompliance::query()->where('instituteUserId', $instituteUserId)->first() : null;

        // Load related data
        $ownershipStatusName = $docs?->ownershipStatusId 
            ? OwnershipStatus::query()->where('ownershipStatusId', (int) $docs->ownershipStatusId)->value('statusName')
            : null;

        $tevtaName = $docs?->tevtaId 
            ? Tevta::query()->where('tevtaId', (int) $docs->tevtaId)->value('tevtaName')
            : null;

        $tradeNames = [];
        $tradeIds = $docs?->instituteId
            ? \App\Models\RegAssignedQualification::where('instituteId', $docs->instituteId)->pluck('qualificationId')->toArray()
            : [];
        if (empty($tradeIds) && $docs?->qualificationId) {
            $tradeIds = [$docs->qualificationId];
        }
        if (!empty($tradeIds)) {
            $tradeNames = Qualification::query()
                ->whereIn('qualificationId', array_map('intval', $tradeIds))
                ->orderBy('qualification_title', 'asc')
                ->pluck('qualification_title')
                ->values()
                ->toArray();
        }

        $legalEntityTypeName = $docs?->legalEntityTypeId
            ? LegalEntityType::query()->where('legalEntityTypeId', (int) $docs->legalEntityTypeId)->value('name')
            : null;

        $issuingAuthorityName = $docs?->issuingAuthorityId
            ? IssuingAuthority::query()->where('id', (int) $docs->issuingAuthorityId)->value('name')
            : null;

        $bankName = $fac?->bankId
            ? Bank::query()->where('bankId', (int) $fac->bankId)->value('bankName')
            : null;

        $staff = $instituteUserId ? AdministrativeStaff::query()
            ->with('staffMembers')
            ->where('userId', $instituteUserId)
            ->first() : null;

        $classrooms = $instituteUserId ? ClassroomDetail::query()
            ->where('instituteUserId', $instituteUserId)
            ->orderBy('classroomNumber', 'asc')
            ->get() : collect();

        $labs = $instituteUserId ? LabsWorkshopDetail::query()
            ->with('labType')
            ->where('instituteUserId', $instituteUserId)
            ->orderBy('labWorkshopNo', 'asc')
            ->get() : collect();

        $recBatches = collect();
        if ($instituteUserId) {
            $applicationIds = InstituteApplication::query()
                ->where('instituteUserId', $instituteUserId)
                ->pluck('instApplicationId');
            if ($applicationIds->isNotEmpty()) {
                $recBatches = VisitRecommendationBatch::query()
                    ->whereIn('inst_application_id', $applicationIds)
                    ->with(['items'])
                    ->orderByDesc('created_at')
                    ->get();
            }
        }

        $visitRecommendationBatchesData = [];
        foreach ($recBatches as $batch) {
            $sentAt = optional($batch->created_at)->format('d-m-Y H:i') ?? '—';
            $responseReceivedAt = $batch->institute_submitted_at
                ? optional($batch->institute_submitted_at)->format('d-m-Y H:i')
                : null;
            $batchStatus = $batch->institute_submitted_at
                ? 'Completed'
                : ($batch->isExpired() ? 'Pending (link expired)' : 'Awaiting institute response');

            $items = [];
            $batchSubmitted = $batch->institute_submitted_at !== null;
            foreach ($batch->items as $idx => $item) {
                $expectedType = $item->response_type === VisitRecommendationItem::TYPE_TEXT
                    ? 'Text'
                    : 'File (PDF or image)';
                $hasResponse = $item->response_type === VisitRecommendationItem::TYPE_TEXT
                    ? ($item->response_text !== null && $item->response_text !== '')
                    : ($item->response_file_path !== null && $item->response_file_path !== '');

                if (! $batchSubmitted) {
                    $responseHtml = '<span class="text-muted italic">Not submitted yet</span>';
                } elseif ($item->response_type === VisitRecommendationItem::TYPE_TEXT) {
                    $responseHtml = $hasResponse
                        ? nl2br(e($item->response_text))
                        : '—';
                } else {
                    $responseHtml = $this->formatFileLink($item->response_file_path, 'View file', true) ?? '—';
                }

                $items[] = [
                    'index' => $idx + 1,
                    'instruction' => $item->instruction,
                    'expected_type' => $expectedType,
                    'responded_at' => optional($item->responded_at)->format('d-m-Y H:i') ?? '—',
                    'response_html' => $responseHtml,
                ];
            }

            $visitRecommendationBatchesData[] = [
                'sent_at' => $sentAt,
                'batch_status' => $batchStatus,
                'response_received_at' => $responseReceivedAt,
                'items' => $items,
            ];
        }

        $visitRecSummary = $recBatches->isEmpty()
            ? ''
            : $recBatches->count().' request(s), '.$recBatches->sum(fn ($b) => $b->items->count()).' recommendation(s)';

        // Build comprehensive sections with ALL fields (same as ApplicationDetails)
        $sections = [];
        if ($recBatches->isNotEmpty()) {
            $sections[] = [
                'key' => 'visit_recommendations',
                'title' => 'NAVTTC visit recommendations & responses',
                'type' => 'visit_recommendations',
                'summary' => $visitRecSummary,
                'empty_message' => "No NAVTTC visit recommendations have been sent for this institute's applications.",
                'batches' => $visitRecommendationBatchesData,
            ];
        }

        $this->sections = array_merge($sections, [
            // Step 1: Principal Details
            [
                'key' => 'principal_institute_details',
                'title' => '1. Principal Details',
                'type' => 'fields',
                'fields' => array_filter([
                    ['label' => 'Name', 'value' => $this->formatValue($docs?->name)],
                    ['label' => 'CNIC', 'value' => $this->formatValue($docs?->cnic)],
                    ['label' => 'Date of Birth', 'value' => optional($docs?->dateOfBirth)->format('d-m-Y')],
                    ['label' => 'Age', 'value' => $this->formatValue($docs?->age)],
                    ['label' => 'Gender', 'value' => $this->formatValue($docs?->gender)],
                    ['label' => 'Email', 'value' => $this->formatValue($docs?->email)],
                    ['label' => 'Mobile Phone', 'value' => $this->formatValue($docs?->mobilePhone)],
                    ['label' => 'Telephone', 'value' => $this->formatValue($docs?->telephone)],
                    ['label' => 'Highest Qualification', 'value' => $this->formatValue($docs?->highestQualification)],
                    ['label' => 'Field of Study', 'value' => $this->formatValue($docs?->fieldOfStudy)],
                    ['label' => 'Qualification Score', 'value' => $this->formatValue($docs?->qualificationScore)],
                    ['label' => 'Industry Experience (Years)', 'value' => $this->formatValue($docs?->industryExperience)],
                    ['label' => 'Teaching Experience (Years)', 'value' => $this->formatValue($docs?->teachingExperience)],
                    ['label' => 'Total Experience (Years)', 'value' => $this->formatValue($docs?->totalExperience)],
                    ['label' => 'Joining Date', 'value' => optional($docs?->joiningDate)->format('d-m-Y')],
                    ['label' => 'Principal CNIC Copy (Front)', 'value' => $this->formatFileLink($docs?->principalCnicFront)],
                    ['label' => 'Principal CNIC Copy (Back)', 'value' => $this->formatFileLink($docs?->principalCnicBack)],
                    ['label' => 'Degree/Certificate Copy', 'value' => $this->formatFileLink($docs?->degreeCertificateCopy)],
                    ['label' => 'Professional Certifications', 'value' => $this->formatFileLink($docs?->professionalCertifications)],
                    ['label' => 'Experience Certificate', 'value' => $this->formatFileLink($docs?->experienceCertificate)],
                    ['label' => 'Curriculum Vitae (CV)', 'value' => $this->formatFileLink($docs?->cv)],
                    ['label' => 'Profile Picture', 'value' => $this->formatFileLink($docs?->profilePicture)],
                    ['label' => 'Appointment Letter', 'value' => $this->formatFileLink($docs?->appointmentLetter)],
                ], fn($f) => $f['value'] !== null),
            ],

            // Step 2: Ownership / Lease Agreement
            [
                'key' => 'lease_agreement',
                'title' => '2. Ownership / Lease Agreement',
                'type' => 'fields',
                'fields' => array_filter([
                    ['label' => 'Ownership Status', 'value' => $ownershipStatusName],
                    ['label' => 'Ownership Deed', 'value' => $this->formatFileLink($docs?->ownershipDeed)],
                    ['label' => 'Property Document', 'value' => $this->formatFileLink($docs?->propertyDocument)],
                    ['label' => 'Lease Agreement', 'value' => $this->formatFileLink($docs?->leaseAgreement)],
                    ['label' => 'Lease Start Date', 'value' => optional($docs?->leaseStartDate)->format('d-m-Y')],
                    ['label' => 'Lease End Date', 'value' => optional($docs?->leaseEndDate)->format('d-m-Y')],
                    ['label' => 'Lease Duration (Months)', 'value' => $this->formatValue($docs?->leaseDuration)],
                    ['label' => 'Lessor Name', 'value' => $this->formatValue($docs?->lessorName)],
                    ['label' => 'Lessor CNIC', 'value' => $this->formatValue($docs?->lessorCnic)],
                    ['label' => 'Lessor Contact', 'value' => $this->formatValue($docs?->lessorContact)],
                    ['label' => 'Monthly/Annual Rent', 'value' => $this->formatValue($docs?->monthlyAnnualRent)],
                    ['label' => 'Rental Agreement', 'value' => $this->formatFileLink($docs?->rentalAgreement)],
                ], fn($f) => $f['value'] !== null),
            ],

            // Step 3: Building Layout / Approvals
            [
                'key' => 'layout_plan_building_approval',
                'title' => '3. Building Layout / Approvals',
                'type' => 'fields',
                'fields' => array_filter([
                    ['label' => 'Building Approval Certificate', 'value' => $this->formatFileLink($docs?->buildingApprovalCertificate)],
                    ['label' => 'Approved Layout Plan', 'value' => $this->formatFileLink($docs?->approvedLayoutPlan)],
                    ['label' => 'Total Building Area (sq ft)', 'value' => $this->formatValue($docs?->totalBuildingArea)],
                    ['label' => 'Total Plot Area (sq ft)', 'value' => $this->formatValue($docs?->totalPlotArea)],
                    ['label' => 'Number of Floors', 'value' => $this->formatValue($docs?->numberOfFloors)],
                    ['label' => 'Building Age (Years)', 'value' => $this->formatValue($docs?->buildingAge)],
                    ['label' => 'Building Condition', 'value' => $this->formatValue($docs?->buildingCondition)],
                    ['label' => 'Building Type', 'value' => $this->formatValue($docs?->buildingType)],
                    ['label' => 'Independent Entrance', 'value' => $this->formatValue($docs?->independentEntrance)],
                    ['label' => 'Emergency Exit Gates', 'value' => $this->formatValue($docs?->emergencyExitGates)],
                    ['label' => 'Fire Safety Certificate', 'value' => $this->formatFileLink($docs?->fireSafetyCertificate)],
                    ['label' => 'Building Insurance', 'value' => $this->formatFileLink($docs?->buildingInsurance)],
                    ['label' => 'Structural Safety Certificate', 'value' => $this->formatFileLink($docs?->structuralSafetyCertificate)],
                ], fn($f) => $f['value'] !== null),
            ],

            // Step 4: NTN / FBR Registration
            [
                'key' => 'ntn_fbr_registration',
                'title' => '4. NTN / FBR Registration',
                'type' => 'fields',
                'fields' => array_filter([
                    ['label' => 'NTN Number', 'value' => $this->formatValue($docs?->ntnNumber)],
                    ['label' => 'NTN Registration Certificate', 'value' => $this->formatFileLink($docs?->ntnRegistrationCertificate)],
                    ['label' => 'NTN Issue Date', 'value' => optional($docs?->ntnIssueDate)->format('d-m-Y')],
                    ['label' => 'Sales Tax Registration', 'value' => $this->formatValue($docs?->salesTaxRegistration)],
                    ['label' => 'Sales Tax Number', 'value' => $this->formatValue($docs?->salesTaxNumber)],
                    ['label' => 'Sales Tax Certificate', 'value' => $this->formatFileLink($docs?->salesTaxCertificate)],
                    ['label' => 'Income Tax Returns', 'value' => $this->formatFileLink($docs?->incomeTaxReturns)],
                    ['label' => 'Tax Clearance Certificate', 'value' => $this->formatFileLink($docs?->taxClearanceCertificate)],
                ], fn($f) => $f['value'] !== null),
            ],

            // Step 5: Affidavit / Compliance
            [
                'key' => 'affidavit_compliance',
                'title' => '5. Affidavit / Compliance',
                'type' => 'fields',
                'fields' => array_filter([
                    ['label' => 'Affidavit Document', 'value' => $this->formatFileLink($docs?->affidavitDocument)],
                    ['label' => 'Not Blacklisted', 'value' => $this->formatValue($docs?->notBlacklisted)],
                    ['label' => 'Follow NAVTTC Rules', 'value' => $this->formatValue($docs?->followNavttcRules)],
                    ['label' => 'No Admission Without Registration', 'value' => $this->formatValue($docs?->noAdmissionWithoutRegistration)],
                    ['label' => 'Will Not Issue Own Certificates', 'value' => $this->formatValue($docs?->willNotIssueOwnCertificates)],
                    ['label' => 'Maintain Quality Standards', 'value' => $this->formatValue($docs?->maintainQualityStandards)],
                    ['label' => 'Authorized Signatory Name', 'value' => $this->formatValue($docs?->authorizedSignatoryName)],
                    ['label' => 'Signatory Designation', 'value' => $this->formatValue($docs?->signatoryDesignation)],
                    ['label' => 'Signatory CNIC', 'value' => $this->formatValue($docs?->signatoryCnic)],
                    ['label' => 'Signatory CNIC Copy (Front)', 'value' => $this->formatFileLink($docs?->signatoryCnicCopyFront)],
                    ['label' => 'Signatory CNIC Copy (Back)', 'value' => $this->formatFileLink($docs?->signatoryCnicCopyBack)],
                    ['label' => 'Board of Directors/Partners List', 'value' => $this->formatFileLink($docs?->boardDirectorsPartnersList)],
                    ['label' => 'Directors/Partners CNICs', 'value' => $this->formatValue($docs?->directorsPartnersCnics)],
                ], fn($f) => $f['value'] !== null),
            ],

            // Step 6: Firm Registration / Legal Status
            [
                'key' => 'firm_registration',
                'title' => '6. Firm Registration / Legal Status',
                'type' => 'fields',
                'fields' => array_filter([
                    ['label' => 'Registration Authority', 'value' => $tevtaName],
                    ['label' => 'Qualifications', 'value' => count($tradeNames) > 0 ? implode(', ', $tradeNames) : null],
                    ['label' => 'Legal Entity Type', 'value' => $legalEntityTypeName],
                    ['label' => 'Registration Certificate', 'value' => $this->formatFileLink($docs?->registrationCertificate)],
                    ['label' => 'Registration Number', 'value' => $this->formatValue($docs?->registrationNumber)],
                    ['label' => 'Registration Date', 'value' => optional($docs?->registrationDate)->format('d-m-Y')],
                    ['label' => 'Issuing Authority', 'value' => $issuingAuthorityName],
                    ['label' => 'Certificate of Incorporation', 'value' => $this->formatFileLink($docs?->certificateOfIncorporation)],
                    ['label' => 'Memorandum of Association', 'value' => $this->formatFileLink($docs?->memorandumOfAssociation)],
                    ['label' => 'Articles of Association', 'value' => $this->formatFileLink($docs?->articlesOfAssociation)],
                    ['label' => 'Partnership Deed', 'value' => $this->formatFileLink($docs?->partnershipDeed)],
                    ['label' => 'Form C or D', 'value' => $this->formatFileLink($docs?->formCOrD)],
                    ['label' => 'Trust Deed', 'value' => $this->formatFileLink($docs?->trustDeed)],
                    ['label' => 'Affidavit File', 'value' => $this->formatFileLink($docs?->affidavitFile)],
                    ['label' => 'Affidavit Text Confirmation', 'value' => $this->formatValue($docs?->affidavitTextConfirmation)],
                ], fn($f) => $f['value'] !== null),
            ],

            // Step 7: Administrative Staff
            [
                'key' => 'administrative_staff',
                'title' => '7. Administrative Staff',
                'type' => 'table',
                'columns' => ['Name', 'CNIC', 'Designation', 'Qualification', 'Email', 'Mobile', 'Join Date', 'Employment Type', 'Salary', 'Staff Score'],
                'rows' => $staff && $staff->staffMembers->count() > 0
                    ? $staff->staffMembers->map(function ($member) {
                        return [
                            $this->formatValue($member->staff_member_name),
                            $this->formatValue($member->staff_cnic),
                            $this->formatValue($member->designation),
                            $this->formatValue($member->qualification),
                            $this->formatValue($member->email),
                            $this->formatValue($member->mobile_number),
                            optional($member->join_date)->format('d-m-Y') ?? '—',
                            $this->formatValue($member->employment_type),
                            $this->formatValue($member->salary),
                            $this->formatValue($member->staff_score),
                        ];
                    })->toArray()
                    : [['No staff members added', '', '', '', '', '', '', '', '', '']],
            ],

            // Step 8: Classrooms Details
            [
                'key' => 'classrooms_details',
                'title' => '8. Classrooms Details',
                'type' => 'table',
                'columns' => ['#', 'Floor', 'Qualification ID', 'Seating Capacity', 'Length (ft)', 'Width (ft)', 'Total Area (sq ft)', 'Required Area (sq ft)', 'Available Area (sq ft)', 'Area Compliant', 'Ventilation', 'Lighting', 'Furniture Condition', 'Board Type', 'Projector', 'Desks/Chairs'],
                'rows' => $classrooms->count() > 0
                    ? $classrooms->map(function ($c) {
                        return [
                            $this->formatValue($c->classroom_number),
                            $this->formatValue($c->classroom_floor),
                            $this->formatValue($c->assignedQualificationId),
                            $this->formatValue($c->seating_capacity),
                            $this->formatValue($c->length_ft),
                            $this->formatValue($c->width_ft),
                            $this->formatValue($c->total_area_sq_ft),
                            $this->formatValue($c->required_area_sq_ft),
                            $this->formatValue($c->available_area_sq_ft),
                            $this->formatValue($c->area_compliant),
                            $this->formatValue($c->ventilation_type),
                            $this->formatValue($c->lighting_type),
                            $this->formatValue($c->furniture_condition),
                            $this->formatValue($c->board_type),
                            $this->formatValue($c->projector_available),
                            $this->formatValue($c->desks_chairs_count),
                        ];
                    })->toArray()
                    : [['No classrooms added', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '']],
            ],

            // Step 9: Labs / Workshop Details
            [
                'key' => 'labs_workshop_details',
                'title' => '9. Labs / Workshop Details',
                'type' => 'table',
                'columns' => ['#', 'Lab Type', 'Total Labs', 'Floor', 'Student Capacity', 'Length (ft)', 'Width (ft)', 'Equipment Condition', 'Electricity Load', 'Ventilation', 'Validation System'],
                'rows' => $labs->count() > 0
                    ? $labs->map(function ($l) {
                        return [
                            $this->formatValue($l->lab_workshop_no),
                            $l->labType?->labType ?? '—',
                            $this->formatValue($l->total_labs),
                            $this->formatValue($l->lab_floor),
                            $this->formatValue($l->student_capacity),
                            $this->formatValue($l->lab_length),
                            $this->formatValue($l->lab_width),
                            $this->formatValue($l->equipment_condition),
                            $this->formatValue($l->electricity_load),
                            $this->formatValue($l->ventilation_system),
                            $this->formatValue($l->validation_system),
                        ];
                    })->toArray()
                    : [['No labs added', '', '', '', '', '', '', '', '', '', '']],
            ],

            // Step 10-14: Facilities Compliance (same structure as ApplicationDetails)
            [
                'key' => 'biometric_attendance_system',
                'title' => '10. Biometric Attendance System',
                'type' => 'fields',
                'fields' => array_filter([
                    ['label' => 'System Installed', 'value' => $this->formatValue($fac?->biometricSystemInstalled)],
                    ['label' => 'System Type', 'value' => $this->formatValue($fac?->biometricSystemType)],
                    ['label' => 'Number of Devices', 'value' => $this->formatValue($fac?->numberOfDevices)],
                    ['label' => 'Device Locations', 'value' => $this->formatArray($fac?->deviceLocation)],
                    ['label' => 'Staff Attendance Tracking', 'value' => $this->formatValue($fac?->staffAttendanceTracking)],
                    ['label' => 'Trainee Attendance Tracking', 'value' => $this->formatValue($fac?->traineeAttendanceTracking)],
                    ['label' => 'Software Name', 'value' => $this->formatValue($fac?->softwareName)],
                    ['label' => 'Cloud/Local', 'value' => $this->formatValue($fac?->cloudLocal)],
                    ['label' => 'Real-time Reporting', 'value' => $this->formatValue($fac?->realtimeReporting)],
                    ['label' => 'Integration with Management System', 'value' => $this->formatValue($fac?->integrationWithManagementSystem)],
                    ['label' => 'Biometric Device Photos', 'value' => $this->formatFileLink($fac?->biometricDevice)],
                    ['label' => 'Sample Attendance Report', 'value' => $this->formatFileLink($fac?->sampleAttendanceReport)],
                    ['label' => 'System Installation Certificate', 'value' => $this->formatFileLink($fac?->systemInstallationCertificate)],
                    ['label' => 'Purchase Invoice', 'value' => $this->formatFileLink($fac?->purchaseInvoice)],
                    ['label' => 'Maintenance Contract', 'value' => $this->formatFileLink($fac?->maintenanceContract)],
                    ['label' => 'User Manual', 'value' => $this->formatFileLink($fac?->userManualPath)],
                ], fn($f) => $f['value'] !== null),
            ],

            [
                'key' => 'cctv_system',
                'title' => '11. CCTV System',
                'type' => 'fields',
                'fields' => array_filter([
                    ['label' => 'System Installed', 'value' => $this->formatValue($fac?->cctvSystemInstalled)],
                    ['label' => 'Total Cameras', 'value' => $this->formatValue($fac?->totalCameras)],
                    ['label' => 'DVR/NVR System', 'value' => $this->formatValue($fac?->dvrNvrSystem)],
                    ['label' => 'Recording Capacity', 'value' => $this->formatValue($fac?->recordingCapacity)],
                    ['label' => 'Recording 24/7', 'value' => $this->formatValue($fac?->recording24_7)],
                    ['label' => 'Coverage Areas', 'value' => $this->formatArray($fac?->coverageAreas)],
                    ['label' => 'Classrooms Coverage', 'value' => $this->formatValue($fac?->classroomsCoverage)],
                    ['label' => 'Labs Coverage', 'value' => $this->formatValue($fac?->labsCoverage)],
                    ['label' => 'Entry/Exit Coverage', 'value' => $this->formatValue($fac?->entryExitCoverage)],
                    ['label' => 'Parking Area Coverage', 'value' => $this->formatValue($fac?->parkingAreaCoverage)],
                    ['label' => 'Camera Specifications', 'value' => $this->formatValue($fac?->cameraSpecifications)],
                    ['label' => 'DVR/NVR Photos', 'value' => $this->formatFileLink($fac?->dvrNvrPhotosPath)],
                    ['label' => 'CCTV Monitor Room Photo', 'value' => $this->formatFileLink($fac?->cctvMonitorRoom)],
                    ['label' => 'Cameras at Entry Points', 'value' => $this->formatFileLink($fac?->camerasAtEntryPoints)],
                    ['label' => 'Cameras in Classrooms', 'value' => $this->formatFileLink($fac?->camerasInClassrooms)],
                    ['label' => 'Cameras in Labs', 'value' => $this->formatFileLink($fac?->camerasInLabs)],
                    ['label' => 'Sample Camera Footage', 'value' => $this->formatFileLink($fac?->cameraFootage)],
                    ['label' => 'Installation Certificate', 'value' => $this->formatFileLink($fac?->installationCertificate)],
                    ['label' => 'Maintenance Contract', 'value' => $this->formatFileLink($fac?->maintenanceContractCctv)],
                ], fn($f) => $f['value'] !== null),
            ],

            [
                'key' => 'health_safety',
                'title' => '12. Health & Safety',
                'type' => 'fields',
                'fields' => array_filter([
                    ['label' => 'Health Facility Type', 'value' => $this->formatValue($fac?->healthFacilityType)],
                    ['label' => 'Dispensary Room Available', 'value' => $this->formatValue($fac?->dispensaryRoomAvailable)],
                    ['label' => 'Dispensary Photo', 'value' => $this->formatFileLink($fac?->dispensaryPhoto)],
                    ['label' => 'First Aid Kit', 'value' => $this->formatValue($fac?->firstAidKit)],
                    ['label' => 'First Aid Kit Photo', 'value' => $this->formatFileLink($fac?->firstAidKitPhoto)],
                    ['label' => 'First Aid Supplies', 'value' => $this->formatArray($fac?->firstAidSupplies)],
                    ['label' => 'Medical Staff Available', 'value' => $this->formatValue($fac?->medicalStaffAvailable)],
                    ['label' => 'Medical Monitoring Tools', 'value' => $this->formatArray($fac?->medicalMonitoringTools)],
                    ['label' => 'Fire Extinguishers Count', 'value' => $this->formatValue($fac?->fireExtinguishersCount)],
                    ['label' => 'Fire Extinguisher Photos', 'value' => $this->formatFileLink($fac?->fireExtinguisherPhotos)],
                    ['label' => 'Fire Extinguisher Type', 'value' => $this->formatValue($fac?->fireExtinguisherType)],
                    ['label' => 'Fire Safety Training', 'value' => $this->formatValue($fac?->fireSafetyTraining)],
                    ['label' => 'Fire Safety Training Certificate', 'value' => $this->formatFileLink($fac?->fireSafetyTrainingCertificate)],
                    ['label' => 'Emergency Exit Plan', 'value' => $this->formatFileLink($fac?->emergencyExitPlan)],
                    ['label' => 'Safety Signage Photos', 'value' => $this->formatFileLink($fac?->safetySignagePhotos)],
                    ['label' => 'Electrical Safety Certificate', 'value' => $this->formatFileLink($fac?->electricalSafetyCertificate)],
                    ['label' => 'Emergency Contact Numbers', 'value' => $this->formatArray($fac?->emergencyContactNumbers)],
                ], fn($f) => $f['value'] !== null),
            ],

            [
                'key' => 'pwd_accessibility_general_facility',
                'title' => '13. PWD Accessibility / General Facility',
                'type' => 'fields',
                'fields' => array_filter([
                    ['label' => 'Ramp Available', 'value' => $this->formatValue($fac?->rampAvailable)],
                    ['label' => 'Ramp Photo', 'value' => $this->formatFileLink($fac?->rampPhoto)],
                    ['label' => 'Ramp Specifications', 'value' => $this->formatValue($fac?->rampSpecifications)],
                    ['label' => 'Wheelchair Available', 'value' => $this->formatValue($fac?->wheelchairAvailable)],
                    ['label' => 'Number of Wheelchairs', 'value' => $this->formatValue($fac?->numberOfWheelchairs)],
                    ['label' => 'Wheelchair Photo', 'value' => $this->formatFileLink($fac?->wheelchairPhoto)],
                    ['label' => 'PWD Toilet Available', 'value' => $this->formatValue($fac?->pwdToiletAvailable)],
                    ['label' => 'PWD Toilet Photo', 'value' => $this->formatFileLink($fac?->pwdToiletPhoto)],
                    ['label' => 'Elevator/Lift for PWD', 'value' => $this->formatValue($fac?->elevatorLiftForPwd)],
                    ['label' => 'PWD Designated Parking', 'value' => $this->formatValue($fac?->pwdDesignatedParking)],
                    ['label' => 'PWD Accessibility Score', 'value' => $this->formatValue($fac?->pwdAccessibilityScore)],
                    ['label' => 'Total Washrooms', 'value' => $this->formatValue($fac?->totalWashrooms)],
                    ['label' => 'Washrooms Photos', 'value' => $this->formatFileLink($fac?->washroomsPhotos)],
                    ['label' => 'Separate Male/Female Washrooms', 'value' => $this->formatValue($fac?->separateMaleFemaleWashrooms)],
                    ['label' => 'Washroom Cleanliness', 'value' => $this->formatValue($fac?->washroomCleanliness)],
                    ['label' => 'Washroom Score', 'value' => $this->formatValue($fac?->washroomScore)],
                    ['label' => 'Industry Linkage MOU', 'value' => $this->formatValue($fac?->industryLinkageMou)],
                    ['label' => 'MOU Documents', 'value' => $this->formatFileLink($fac?->mouDocuments)],
                    ['label' => 'Job Placement Services', 'value' => $this->formatValue($fac?->jobPlacementServices)],
                    ['label' => 'Placement Cell Details', 'value' => $this->formatValue($fac?->placementCellDetails)],
                    ['label' => 'Placement Records', 'value' => $this->formatFileLink($fac?->placementRecords)],
                    ['label' => 'Sports Facilities', 'value' => $this->formatValue($fac?->sportsFacilities)],
                    ['label' => 'Sports Facilities Details', 'value' => $this->formatValue($fac?->sportsFacilitiesDetails)],
                    ['label' => 'Sports Area Photos', 'value' => $this->formatFileLink($fac?->sportsAreaPhotos)],
                    ['label' => 'Hostel Facility', 'value' => $this->formatValue($fac?->hostelFacility)],
                    ['label' => 'Hostel Capacity', 'value' => $this->formatValue($fac?->hostelCapacity)],
                    ['label' => 'Hostel Photos', 'value' => $this->formatFileLink($fac?->hostelPhotos)],
                    ['label' => 'Transport Facility', 'value' => $this->formatValue($fac?->transportFacility)],
                    ['label' => 'Number of Vehicles', 'value' => $this->formatValue($fac?->numberOfVehicles)],
                    ['label' => 'Vehicle Registration Documents', 'value' => $this->formatFileLink($fac?->vehicleRegistrationDocuments)],
                    ['label' => 'Transport Routes', 'value' => $this->formatValue($fac?->transportRoutes)],
                    ['label' => 'Library Available', 'value' => $this->formatValue($fac?->libraryAvailable)],
                    ['label' => 'Library Type', 'value' => $this->formatArray($fac?->libraryType)],
                    ['label' => 'Number of Books', 'value' => $this->formatValue($fac?->numberOfBooks)],
                    ['label' => 'Library Photo', 'value' => $this->formatFileLink($fac?->libraryPhoto)],
                    ['label' => 'Library Catalog', 'value' => $this->formatFileLink($fac?->libraryCatalog)],
                    ['label' => 'Feedback Mechanism', 'value' => $this->formatValue($fac?->feedbackMechanism)],
                    ['label' => 'Feedback Form Sample', 'value' => $this->formatFileLink($fac?->feedbackFormSamplePath)],
                    ['label' => 'Digital Literacy Programs', 'value' => $this->formatValue($fac?->digitalLiteracyPrograms)],
                    ['label' => 'Computer Lab for IT', 'value' => $this->formatValue($fac?->computerLabForIt)],
                    ['label' => 'Number of Computers', 'value' => $this->formatValue($fac?->numberOfComputers)],
                    ['label' => 'IT Lab Photo', 'value' => $this->formatFileLink($fac?->itLabPhoto)],
                    ['label' => 'Environmental Sustainability', 'value' => $this->formatValue($fac?->environmentalSustainability)],
                    ['label' => 'Sustainability Initiatives', 'value' => $this->formatArray($fac?->sustainabilityInitiatives)],
                    ['label' => 'Sustainability Evidence', 'value' => $this->formatFileLink($fac?->sustainabilityEvidence)],
                    ['label' => 'Parking Area Available', 'value' => $this->formatValue($fac?->parkingAreaAvailable)],
                    ['label' => 'Parking Capacity', 'value' => $this->formatValue($fac?->parkingCapacity)],
                    ['label' => 'Parking Area Photo', 'value' => $this->formatFileLink($fac?->parkingAreaPhoto)],
                    ['label' => 'Staff Room Available', 'value' => $this->formatValue($fac?->staffRoomAvailable)],
                    ['label' => 'Staff Room Photo', 'value' => $this->formatFileLink($fac?->staffRoomPhoto)],
                    ['label' => 'Clean Drinking Water', 'value' => $this->formatValue($fac?->cleanDrinkingWater)],
                    ['label' => 'Water Source', 'value' => $this->formatValue($fac?->waterSource)],
                    ['label' => 'Water Facility Photo', 'value' => $this->formatFileLink($fac?->waterFacilityPhoto)],
                ], fn($f) => $f['value'] !== null),
            ],

            [
                'key' => 'bank_account_financial_details',
                'title' => '14. Bank Account & Financial Details',
                'type' => 'fields',
                'fields' => array_filter([
                    ['label' => 'Bank', 'value' => $bankName],
                    ['label' => 'Branch Name', 'value' => $this->formatValue($fac?->branchName)],
                    ['label' => 'Branch Code', 'value' => $this->formatValue($fac?->branchCode)],
                    ['label' => 'Account Title', 'value' => $this->formatValue($fac?->accountTitle)],
                    ['label' => 'Account Number', 'value' => $this->formatValue($fac?->accountNumber)],
                    ['label' => 'IBAN Number', 'value' => $this->formatValue($fac?->ibanNumber)],
                    ['label' => 'Account Type', 'value' => $this->formatValue($fac?->accountType)],
                    ['label' => 'Account Opening Date', 'value' => optional($fac?->accountOpeningDate)->format('d-m-Y')],
                    ['label' => 'Minimum Balance', 'value' => $this->formatValue($fac?->minimumBalance)],
                    ['label' => 'Bank Statement (Last 3 Months)', 'value' => $this->formatFileLink($fac?->bankStatement)],
                    ['label' => 'Bank Account Certificate', 'value' => $this->formatFileLink($fac?->bankAccountCertificate)],
                    ['label' => 'Budget Allocation Document', 'value' => $this->formatFileLink($fac?->budgetAllocationDocument)],
                ], fn($f) => $f['value'] !== null),
            ],
        ]);
    }
}

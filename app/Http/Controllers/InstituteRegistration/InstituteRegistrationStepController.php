<?php

namespace App\Http\Controllers\InstituteRegistration;

use App\Http\Controllers\Controller;
use App\Enums\RegistrationRoleCode;
use App\Http\Requests\InstituteRegistration\SavePrincipalHeadRequest;
use App\Http\Requests\InstituteRegistration\SaveLeaseAgreementRequest;
use App\Http\Requests\InstituteRegistration\SaveLayoutPlanBuildingApprovalRequest;
use App\Http\Requests\InstituteRegistration\SaveNtnFbrRegistrationRequest;
use App\Http\Requests\InstituteRegistration\SaveAffidavitComplianceRequest;
use App\Http\Requests\InstituteRegistration\SaveFirmRegistrationRequest;
use App\Http\Requests\InstituteRegistration\SaveAdministrativeStaffRequest;
use App\Http\Requests\InstituteRegistration\SaveStaffMemberRequest;
use App\Http\Requests\InstituteRegistration\SaveClassroomRequest;
use App\Http\Requests\InstituteRegistration\SaveTeacherRequest;
use App\Http\Requests\InstituteRegistration\SaveLabsWorkshopDetailsRequest;
use App\Http\Requests\InstituteRegistration\SaveBiometricAttendanceSystemRequest;
use App\Http\Requests\InstituteRegistration\SaveCctvSystemRequest;
use App\Http\Requests\InstituteRegistration\SaveHealthSafetyRequest;
use App\Http\Requests\InstituteRegistration\SavePwdAccessibilityGeneralFacilityRequest;
use App\Http\Requests\InstituteRegistration\SaveBankAccountFinancialDetailsRequest;
use App\Http\Requests\InstituteRegistration\SaveInstituteBasicInfoRequest;
use App\Models\Institute;
use App\Models\AdministrativeStaff;
use App\Models\AdminStaffMember;
use App\Models\RegAssignedQualification;
use App\Models\LabsWorkshopDetail;
use App\Models\ClassroomDetail;
use App\Models\ApplicationType;
use App\Models\OwnershipStatus;
use App\Models\RegFacilitiesCompliance;
use App\Models\RegRegistrationDocuments;
use App\Models\InstituteApplication;
use App\Models\OcrResult;
use App\Models\Qualification;
use App\Models\RegInstituteTeacher;
use App\Models\Teacher;
use App\Services\FileHandlerService;
use App\Services\InstituteFilledStepsService;
use App\Services\InstituteEvaluationAutoCreateService;
use App\Services\InstituteEvaluationScoringService;
use App\Services\DocumentValidationService;
use App\Jobs\ProcessOcrJob;
use App\Helpers\RegistrationHelper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class InstituteRegistrationStepController extends Controller
{
    public function savePrincipalHead(SavePrincipalHeadRequest $request, FileHandlerService $fileHandlerService): JsonResponse
    {
        $loginId = Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserId();
        
        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        $existingRegDocs = RegRegistrationDocuments::query()
            ->where('instituteUserId', $instituteUserId)
            ->first();

        // Enforce required files only if there is no existing stored path.
        $requiredIfMissing = [
            'principal_cnic_front' => 'principalCnicFront',
            'principal_cnic_back' => 'principalCnicBack',
            'degree_certificate_copy' => 'degreeCertificateCopy',
            'experience_certificate' => 'experienceCertificate',
            'cv' => 'cv',
            'profile_picture' => 'profilePicture',
            'appointment_letter' => 'appointmentLetter',
        ];

        foreach ($requiredIfMissing as $inputKey => $dbField) {
            $hasExisting = $existingRegDocs && !empty($existingRegDocs->{$dbField});
            if (!$hasExisting && !$request->hasFile($inputKey)) {
                return response()->json([
                    'message' => 'Validation error',
                    'errors' => [
                        $inputKey => ["The {$inputKey} field is required."],
                    ],
                ], 422);
            }
        }

        // Get or create institute from institutes table (parent table)
        // Note: tbl_institute uses 'uid' (links to login.loginId)
        $institute = Institute::firstOrCreate(
            ['uid' => $loginId],
            []
        );

        // Ensure RegFacilitiesCompliance exists with correct instituteId
        RegFacilitiesCompliance::firstOrCreate(
            ['instituteUserId' => $instituteUserId],
            ['instituteId' => $institute->instituteId]
        );

        $payload = $request->validated();

        // Normalize dates: accept d-m-Y or Y-m-d
        $payload['date_of_birth'] = $this->normalizeDate($payload['date_of_birth']);
        $payload['joining_date'] = $this->normalizeDate($payload['joining_date']);

        // Compute derived fields (server authoritative)
        if (!empty($payload['date_of_birth'])) {
            $payload['age'] = Carbon::parse($payload['date_of_birth'])->age;
        }
        $payload['total_experience'] = (int) ($payload['industry_experience'] ?? 0) + (int) ($payload['teaching_experience'] ?? 0);

        $qualificationScore = $this->calculateQualificationScore(
            (string) ($payload['highest_qualification'] ?? ''),
            (int) ($payload['industry_experience'] ?? 0)
        );

        // Handle file uploads with proper error handling for security validation failures
        try {
            $principalCnicFront = $fileHandlerService->uploadFile(
                $request->file('principal_cnic_front'),
                'principal-head-details',
                null,
                $existingRegDocs->principalCnicFront ?? null
            );
            $principalCnicBack = $fileHandlerService->uploadFile(
                $request->file('principal_cnic_back'),
                'principal-head-details',
                null,
                $existingRegDocs->principalCnicBack ?? null
            );
            $degreeCertificate = $fileHandlerService->uploadFile(
                $request->file('degree_certificate_copy'),
                'principal-head-details',
                null,
                $existingRegDocs->degreeCertificateCopy ?? null
            );
            $professionalCertifications = $fileHandlerService->uploadFile(
                $request->file('professional_certifications'),
                'principal-head-details',
                null,
                $existingRegDocs->professionalCertifications ?? null
            );
            $experienceCertificate = $fileHandlerService->uploadFile(
                $request->file('experience_certificate'),
                'principal-head-details',
                null,
                $existingRegDocs->experienceCertificate ?? null
            );
            $cv = $fileHandlerService->uploadFile(
                $request->file('cv'),
                'principal-head-details',
                null,
                $existingRegDocs->cv ?? null
            );
            $profilePicture = $fileHandlerService->uploadFile(
                $request->file('profile_picture'),
                'principal-head-details',
                null,
                $existingRegDocs->profilePicture ?? null
            );
            $appointmentLetter = $fileHandlerService->uploadFile(
                $request->file('appointment_letter'),
                'principal-head-details',
                null,
                $existingRegDocs->appointmentLetter ?? null
            );
        } catch (\InvalidArgumentException $e) {
            // Security validation failure (MIME type mismatch)
            Log::warning('File upload security validation failed', [
                'institute_user_id' => $instituteUserId,
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'message' => 'File upload failed security validation.',
                'errors' => [
                    'file_upload' => ['The uploaded file does not match the expected file type. Please ensure you are uploading a valid file.'],
                ],
            ], 422);
        } catch (\Exception $e) {
            // Other file upload errors
            Log::error('File upload error', [
                'institute_user_id' => $instituteUserId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json([
                'message' => 'An error occurred while uploading files. Please try again.',
                'errors' => [
                    'file_upload' => ['File upload failed. Please ensure files are valid and try again.'],
                ],
            ], 500);
        }

        $regDocs = RegRegistrationDocuments::updateOrCreate(
            ['instituteUserId' => $instituteUserId],
            [
                'instituteId' => $institute->instituteId,
                'name' => $payload['name'],
                'cnic' => $payload['cnic'],
                'principalCnicFront' => $principalCnicFront,
                'principalCnicBack' => $principalCnicBack,
                'dateOfBirth' => $payload['date_of_birth'],
                'age' => $payload['age'],
                'gender' => $payload['gender'],
                'email' => $payload['email'],
                'mobilePhone' => $payload['mobile_phone'],
                'telephone' => $payload['telephone'] ?? null,
                'highestQualification' => $payload['highest_qualification'],
                'fieldOfStudy' => $payload['field_of_study'],
                'degreeCertificateCopy' => $degreeCertificate,
                'professionalCertifications' => $professionalCertifications,
                'industryExperience' => $payload['industry_experience'],
                'teachingExperience' => $payload['teaching_experience'],
                'totalExperience' => $payload['total_experience'],
                'experienceCertificate' => $experienceCertificate,
                'cv' => $cv,
                'profilePicture' => $profilePicture,
                'appointmentLetter' => $appointmentLetter,
                'joiningDate' => $payload['joining_date'],
                'qualificationScore' => $qualificationScore,
            ]
        );

        // Keep institutes.filled_steps in sync with the actual saved data.
        app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);

        // Ensure draft evaluation exists and recompute after step save
        $this->recomputeDraftEvaluationAfterStepSave((int) $loginId, 'principal_head');

        $principalOcrDispatched = false;
        $cnicFrontPath = $regDocs->principalCnicFront;
        if (!empty($cnicFrontPath)) {
            $existingOcr = OcrResult::where('filePath', $cnicFrontPath)
                ->where('instituteUserId', $instituteUserId)
                ->where('documentType', 'principal_cnic_front')
                ->where('processingStatus', 'completed')
                ->exists();

            $fileChanged = $existingRegDocs && ($existingRegDocs->principalCnicFront !== $cnicFrontPath);

            if (!$existingOcr || $fileChanged) {
                try {
                    ProcessOcrJob::dispatch($instituteUserId, $cnicFrontPath, 'principal_cnic_front');
                    $principalOcrDispatched = true;
                    Log::info('Principal CNIC front OCR job dispatched after save', [
                        'instituteUserId' => $instituteUserId,
                        'file_path' => $cnicFrontPath,
                        'file_changed' => $fileChanged,
                    ]);
                } catch (\Throwable $e) {
                    Log::error('Failed to dispatch Principal CNIC OCR job', [
                        'error' => $e->getMessage(),
                        'instituteUserId' => $instituteUserId,
                        'file_path' => $cnicFrontPath,
                    ]);
                }
            }
        }

        $savedPayload = [
            'name' => $regDocs->name,
            'cnic' => $regDocs->cnic,
            'mobile_phone' => $regDocs->mobilePhone,
            'telephone' => $regDocs->telephone,
            'principal_cnic_front' => $regDocs->principalCnicFront,
            'principal_cnic_back' => $regDocs->principalCnicBack,
            'degree_certificate_copy' => $regDocs->degreeCertificateCopy,
            'professional_certifications' => $regDocs->professionalCertifications,
            'experience_certificate' => $regDocs->experienceCertificate,
            'cv' => $regDocs->cv,
            'profile_picture' => $regDocs->profilePicture,
            'appointment_letter' => $regDocs->appointmentLetter,
        ];

        if ($principalOcrDispatched && !empty($cnicFrontPath)) {
            return response()->json([
                'ok' => true,
                'message' => 'Principal/Head details saved successfully. Processing documents for verification...',
                'ocr_processing_required' => true,
                'files' => ['principal_cnic_front' => $cnicFrontPath],
                'nextStep' => 'lease_agreement',
                'saved' => $savedPayload,
            ]);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Principal/Head details saved successfully.',
            'nextStep' => 'lease_agreement',
            'saved' => $savedPayload,
        ]);
    }

    private function normalizeDate(?string $value): ?string
    {
        if (!$value) {
            return null;
        }

        // d-m-Y
        if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $value)) {
            return Carbon::createFromFormat('d-m-Y', $value)->format('Y-m-d');
        }

        // Fall back to Carbon parsing
        return Carbon::parse($value)->format('Y-m-d');
    }

    private function calculateQualificationScore(string $qualification, int $industryExp): int
    {
        // Degrees higher than DAE: PhD, Masters, B.E./B.Tech, BS Engg., Bachelors
        $degreesHigherThanDAE = ['PhD', 'Masters', 'B.E./B.Tech', 'BS Engg.', 'Bachelors'];
        
        if (in_array($qualification, $degreesHigherThanDAE, true)) {
            return 5;
        }

        if ($qualification === 'DAE') {
            return 3;
        }

        return 0;
    }

    /**
     * Helper method to recompute draft evaluation after step save.
     * This ensures draft evaluation stays in sync with latest registration data.
     * 
     * @param int $userId
     * @param string $stepName Name of the step being saved (for logging)
     * @return void
     */
    private function recomputeDraftEvaluationAfterStepSave(int $userId, string $stepName): void
    {
        try {
            app(InstituteEvaluationAutoCreateService::class)->recomputeDraftEvaluationForUser($userId);
        } catch (\Throwable $e) {
            // Log but don't fail the step save if evaluation recomputation fails
            Log::warning('Failed to recompute draft evaluation after step save', [
                'user_id' => $userId,
                'step' => $stepName,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Build per-file status for OCR polling (matches Alpine steps: overall_status + file keys).
     */
    private function ocrResultToModalFileStatus(?OcrResult $ocr): array
    {
        if (!$ocr) {
            return [
                'status' => 'pending',
                'message' => 'Queued for processing...',
            ];
        }

        $message = match ($ocr->processingStatus) {
            'processing' => 'Processing...',
            'completed' => 'OCR completed successfully',
            'failed' => 'OCR failed. Please reupload with correct data or clear image.',
            'pending' => 'OCR pending...',
            default => 'Unknown status',
        };

        return [
            'status' => $ocr->processingStatus,
            'message' => $message,
            'error' => $ocr->errorMessage,
        ];
    }

    /**
     * Single-document OCR status for polling (overall_status + one file key).
     *
     * @return array{overall_status: string}|null
     */
    private function buildSingleFileOcrStatusPayload(
        ?string $filePath,
        int $instituteUserId,
        string $documentType,
        string $frontendFileKey
    ): ?array {
        if (!$filePath || !is_string($filePath)) {
            return null;
        }

        $ocr = OcrResult::where('filePath', $filePath)
            ->where('instituteUserId', $instituteUserId)
            ->where('documentType', $documentType)
            ->latest()
            ->first();

        $file = $this->ocrResultToModalFileStatus($ocr);

        return [
            'overall_status' => $file['status'] ?? 'pending',
            $frontendFileKey => $file,
        ];
    }

    /**
     * JSON response for validate-* OCR endpoints (shared shape for Alpine steps).
     *
     * @param  array{valid: bool, errors?: array}  $result
     */
    private function jsonOcrValidateResponse(array $result, ?string $nextStepOnSuccess): JsonResponse
    {
        $valid = (bool) ($result['valid'] ?? false);
        $errors = $result['errors'] ?? [];
        $formatted = [];
        foreach ($errors as $field => $data) {
            if (is_array($data) && isset($data['message'])) {
                $formatted[$field] = $data;
            } else {
                $formatted[$field] = ['message' => is_string($data) ? $data : (string) json_encode($data)];
            }
        }

        return response()->json([
            'ok' => $valid,
            'valid' => $valid,
            'message' => $valid ? 'Validation passed.' : ($result['message'] ?? 'Validation failed.'),
            'nextStep' => $valid ? $nextStepOnSuccess : null,
            'errors' => $formatted,
        ], $valid ? 200 : 422);
    }

    /**
     * Save Lease Agreement / Ownership Proof details
     *
     * @param SaveLeaseAgreementRequest $request
     * @param FileHandlerService $fileHandlerService
     * @return JsonResponse
     */
    public function saveLeaseAgreement(
        SaveLeaseAgreementRequest $request,
        FileHandlerService $fileHandlerService
    ): JsonResponse {
        $loginId = Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserId();
        
        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        $existingRegDocs = RegRegistrationDocuments::where('instituteUserId', $instituteUserId)->first();

        // Get ownership status IDs
        $ownedStatusId = OwnershipStatus::where('statusName', 'Owner')->value('ownershipStatusId');
        $leasedStatusId = OwnershipStatus::whereIn('statusName', ['Leased', 'Rented', 'Lease', 'Leased/Rented'])
            ->value('ownershipStatusId');
        
        $ownershipStatusId = (int) $request->input('ownership_status_id');
        $isLeased = ($leasedStatusId && $ownershipStatusId == $leasedStatusId);

        // Enforce required files only if there is no existing stored path
        $requiredIfMissing = [];
        
        if (!$isLeased) {
            // Owned: require ownership documents
            $requiredIfMissing['ownership_deed'] = 'ownershipDeed';
            $requiredIfMissing['property_registration_document'] = 'propertyDocument';
        } else {
            // Leased: require lease documents
            $requiredIfMissing['lease_agreement'] = 'leaseAgreement';
            $requiredIfMissing['rental_agreement_registration'] = 'rentalAgreement';
        }

        foreach ($requiredIfMissing as $inputKey => $dbField) {
            $hasExisting = $existingRegDocs && !empty($existingRegDocs->{$dbField});
            if (!$hasExisting && !$request->hasFile($inputKey)) {
                return response()->json([
                    'message' => 'Validation error',
                    'errors' => [
                        $inputKey => ["The {$inputKey} field is required."],
                    ],
                ], 422);
            }
        }

        // Get or create institute from institutes table (parent table)
        $institute = Institute::firstOrCreate(
            ['uid' => $loginId],
            []
        );

        // Ensure RegFacilitiesCompliance exists with correct instituteId
        RegFacilitiesCompliance::firstOrCreate(
            ['instituteUserId' => $instituteUserId],
            ['instituteId' => $institute->instituteId]
        );

        $payload = $request->validated();

        // Normalize dates: accept d-m-Y or Y-m-d
        if (isset($payload['lease_start_date'])) {
            $payload['lease_start_date'] = $this->normalizeDate($payload['lease_start_date']);
        }
        if (isset($payload['lease_end_date'])) {
            $payload['lease_end_date'] = $this->normalizeDate($payload['lease_end_date']);
        }

        // Calculate lease duration if dates are provided
        if (!empty($payload['lease_start_date']) && !empty($payload['lease_end_date'])) {
            $start = Carbon::parse($payload['lease_start_date']);
            $end = Carbon::parse($payload['lease_end_date']);
            $daysDiff = $start->diffInDays($end);
            $payload['lease_duration'] = round($daysDiff / 365.25, 2); // More accurate calculation
            
            // Validate duration is at least 3 years
            if ($isLeased && $payload['lease_duration'] < 3) {
                return response()->json([
                    'message' => 'Validation error',
                    'errors' => [
                        'lease_duration' => ['Lease duration must be at least 3 years.'],
                    ],
                ], 422);
            }
        }

        // Handle file uploads with proper error handling
        try {
            $ownershipDeed = null;
            $propertyDocument = null;
            $leaseAgreement = null;
            $rentalAgreement = null;

            if (!$isLeased) {
                // Owned: upload ownership documents
                $ownershipDeed = $fileHandlerService->uploadFile(
                    $request->file('ownership_deed'),
                    'lease-agreement',
                    null,
                    $existingRegDocs->ownershipDeed ?? null
                );
                $propertyDocument = $fileHandlerService->uploadFile(
                    $request->file('property_registration_document'),
                    'lease-agreement',
                    null,
                    $existingRegDocs->propertyDocument ?? null
                );
            } else {
                // Leased: upload lease documents
                $leaseAgreement = $fileHandlerService->uploadFile(
                    $request->file('lease_agreement'),
                    'lease-agreement',
                    null,
                    $existingRegDocs->leaseAgreement ?? null
                );
                $rentalAgreement = $fileHandlerService->uploadFile(
                    $request->file('rental_agreement_registration'),
                    'lease-agreement',
                    null,
                    $existingRegDocs->rentalAgreement ?? null
                );
            }
        } catch (\InvalidArgumentException $e) {
            // Security validation failure (MIME type mismatch)
            Log::warning('File upload security validation failed', [
                'instituteUserId' => $instituteUserId,
                'step' => 'lease_agreement',
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'message' => 'File upload failed security validation.',
                'errors' => [
                    'file_upload' => [
                        'The uploaded file does not match the expected file type. ' .
                        'Please ensure you are uploading a valid file.'
                    ],
                ],
            ], 422);
        } catch (\Exception $e) {
            // Other file upload errors
            Log::error('File upload error', [
                'instituteUserId' => $instituteUserId,
                'step' => 'lease_agreement',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json([
                'message' => 'An error occurred while uploading files. Please try again.',
                'errors' => [
                    'file_upload' => [
                        'File upload failed. Please ensure files are valid and try again.'
                    ],
                ],
            ], 500);
        }

        // Prepare save data
        $saveData = [
            'instituteUserId' => $instituteUserId,
                    'instituteId' => $institute->instituteId,
            'ownershipStatusId' => $ownershipStatusId,
        ];

        // Add ownership fields if not leased
        if (!$isLeased) {
            $saveData['ownershipDeed'] = $ownershipDeed ?? $existingRegDocs->ownershipDeed ?? null;
            $saveData['propertyDocument'] = $propertyDocument ?? $existingRegDocs->propertyDocument ?? null;
            // Clear lease fields
            $saveData['leaseAgreement'] = null;
            $saveData['leaseStartDate'] = null;
            $saveData['leaseEndDate'] = null;
            $saveData['leaseDuration'] = null;
            $saveData['lessorName'] = null;
            $saveData['lessorCnic'] = null;
            $saveData['lessorContact'] = null;
            $saveData['monthlyAnnualRent'] = null;
            $saveData['rentalAgreement'] = null;
        } else {
            // Add lease fields if leased
            $saveData['leaseAgreement'] = $leaseAgreement ?? $existingRegDocs->leaseAgreement ?? null;
            $saveData['leaseStartDate'] = $payload['lease_start_date'] ?? null;
            $saveData['leaseEndDate'] = $payload['lease_end_date'] ?? null;
            $saveData['leaseDuration'] = isset($payload['lease_duration']) ? (int) round($payload['lease_duration']) : null;
            $saveData['lessorName'] = $payload['lessor_name'] ?? null;
            $saveData['lessorCnic'] = $payload['lessor_cnic'] ?? null;
            $saveData['lessorContact'] = $payload['lessor_contact'] ?? null;
            $saveData['monthlyAnnualRent'] = isset($payload['monthly_annual_rent']) ? (int) $payload['monthly_annual_rent'] : null;
            $saveData['rentalAgreement'] = $rentalAgreement ?? $existingRegDocs->rentalAgreement ?? null;
            // Clear ownership fields
            $saveData['ownershipDeed'] = null;
            $saveData['propertyDocument'] = null;
        }

        // Persist data
        $regDocs = RegRegistrationDocuments::updateOrCreate(
            ['instituteUserId' => $instituteUserId],
            $saveData
        );

        // Keep institutes.filled_steps in sync with the actual saved data.
        app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);

        // Ensure draft evaluation exists and recompute after step save
        $this->recomputeDraftEvaluationAfterStepSave((int) $loginId, 'lease_agreement');

        $leaseOcrDispatched = false;
        if ($isLeased) {
            $leaseFilePath = $regDocs->leaseAgreement;
            if (!empty($leaseFilePath)) {
                $existingLeaseOcr = OcrResult::where('filePath', $leaseFilePath)
                    ->where('instituteUserId', $instituteUserId)
                    ->where('documentType', 'lease_agreement')
                    ->where('processingStatus', 'completed')
                    ->exists();

                $leaseFileChanged = $existingRegDocs && ($existingRegDocs->leaseAgreement !== $leaseFilePath);

                if (!$existingLeaseOcr || $leaseFileChanged) {
                    try {
                        ProcessOcrJob::dispatch($instituteUserId, $leaseFilePath, 'lease_agreement');
                        $leaseOcrDispatched = true;
                        Log::info('Lease agreement OCR job dispatched after save', [
                            'instituteUserId' => $instituteUserId,
                            'file_path' => $leaseFilePath,
                            'file_changed' => $leaseFileChanged,
                        ]);
                    } catch (\Throwable $e) {
                        Log::error('Failed to dispatch Lease Agreement OCR job', [
                            'error' => $e->getMessage(),
                            'instituteUserId' => $instituteUserId,
                            'file_path' => $leaseFilePath,
                        ]);
                    }
                }
            }
        }

        $savedLease = [
            'ownership_status_id' => $regDocs->ownershipStatusId,
            'ownership_deed' => $regDocs->ownershipDeed,
            'property_registration_document' => $regDocs->propertyDocument,
            'lease_agreement' => $regDocs->leaseAgreement,
            'rental_agreement_registration' => $regDocs->rentalAgreement,
        ];

        if ($leaseOcrDispatched && $isLeased && !empty($regDocs->leaseAgreement)) {
            return response()->json([
                'ok' => true,
                'message' => 'Lease Agreement / Ownership Proof details saved successfully. Processing documents for verification...',
                'ocr_processing_required' => true,
                'files' => ['lease_agreement' => $regDocs->leaseAgreement],
                'nextStep' => 'layout_plan_building_approval',
                'saved' => $savedLease,
            ]);
        }

        // Return success response
        return response()->json([
            'ok' => true,
            'message' => 'Lease Agreement / Ownership Proof details saved successfully.',
            'nextStep' => 'layout_plan_building_approval',
            'saved' => $savedLease,
        ]);
    }

    /**
     * Save Layout Plan & Building Approval details
     *
     * @param SaveLayoutPlanBuildingApprovalRequest $request
     * @param FileHandlerService $fileHandlerService
     * @return JsonResponse
     */
    public function saveLayoutPlanBuildingApproval(
        SaveLayoutPlanBuildingApprovalRequest $request,
        FileHandlerService $fileHandlerService
    ): JsonResponse {
        $loginId = Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserId();
        
        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        // Load existing record (if editing)
        $existingRegDocs = RegRegistrationDocuments::where('instituteUserId', $instituteUserId)->first();

        // Enforce required files only if there is no existing stored path
        $requiredIfMissing = [
            'building_approval_certificate' => 'buildingApprovalCertificate',
            'approved_layout_plan' => 'approvedLayoutPlan',
            'fire_safety_certificate' => 'fireSafetyCertificate',
            'structural_safety_certificate' => 'structuralSafetyCertificate',
        ];

        foreach ($requiredIfMissing as $inputKey => $dbField) {
            $hasExisting = $existingRegDocs && !empty($existingRegDocs->{$dbField});
            if (!$hasExisting && !$request->hasFile($inputKey)) {
                return response()->json([
                    'message' => 'Validation error',
                    'errors' => [
                        $inputKey => ["The {$inputKey} field is required."],
                    ],
                ], 422);
            }
        }

        // Get or create institute from institutes table (parent table)
        $institute = Institute::firstOrCreate(
            ['uid' => $loginId],
            []
        );

        // Ensure RegFacilitiesCompliance exists with correct instituteId
        RegFacilitiesCompliance::firstOrCreate(
            ['instituteUserId' => $instituteUserId],
            ['instituteId' => $institute->instituteId]
        );

        $payload = $request->validated();

        // Convert independent_entrance from Yes/No to boolean (stored as string in DB)
        $independentEntrance = isset($payload['independent_entrance']) && $payload['independent_entrance'] === 'Yes' ? 'Yes' : 'No';

        // Handle file uploads with proper error handling
        try {
            $buildingApprovalCertificate = $fileHandlerService->uploadFile(
                $request->file('building_approval_certificate'),
                'layout-plan-building-approval',
                null,
                $existingRegDocs->buildingApprovalCertificate ?? null
            );
            
            $approvedLayoutPlan = $fileHandlerService->uploadFile(
                $request->file('approved_layout_plan'),
                'layout-plan-building-approval',
                null,
                $existingRegDocs->approvedLayoutPlan ?? null
            );
            
            $fireSafetyCertificate = $fileHandlerService->uploadFile(
                $request->file('fire_safety_certificate'),
                'layout-plan-building-approval',
                null,
                $existingRegDocs->fireSafetyCertificate ?? null
            );
            
            $buildingInsurance = $fileHandlerService->uploadFile(
                $request->file('building_insurance'),
                'layout-plan-building-approval',
                null,
                $existingRegDocs->buildingInsurance ?? null
            );
            
            $structuralSafetyCertificate = $fileHandlerService->uploadFile(
                $request->file('structural_safety_certificate'),
                'layout-plan-building-approval',
                null,
                $existingRegDocs->structuralSafetyCertificate ?? null
            );
            
        } catch (\InvalidArgumentException $e) {
            // Security validation failure (MIME type mismatch)
            Log::warning('File upload security validation failed', [
                'instituteUserId' => $instituteUserId,
                'step' => 'layout_plan_building_approval',
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'message' => 'File upload failed security validation.',
                'errors' => [
                    'file_upload' => [
                        'The uploaded file does not match the expected file type. ' .
                        'Please ensure you are uploading a valid file.'
                    ],
                ],
            ], 422);
            
        } catch (\Exception $e) {
            // Other file upload errors
            Log::error('File upload error', [
                'instituteUserId' => $instituteUserId,
                'step' => 'layout_plan_building_approval',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json([
                'message' => 'An error occurred while uploading files. Please try again.',
                'errors' => [
                    'file_upload' => [
                        'File upload failed. Please ensure files are valid and try again.'
                    ],
                ],
            ], 500);
        }

        // Persist data to database
        $regDocs = RegRegistrationDocuments::updateOrCreate(
            ['instituteUserId' => $instituteUserId],
            [
                'instituteId' => $institute->instituteId,
                'buildingApprovalCertificate' => $buildingApprovalCertificate ?? $existingRegDocs->buildingApprovalCertificate ?? null,
                'approvedLayoutPlan' => $approvedLayoutPlan ?? $existingRegDocs->approvedLayoutPlan ?? null,
                'totalBuildingArea' => $payload['total_building_area'] ?? null,
                'totalPlotArea' => $payload['total_plot_area'] ?? null,
                'numberOfFloors' => isset($payload['number_of_floors']) ? (int) $payload['number_of_floors'] : null,
                'buildingAge' => isset($payload['building_age']) ? (int) $payload['building_age'] : null,
                'buildingCondition' => $payload['building_condition'] ?? null,
                'buildingType' => $payload['building_type'] ?? null,
                'independentEntrance' => $independentEntrance,
                'emergencyExitGates' => isset($payload['emergency_exit_gates']) ? (int) $payload['emergency_exit_gates'] : null,
                'fireSafetyCertificate' => $fireSafetyCertificate ?? $existingRegDocs->fireSafetyCertificate ?? null,
                'buildingInsurance' => $buildingInsurance ?? $existingRegDocs->buildingInsurance ?? null,
                'structuralSafetyCertificate' => $structuralSafetyCertificate ?? $existingRegDocs->structuralSafetyCertificate ?? null,
            ]
        );

        // Keep institutes.filled_steps in sync with the actual saved data.
        app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);

        // Ensure draft evaluation exists and recompute after step save
        $this->recomputeDraftEvaluationAfterStepSave((int) $loginId, 'layout_plan_building_approval');

        // Return success response
        return response()->json([
            'ok' => true,
            'message' => 'Layout Plan & Building Approval details saved successfully.',
            'nextStep' => 'ntn_fbr_registration',
            'saved' => [
                'building_approval_certificate' => $regDocs->buildingApprovalCertificate,
                'approved_layout_plan' => $regDocs->approvedLayoutPlan,
                'fire_safety_certificate' => $regDocs->fireSafetyCertificate,
                'building_insurance' => $regDocs->buildingInsurance,
                'structural_safety_certificate' => $regDocs->structuralSafetyCertificate,
            ],
        ]);
    }

    /**
     * Save NTN & FBR Registration details
     *
     * @param SaveNtnFbrRegistrationRequest $request
     * @param FileHandlerService $fileHandlerService
     * @return JsonResponse
     */
    public function saveNtnFbrRegistration(
        SaveNtnFbrRegistrationRequest $request,
        FileHandlerService $fileHandlerService
    ): JsonResponse {
        $loginId = Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserId();
        
        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        // Load existing record (if editing)
        $existingRegDocs = RegRegistrationDocuments::where('instituteUserId', $instituteUserId)->first();

        // Enforce required files only if there is no existing stored path
        $requiredIfMissing = [
            'ntn_registration_certificate' => 'ntnRegistrationCertificate',
            'income_tax_returns' => 'incomeTaxReturns',
        ];

        // Conditional required files based on sales_tax_registration
        $salesTaxRegistered = $request->input('sales_tax_registration') === 'Yes';
        if ($salesTaxRegistered) {
            $requiredIfMissing['sales_tax_certificate'] = 'salesTaxCertificate';
        }

        foreach ($requiredIfMissing as $inputKey => $dbField) {
            $hasExisting = $existingRegDocs && !empty($existingRegDocs->{$dbField});
            if (!$hasExisting && !$request->hasFile($inputKey)) {
                return response()->json([
                    'message' => 'Validation error',
                    'errors' => [
                        $inputKey => ["The {$inputKey} field is required."],
                    ],
                ], 422);
            }
        }

        // Get or create institute from institutes table (parent table)
        $institute = Institute::firstOrCreate(
            ['uid' => $loginId],
            []
        );

        // Ensure RegFacilitiesCompliance exists with correct instituteId
        RegFacilitiesCompliance::firstOrCreate(
            ['instituteUserId' => $instituteUserId],
            ['instituteId' => $institute->instituteId]
        );

        $payload = $request->validated();

        // Normalize NTN number (remove spaces, ensure format)
        if (isset($payload['ntn_number'])) {
            $payload['ntn_number'] = str_replace(' ', '', $payload['ntn_number']);
        }

        // Normalize date: accept d-m-Y or Y-m-d
        if (isset($payload['ntn_issue_date'])) {
            $payload['ntn_issue_date'] = $this->normalizeDate($payload['ntn_issue_date']);
        }

        // Handle file uploads with proper error handling
        try {
            $ntnRegistrationCertificate = $fileHandlerService->uploadFile(
                $request->file('ntn_registration_certificate'),
                'ntn-fbr-registration',
                null,
                $existingRegDocs->ntnRegistrationCertificate ?? null
            );
            
            $salesTaxCertificate = null;
            if ($salesTaxRegistered) {
                $salesTaxCertificate = $fileHandlerService->uploadFile(
                    $request->file('sales_tax_certificate'),
                    'ntn-fbr-registration',
                    null,
                    $existingRegDocs->salesTaxCertificate ?? null
                );
            }
            
            $incomeTaxReturns = $fileHandlerService->uploadFile(
                $request->file('income_tax_returns'),
                'ntn-fbr-registration',
                null,
                $existingRegDocs->incomeTaxReturns ?? null
            );
            
            $taxClearanceCertificate = $fileHandlerService->uploadFile(
                $request->file('tax_clearance_certificate'),
                'ntn-fbr-registration',
                null,
                $existingRegDocs->taxClearanceCertificate ?? null
            );
            
        } catch (\InvalidArgumentException $e) {
            // Security validation failure (MIME type mismatch)
            Log::warning('File upload security validation failed', [
                'instituteUserId' => $instituteUserId,
                'step' => 'ntn_fbr_registration',
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'message' => 'File upload failed security validation.',
                'errors' => [
                    'file_upload' => [
                        'The uploaded file does not match the expected file type. ' .
                        'Please ensure you are uploading a valid file.'
                    ],
                ],
            ], 422);
            
        } catch (\Exception $e) {
            // Other file upload errors
            Log::error('File upload error', [
                'instituteUserId' => $instituteUserId,
                'step' => 'ntn_fbr_registration',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json([
                'message' => 'An error occurred while uploading files. Please try again.',
                'errors' => [
                    'file_upload' => [
                        'File upload failed. Please ensure files are valid and try again.'
                    ],
                ],
            ], 500);
        }

        // Persist data to database
        $regDocs = RegRegistrationDocuments::updateOrCreate(
            ['instituteUserId' => $instituteUserId],
            [
                'instituteId' => $institute->instituteId,
                'ntnNumber' => $payload['ntn_number'] ?? null,
                'ntnRegistrationCertificate' => $ntnRegistrationCertificate ?? $existingRegDocs->ntnRegistrationCertificate ?? null,
                'ntnIssueDate' => $payload['ntn_issue_date'] ?? null,
                'salesTaxRegistration' => $payload['sales_tax_registration'] ?? null,
                'salesTaxNumber' => $salesTaxRegistered ? ($payload['sales_tax_number'] ?? null) : null,
                'salesTaxCertificate' => $salesTaxRegistered ? ($salesTaxCertificate ?? $existingRegDocs->salesTaxCertificate ?? null) : null,
                'incomeTaxReturns' => $incomeTaxReturns ?? $existingRegDocs->incomeTaxReturns ?? null,
                'taxClearanceCertificate' => $taxClearanceCertificate ?? $existingRegDocs->taxClearanceCertificate ?? null,
            ]
        );

        // Trigger OCR for NTN certificate after save (only if not already processed for this document type)
        $ntnOcrDispatched = false;
        $ntnCertPath = $ntnRegistrationCertificate ?? $existingRegDocs->ntnRegistrationCertificate ?? null;
        if (!empty($ntnCertPath)) {
            $existingOcr = OcrResult::where('filePath', $ntnCertPath)
                ->where('instituteUserId', $instituteUserId)
                ->where('documentType', 'ntn_certificate')
                ->where('processingStatus', 'completed')
                ->exists();

            $fileChanged = false;
            if ($existingRegDocs && $existingRegDocs->ntnRegistrationCertificate !== $ntnCertPath) {
                $fileChanged = true;
            }

            if (!$existingOcr || $fileChanged) {
                try {
                    ProcessOcrJob::dispatch(
                        $instituteUserId,
                        $ntnCertPath,
                        'ntn_certificate'
                    );
                    $ntnOcrDispatched = true;

                    Log::info('NTN Registration Certificate OCR job dispatched after save', [
                        'instituteUserId' => $instituteUserId,
                        'file_path' => $ntnCertPath,
                        'file_changed' => $fileChanged,
                    ]);
                } catch (\Exception $e) {
                    Log::error('Failed to dispatch NTN Registration Certificate OCR job', [
                        'error' => $e->getMessage(),
                        'instituteUserId' => $instituteUserId,
                        'file_path' => $ntnCertPath,
                    ]);
                }
            }
        }

        $incomeTaxPath = $incomeTaxReturns ?? $existingRegDocs->incomeTaxReturns ?? null;
        if (!empty($incomeTaxPath)) {
            // Check if OCR already exists for this file
            $existingOcr = OcrResult::where('filePath', $incomeTaxPath)
                ->where('instituteUserId', $instituteUserId)
                ->where('documentType', 'income_tax_returns')
                ->where('processingStatus', 'completed')
                ->exists();
            
            // Check if file changed (compare with existing record)
            $fileChanged = false;
            if ($existingRegDocs && $existingRegDocs->incomeTaxReturns !== $incomeTaxPath) {
                $fileChanged = true;
            }
            
            // Only trigger OCR if file is new or changed
            if (!$existingOcr || $fileChanged) {
                try {
                    ProcessOcrJob::dispatch(
                        $instituteUserId,
                        $incomeTaxPath,
                        'income_tax_returns'
                    );

                    Log::info('Income Tax Returns OCR job dispatched after save', [
                        'instituteUserId' => $instituteUserId,
                        'file_path' => $incomeTaxPath,
                        'file_changed' => $fileChanged,
                    ]);
                } catch (\Exception $e) {
                    Log::error('Failed to dispatch Income Tax Returns OCR job', [
                        'error' => $e->getMessage(),
                        'instituteUserId' => $instituteUserId,
                        'file_path' => $incomeTaxPath,
                    ]);
                }
            }
        }

        // Keep institutes.filled_steps in sync with the actual saved data.
        app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);

        // Ensure draft evaluation exists and recompute after step save
        $this->recomputeDraftEvaluationAfterStepSave((int) $loginId, 'ntn_fbr_registration');

        $savedNtn = [
            'ntn_registration_certificate' => $regDocs->ntnRegistrationCertificate,
            'sales_tax_certificate' => $regDocs->salesTaxCertificate,
            'income_tax_returns' => $regDocs->incomeTaxReturns,
            'tax_clearance_certificate' => $regDocs->taxClearanceCertificate,
        ];

        if ($ntnOcrDispatched && !empty($ntnCertPath)) {
            return response()->json([
                'ok' => true,
                'message' => 'NTN & FBR Registration details saved successfully. Processing NTN certificate for verification...',
                'ocr_processing_required' => true,
                'files' => ['ntn_certificate' => $ntnCertPath],
                'nextStep' => 'affidavit_compliance',
                'saved' => $savedNtn,
            ]);
        }

        // Return success response
        return response()->json([
            'ok' => true,
            'message' => 'NTN & FBR Registration details saved successfully. OCR processing for Income Tax Returns has been started.',
            'nextStep' => 'affidavit_compliance',
            'saved' => $savedNtn,
        ]);
    }

    /**
     * Get OCR status for NTN Registration Certificate (AJAX)
     */
    public function getNtnCertificateOcrStatus(): JsonResponse
    {
        $instituteUserId = RegistrationHelper::getInstituteUserId();

        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        $regDocs = RegRegistrationDocuments::where('instituteUserId', $instituteUserId)->first();
        $filePath = $regDocs?->ntnRegistrationCertificate;

        if (!$filePath || !is_string($filePath)) {
            return response()->json(['ok' => true, 'status' => null]);
        }

        $payload = $this->buildSingleFileOcrStatusPayload(
            $filePath,
            $instituteUserId,
            'ntn_certificate',
            'ntn_certificate'
        );

        return response()->json([
            'ok' => true,
            'status' => $payload,
        ]);
    }

    public function getPrincipalCnicOcrStatus(): JsonResponse
    {
        $instituteUserId = RegistrationHelper::getInstituteUserId();

        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        $regDocs = RegRegistrationDocuments::where('instituteUserId', $instituteUserId)->first();
        $payload = $this->buildSingleFileOcrStatusPayload(
            $regDocs?->principalCnicFront,
            $instituteUserId,
            'principal_cnic_front',
            'principal_cnic_front'
        );

        return response()->json(['ok' => true, 'status' => $payload]);
    }

    public function getLeaseAgreementOcrStatus(): JsonResponse
    {
        $instituteUserId = RegistrationHelper::getInstituteUserId();

        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        $regDocs = RegRegistrationDocuments::where('instituteUserId', $instituteUserId)->first();
        $payload = $this->buildSingleFileOcrStatusPayload(
            $regDocs?->leaseAgreement,
            $instituteUserId,
            'lease_agreement',
            'lease_agreement'
        );

        return response()->json(['ok' => true, 'status' => $payload]);
    }

    public function getAffidavitComplianceOcrStatus(): JsonResponse
    {
        $instituteUserId = RegistrationHelper::getInstituteUserId();

        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        $regDocs = RegRegistrationDocuments::where('instituteUserId', $instituteUserId)->first();
        $payload = $this->buildSingleFileOcrStatusPayload(
            $regDocs?->signatoryCnicCopyFront,
            $instituteUserId,
            'signatory_cnic_copy_front',
            'signatory_cnic_copy_front'
        );

        return response()->json(['ok' => true, 'status' => $payload]);
    }

    public function getBankAccountFinancialOcrStatus(): JsonResponse
    {
        $instituteUserId = RegistrationHelper::getInstituteUserId();

        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        $facilities = RegFacilitiesCompliance::where('instituteUserId', $instituteUserId)->first();
        $payload = $this->buildSingleFileOcrStatusPayload(
            $facilities?->bankStatement,
            $instituteUserId,
            'bank_statement',
            'bank_statement'
        );

        return response()->json(['ok' => true, 'status' => $payload]);
    }

    public function validatePrincipalCnicOcr(Request $request): JsonResponse
    {
        $instituteUserId = RegistrationHelper::getInstituteUserId();

        if (!$instituteUserId) {
            return response()->json(['message' => 'Institute user not found.', 'errors' => ['user' => ['Institute user profile not found.']]], 422);
        }

        $request->validate(['cnic' => 'required|string']);

        $regDocs = RegRegistrationDocuments::where('instituteUserId', $instituteUserId)->first();
        $filePath = $regDocs?->principalCnicFront;
        if (!$filePath) {
            return response()->json(['valid' => false, 'message' => 'Document not found.', 'errors' => []], 422);
        }

        $ocrResult = OcrResult::where('filePath', $filePath)
            ->where('instituteUserId', $instituteUserId)
            ->where('documentType', 'principal_cnic_front')
            ->where('processingStatus', 'completed')
            ->latest()
            ->first();

        if (!$ocrResult) {
            return response()->json(['valid' => false, 'message' => 'OCR processing not completed yet.', 'errors' => []], 422);
        }

        $cnic = preg_replace('/\D/', '', (string) $request->input('cnic'));
        $validationService = app(DocumentValidationService::class);
        $result = $validationService->validateDocument(
            $filePath,
            ['cnic' => $cnic],
            'principal_cnic_front',
            $instituteUserId
        );

        return $this->jsonOcrValidateResponse($result, 'lease_agreement');
    }

    public function validateLeaseAgreementOcr(Request $request): JsonResponse
    {
        $instituteUserId = RegistrationHelper::getInstituteUserId();

        if (!$instituteUserId) {
            return response()->json(['message' => 'Institute user not found.', 'errors' => ['user' => ['Institute user profile not found.']]], 422);
        }

        $request->validate(['lessor_cnic' => 'required|string']);

        $regDocs = RegRegistrationDocuments::where('instituteUserId', $instituteUserId)->first();
        $filePath = $regDocs?->leaseAgreement;
        if (!$filePath) {
            return response()->json(['valid' => false, 'message' => 'Document not found.', 'errors' => []], 422);
        }

        $ocrResult = OcrResult::where('filePath', $filePath)
            ->where('instituteUserId', $instituteUserId)
            ->where('documentType', 'lease_agreement')
            ->where('processingStatus', 'completed')
            ->latest()
            ->first();

        if (!$ocrResult) {
            return response()->json(['valid' => false, 'message' => 'OCR processing not completed yet.', 'errors' => []], 422);
        }

        $lessorCnic = preg_replace('/\D/', '', (string) $request->input('lessor_cnic'));
        $validationService = app(DocumentValidationService::class);
        $result = $validationService->validateDocument(
            $filePath,
            ['lessor_cnic' => $lessorCnic],
            'lease_agreement',
            $instituteUserId
        );

        return $this->jsonOcrValidateResponse($result, 'layout_plan_building_approval');
    }

    public function validateNtnFbrRegistrationOcr(Request $request): JsonResponse
    {
        $instituteUserId = RegistrationHelper::getInstituteUserId();

        if (!$instituteUserId) {
            return response()->json(['message' => 'Institute user not found.', 'errors' => ['user' => ['Institute user profile not found.']]], 422);
        }

        $request->validate([
            'ntn_number' => 'required|string',
            'ntn_issue_date' => 'nullable|string',
        ]);

        $regDocs = RegRegistrationDocuments::where('instituteUserId', $instituteUserId)->first();
        $filePath = $regDocs?->ntnRegistrationCertificate;
        if (!$filePath) {
            return response()->json(['valid' => false, 'message' => 'Document not found.', 'errors' => []], 422);
        }

        $ocrResult = OcrResult::where('filePath', $filePath)
            ->where('instituteUserId', $instituteUserId)
            ->where('documentType', 'ntn_certificate')
            ->where('processingStatus', 'completed')
            ->latest()
            ->first();

        if (!$ocrResult) {
            return response()->json(['valid' => false, 'message' => 'OCR processing not completed yet.', 'errors' => []], 422);
        }

        $ntnIssue = $request->input('ntn_issue_date');
        if ($ntnIssue) {
            $ntnIssue = $this->normalizeDate((string) $ntnIssue) ?? $ntnIssue;
        }

        $validationService = app(DocumentValidationService::class);
        $result = $validationService->validateDocument(
            $filePath,
            [
                'ntn_number' => str_replace(' ', '', (string) $request->input('ntn_number')),
                'ntn_issue_date' => $ntnIssue,
            ],
            'ntn_certificate',
            $instituteUserId
        );

        return $this->jsonOcrValidateResponse($result, 'affidavit_compliance');
    }

    public function validateAffidavitComplianceOcr(Request $request): JsonResponse
    {
        $instituteUserId = RegistrationHelper::getInstituteUserId();

        if (!$instituteUserId) {
            return response()->json(['message' => 'Institute user not found.', 'errors' => ['user' => ['Institute user profile not found.']]], 422);
        }

        $request->validate(['signatory_cnic' => 'required|string']);

        $regDocs = RegRegistrationDocuments::where('instituteUserId', $instituteUserId)->first();
        $filePath = $regDocs?->signatoryCnicCopyFront;
        if (!$filePath) {
            return response()->json(['valid' => false, 'message' => 'Document not found.', 'errors' => []], 422);
        }

        $ocrResult = OcrResult::where('filePath', $filePath)
            ->where('instituteUserId', $instituteUserId)
            ->where('documentType', 'signatory_cnic_copy_front')
            ->where('processingStatus', 'completed')
            ->latest()
            ->first();

        if (!$ocrResult) {
            return response()->json(['valid' => false, 'message' => 'OCR processing not completed yet.', 'errors' => []], 422);
        }

        $cnic = preg_replace('/\D/', '', (string) $request->input('signatory_cnic'));
        $validationService = app(DocumentValidationService::class);
        $result = $validationService->validateDocument(
            $filePath,
            ['signatory_cnic' => $cnic],
            'signatory_cnic_copy_front',
            $instituteUserId
        );

        return $this->jsonOcrValidateResponse($result, 'firm_registration');
    }

    public function validateBankAccountFinancialOcr(Request $request): JsonResponse
    {
        $instituteUserId = RegistrationHelper::getInstituteUserId();

        if (!$instituteUserId) {
            return response()->json(['message' => 'Institute user not found.', 'errors' => ['user' => ['Institute user profile not found.']]], 422);
        }

        $request->validate(['iban_number' => 'required|string']);

        $facilities = RegFacilitiesCompliance::where('instituteUserId', $instituteUserId)->first();
        $filePath = $facilities?->bankStatement;
        if (!$filePath) {
            return response()->json(['valid' => false, 'message' => 'Document not found.', 'errors' => []], 422);
        }

        $ocrResult = OcrResult::where('filePath', $filePath)
            ->where('instituteUserId', $instituteUserId)
            ->where('documentType', 'bank_statement')
            ->where('processingStatus', 'completed')
            ->latest()
            ->first();

        if (!$ocrResult) {
            return response()->json(['valid' => false, 'message' => 'OCR processing not completed yet.', 'errors' => []], 422);
        }

        $iban = preg_replace('/\s+/', '', strtoupper((string) $request->input('iban_number')));
        $validationService = app(DocumentValidationService::class);
        $result = $validationService->validateDocument(
            $filePath,
            ['iban_number' => $iban],
            'bank_statement',
            $instituteUserId
        );

        return $this->jsonOcrValidateResponse($result, null);
    }

    /**
     * Save Affidavit & Compliance Declaration details
     *
     * @param SaveAffidavitComplianceRequest $request
     * @param FileHandlerService $fileHandlerService
     * @return JsonResponse
     */
    public function saveAffidavitCompliance(
        SaveAffidavitComplianceRequest $request,
        FileHandlerService $fileHandlerService
    ): JsonResponse {
        $loginId = Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserId();
        
        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        // Load existing record (if editing)
        $existingRegDocs = RegRegistrationDocuments::where('instituteUserId', $instituteUserId)->first();

        // Enforce required files only if there is no existing stored path
        $requiredIfMissing = [
            'affidavit_document' => 'affidavitDocument',
            'signatory_cnic_copy_front' => 'signatoryCnicCopyFront',
            'signatory_cnic_copy_back' => 'signatoryCnicCopyBack',
            'board_directors_partners_list' => 'boardDirectorsPartnersList',
            'directors_partners_cnics' => 'directorsPartnersCnics',
        ];

        foreach ($requiredIfMissing as $inputKey => $dbField) {
            $hasExisting = $existingRegDocs && !empty($existingRegDocs->{$dbField});
            if (!$hasExisting && !$request->hasFile($inputKey)) {
                return response()->json([
                    'message' => 'Validation error',
                    'errors' => [
                        $inputKey => ["The {$inputKey} field is required."],
                    ],
                ], 422);
            }
        }

        // Get or create institute from institutes table (parent table)
        $institute = Institute::firstOrCreate(
            ['uid' => $loginId],
            []
        );

        // Ensure RegFacilitiesCompliance exists with correct instituteId
        RegFacilitiesCompliance::firstOrCreate(
            ['instituteUserId' => $instituteUserId],
            ['instituteId' => $institute->instituteId]
        );

        $payload = $request->validated();

        // Helper function to convert checkbox value to Yes/No string
        $toString = function($value) {
            if (is_bool($value)) {
                return $value ? 'Yes' : 'No';
            }
            if (is_null($value) || $value === '') {
                return null;
            }
            // If already a string, ensure it's in the correct ENUM format
            $valueStr = (string)$value;
            $trueValues = ['yes', 'Yes', '1', 'true', 'True', 'on', 'On', 'checked', 'Checked'];
            if (in_array($valueStr, $trueValues, true) || strtolower($valueStr) === 'yes') {
                return 'Yes';
            }
            return 'No';
        };

        // Clean CNIC format (remove spaces)
        if (isset($payload['signatory_cnic'])) {
            $payload['signatory_cnic'] = str_replace(' ', '', $payload['signatory_cnic']);
        }

        // Handle file uploads with proper error handling
        try {
            $affidavitDocument = $fileHandlerService->uploadFile(
                $request->file('affidavit_document'),
                'affidavit-compliance',
                'affidavits',
                $existingRegDocs->affidavitDocument ?? null
            );
            
            $signatoryCnicCopyFront = $fileHandlerService->uploadFile(
                $request->file('signatory_cnic_copy_front'),
                'affidavit-compliance',
                'signatory-cnics',
                $existingRegDocs->signatoryCnicCopyFront ?? null
            );
            
            $signatoryCnicCopyBack = $fileHandlerService->uploadFile(
                $request->file('signatory_cnic_copy_back'),
                'affidavit-compliance',
                'signatory-cnics',
                $existingRegDocs->signatoryCnicCopyBack ?? null
            );
            
            $boardDirectorsPartnersList = $fileHandlerService->uploadFile(
                $request->file('board_directors_partners_list'),
                'affidavit-compliance',
                'board-directors-lists',
                $existingRegDocs->boardDirectorsPartnersList ?? null
            );
            
            $directorsPartnersCnics = $fileHandlerService->uploadFile(
                $request->file('directors_partners_cnics'),
                'affidavit-compliance',
                'directors-partners-cnics',
                $existingRegDocs->directorsPartnersCnics ?? null
            );
            
        } catch (\InvalidArgumentException $e) {
            // Security validation failure (MIME type mismatch)
            Log::warning('File upload security validation failed', [
                'instituteUserId' => $instituteUserId,
                'step' => 'affidavit_compliance',
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'message' => 'File upload failed security validation.',
                'errors' => [
                    'file_upload' => [
                        'The uploaded file does not match the expected file type. ' .
                        'Please ensure you are uploading a valid file.'
                    ],
                ],
            ], 422);
            
        } catch (\Exception $e) {
            // Other file upload errors
            Log::error('File upload error', [
                'instituteUserId' => $instituteUserId,
                'step' => 'affidavit_compliance',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json([
                'message' => 'An error occurred while uploading files. Please try again.',
                'errors' => [
                    'file_upload' => [
                        'File upload failed. Please ensure files are valid and try again.'
                    ],
                ],
            ], 500);
        }

        // Persist data to database
        $regDocs = RegRegistrationDocuments::updateOrCreate(
            ['instituteUserId' => $instituteUserId],
            [
                'instituteId' => $institute->instituteId,
                'affidavitDocument' => $affidavitDocument ?? $existingRegDocs->affidavitDocument ?? null,
                'notBlacklisted' => $toString($payload['check_not_blacklisted'] ?? null),
                'followNavttcRules' => $toString($payload['check_follow_navttc_rules'] ?? null),
                'noAdmissionWithoutRegistration' => $toString($payload['check_no_admission_without_registration'] ?? null),
                'willNotIssueOwnCertificates' => $toString($payload['check_will_not_issue_own_certificates'] ?? null),
                'maintainQualityStandards' => $toString($payload['check_maintain_quality_standards'] ?? null),
                'authorizedSignatoryName' => $payload['authorized_signatory_name'] ?? null,
                'signatoryDesignation' => $payload['signatory_designation'] ?? null,
                'signatoryCnic' => $payload['signatory_cnic'] ?? null,
                'signatoryCnicCopyFront' => $signatoryCnicCopyFront ?? $existingRegDocs->signatoryCnicCopyFront ?? null,
                'signatoryCnicCopyBack' => $signatoryCnicCopyBack ?? $existingRegDocs->signatoryCnicCopyBack ?? null,
                'boardDirectorsPartnersList' => $boardDirectorsPartnersList ?? $existingRegDocs->boardDirectorsPartnersList ?? null,
                'directorsPartnersCnics' => $directorsPartnersCnics ?? $existingRegDocs->directorsPartnersCnics ?? null,
            ]
        );

        // Keep institutes.filled_steps in sync with the actual saved data.
        app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);

        // Ensure draft evaluation exists and recompute after step save
        $this->recomputeDraftEvaluationAfterStepSave((int) $loginId, 'affidavit_compliance');

        $affidavitSignatoryOcrDispatched = false;
        $signatoryFrontPath = $regDocs->signatoryCnicCopyFront;
        if (!empty($signatoryFrontPath)) {
            $existingSignatoryOcr = OcrResult::where('filePath', $signatoryFrontPath)
                ->where('instituteUserId', $instituteUserId)
                ->where('documentType', 'signatory_cnic_copy_front')
                ->where('processingStatus', 'completed')
                ->exists();

            $signatoryFileChanged = $existingRegDocs && ($existingRegDocs->signatoryCnicCopyFront !== $signatoryFrontPath);

            if (!$existingSignatoryOcr || $signatoryFileChanged) {
                try {
                    ProcessOcrJob::dispatch($instituteUserId, $signatoryFrontPath, 'signatory_cnic_copy_front');
                    $affidavitSignatoryOcrDispatched = true;
                    Log::info('Signatory CNIC front OCR job dispatched after save', [
                        'instituteUserId' => $instituteUserId,
                        'file_path' => $signatoryFrontPath,
                    ]);
                } catch (\Throwable $e) {
                    Log::error('Failed to dispatch signatory CNIC front OCR job', [
                        'error' => $e->getMessage(),
                        'instituteUserId' => $instituteUserId,
                        'file_path' => $signatoryFrontPath,
                    ]);
                }
            }
        }

        $savedAffidavit = [
            'affidavit_document' => $regDocs->affidavitDocument,
            'signatory_cnic_copy_front' => $regDocs->signatoryCnicCopyFront,
            'signatory_cnic_copy_back' => $regDocs->signatoryCnicCopyBack,
            'board_directors_partners_list' => $regDocs->boardDirectorsPartnersList,
            'directors_partners_cnics' => $regDocs->directorsPartnersCnics,
        ];

        if ($affidavitSignatoryOcrDispatched && !empty($signatoryFrontPath)) {
            return response()->json([
                'ok' => true,
                'message' => 'Affidavit & Compliance Declaration details saved successfully. Processing documents for verification...',
                'ocr_processing_required' => true,
                'files' => ['signatory_cnic_copy_front' => $signatoryFrontPath],
                'nextStep' => 'firm_registration',
                'saved' => $savedAffidavit,
            ]);
        }

        // Return success response
        return response()->json([
            'ok' => true,
            'message' => 'Affidavit & Compliance Declaration details saved successfully.',
            'nextStep' => 'firm_registration',
            'saved' => $savedAffidavit,
        ]);
    }

    /**
     * Get qualifications by sector (iscedId) for firm registration sector-first dropdown.
     * Returns JSON: [{ id: qualificationId, name: qualification_title }, ...]
     */
    public function qualificationsBySector(int $isced_id): JsonResponse
    {
        $list = Qualification::query()
            ->where('iscedId', $isced_id)
            ->where('active', true)
            ->orderBy('qualification_title')
            ->get(['qualificationId', 'qualification_title'])
            ->map(fn ($q) => [
                'id' => (int) $q->qualificationId,
                'name' => (string) ($q->qualification_title ?? $q->getTradeNameAttribute() ?? 'N/A'),
            ])
            ->values()
            ->toArray();

        return response()->json($list);
    }

    /**
     * Save Firm Registration & Legal Status details
     *
     * @param SaveFirmRegistrationRequest $request
     * @param FileHandlerService $fileHandlerService
     * @return JsonResponse
     */
    public function saveFirmRegistration(
        SaveFirmRegistrationRequest $request,
        FileHandlerService $fileHandlerService
    ): JsonResponse {
        $loginId = Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserId();
        
        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        // Load existing record (if editing)
        $existingRegDocs = RegRegistrationDocuments::where('instituteUserId', $instituteUserId)->first();

        // Required legal document files are enforced by SaveFirmRegistrationRequest rules
        // (only fields applicable to the selected Legal Entity Type are required).

        // Get or create institute from institutes table (parent table)
        $institute = Institute::firstOrCreate(
            ['uid' => $loginId],
            []
        );

        // Ensure RegFacilitiesCompliance exists with correct instituteId
        RegFacilitiesCompliance::firstOrCreate(
            ['instituteUserId' => $instituteUserId],
            ['instituteId' => $institute->instituteId]
        );

        $payload = $request->validated();

        // Helper function to convert checkbox value to Yes/No string
        $toString = function($value) {
            if (is_bool($value)) {
                return $value ? 'Yes' : 'No';
            }
            if (is_null($value) || $value === '') {
                return null;
            }
            // If already a string, ensure it's in the correct ENUM format
            $valueStr = (string)$value;
            $trueValues = ['yes', 'Yes', '1', 'true', 'True', 'on', 'On', 'checked', 'Checked'];
            if (in_array($valueStr, $trueValues, true) || strtolower($valueStr) === 'yes') {
                return 'Yes';
            }
            return 'No';
        };

        // Normalize registration date
        if (isset($payload['registration_date'])) {
            $payload['registration_date'] = $this->normalizeDate($payload['registration_date']);
        }

        // Handle file uploads with proper error handling
        try {
            $registrationCertificate = $fileHandlerService->uploadFile(
                $request->file('registration_certificate'),
                'firm-registration',
                null,
                $existingRegDocs->registrationCertificate ?? null
            );
            
            $certificateOfIncorporation = $fileHandlerService->uploadFile(
                $request->file('certificate_of_incorporation'),
                'firm-registration',
                null,
                $existingRegDocs->certificateOfIncorporation ?? null
            );
            
            $memorandumOfAssociation = $fileHandlerService->uploadFile(
                $request->file('memorandum_of_association'),
                'firm-registration',
                null,
                $existingRegDocs->memorandumOfAssociation ?? null
            );
            
            $articlesOfAssociation = $fileHandlerService->uploadFile(
                $request->file('articles_of_association'),
                'firm-registration',
                null,
                $existingRegDocs->articlesOfAssociation ?? null
            );
            
            $partnershipDeed = $fileHandlerService->uploadFile(
                $request->file('partnership_deed'),
                'firm-registration',
                null,
                $existingRegDocs->partnershipDeed ?? null
            );
            
            $formCOrD = $fileHandlerService->uploadFile(
                $request->file('form_c_or_d'),
                'firm-registration',
                null,
                $existingRegDocs->formCOrD ?? null
            );
            
            $trustDeed = $fileHandlerService->uploadFile(
                $request->file('trust_deed'),
                'firm-registration',
                null,
                $existingRegDocs->trustDeed ?? null
            );
            
            $affidavit = $fileHandlerService->uploadFile(
                $request->file('affidavit'),
                'firm-registration',
                null,
                $existingRegDocs->affidavitFile ?? null
            );
            
        } catch (\InvalidArgumentException $e) {
            // Security validation failure (MIME type mismatch)
            Log::warning('File upload security validation failed', [
                'instituteUserId' => $instituteUserId,
                'step' => 'firm_registration',
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'message' => 'File upload failed security validation.',
                'errors' => [
                    'file_upload' => [
                        'The uploaded file does not match the expected file type. ' .
                        'Please ensure you are uploading a valid file.'
                    ],
                ],
            ], 422);
            
        } catch (\Exception $e) {
            // Other file upload errors
            Log::error('File upload error', [
                'instituteUserId' => $instituteUserId,
                'step' => 'firm_registration',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json([
                'message' => 'An error occurred while uploading files. Please try again.',
                'errors' => [
                    'file_upload' => [
                        'File upload failed. Please ensure files are valid and try again.'
                    ],
                ],
            ], 500);
        }

        // Persist data to database
        $regDocs = RegRegistrationDocuments::updateOrCreate(
            ['instituteUserId' => $instituteUserId],
            [
                'instituteId' => $institute->instituteId,
                'applicationTypeId' => $payload['application_type_id'] ?? null,
                'tevtaId' => $payload['tevta_id'] ?? null,
                'qualificationId' => !empty($payload['trades']) ? (int) $payload['trades'][0] : null,
                'legalEntityTypeId' => $payload['legal_entity_type_id'] ?? null,
                'registrationCertificate' => $registrationCertificate ?? $existingRegDocs->registrationCertificate ?? null,
                'registrationNumber' => $payload['registration_number'] ?? null,
                'registrationDate' => $payload['registration_date'] ?? null,
                'issuingAuthorityId' => $payload['issuing_authority_id'] ?? null,
                'certificateOfIncorporation' => $certificateOfIncorporation ?? $existingRegDocs->certificateOfIncorporation ?? null,
                'memorandumOfAssociation' => $memorandumOfAssociation ?? $existingRegDocs->memorandumOfAssociation ?? null,
                'articlesOfAssociation' => $articlesOfAssociation ?? $existingRegDocs->articlesOfAssociation ?? null,
                'partnershipDeed' => $partnershipDeed ?? $existingRegDocs->partnershipDeed ?? null,
                'formCOrD' => $formCOrD ?? $existingRegDocs->formCOrD ?? null,
                'trustDeed' => $trustDeed ?? $existingRegDocs->trustDeed ?? null,
                'affidavitFile' => $affidavit ?? $existingRegDocs->affidavitFile ?? null,
                'affidavitTextConfirmation' => $toString($payload['affidavit_text_confirmation'] ?? null),
            ]
        );

        // New/Renewal/Reapply is stored on reg_registration_documents.applicationTypeId only (see updateOrCreate above).
        // Do not update reg_institute_applications.applicationType from firm registration — that field distinguishes
        // the registration workflow row from the affiliation row; changing it breaks lookups and creates duplicate rows.

        // Sync institute trades - remove old trades and add new ones
        if (!empty($payload['trades'])) {
            // Remove all existing trades for this institute
            RegAssignedQualification::where('instituteId', $institute->instituteId)->delete();
            
            // Add new trades
            foreach ($payload['trades'] as $tradeId) {
                RegAssignedQualification::create([
                    'instituteId' => $institute->instituteId,
                    'qualificationId' => $tradeId,
                    'status' => 'applied',
                ]);
            }
        } else {
            // If no trades selected, remove all existing trades
            RegAssignedQualification::where('instituteId', $institute->instituteId)->delete();
        }

        // Keep institutes.filled_steps in sync with the actual saved data.
        app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);

        // Ensure draft evaluation exists and recompute after step save
        $this->recomputeDraftEvaluationAfterStepSave((int) $loginId, 'firm_registration');

        // Return success response
        return response()->json([
            'ok' => true,
            'message' => 'Firm Registration & Legal Status details saved successfully.',
            'nextStep' => 'administrative_staff',
            'saved' => [
                'registration_certificate' => $regDocs->registrationCertificate,
                'certificate_of_incorporation' => $regDocs->certificateOfIncorporation,
                'memorandum_of_association' => $regDocs->memorandumOfAssociation,
                'articles_of_association' => $regDocs->articlesOfAssociation,
                'partnership_deed' => $regDocs->partnershipDeed,
                'form_c_or_d' => $regDocs->formCOrD,
                'trust_deed' => $regDocs->trustDeed,
                'affidavit' => $regDocs->affidavitFile,
            ],
        ]);
    }

    /**
     * Save Administrative & Support Staff details
     *
     * @param SaveAdministrativeStaffRequest $request
     * @param FileHandlerService $fileHandlerService
     * @return JsonResponse
     */
    public function saveAdministrativeStaff(
        SaveAdministrativeStaffRequest $request,
        FileHandlerService $fileHandlerService
    ): JsonResponse {
        $loginId = Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserId();
        
        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        // Get or create institute from institutes table (parent table)
        $institute = Institute::firstOrCreate(
            ['uid' => $loginId],
            []
        );

        // Get or create AdministrativeStaff record (userId = instituteUserId, FK to tbl_institute_users)
        $administrativeStaff = AdministrativeStaff::firstOrCreate(
            ['userId' => $instituteUserId],
            ['staffCount' => 0]
        );

        $payload = $request->validated();
        $staffMembers = $payload['staff_members'] ?? [];

        // Calculate staff score based on designation
        $calculateStaffScore = function(string $designation): int {
            $scoringDesignations = [
                'Lab Assistant' => 1,
                'Receptionist' => 1,
                'Accountant' => 1,
                'Admin Officer' => 1,
                'Sweeper' => 1,
            ];
            return $scoringDesignations[$designation] ?? 0;
        };

        // Get existing staff member IDs to track which ones to keep
        $existingStaffIds = AdminStaffMember::where('administrativeStaffId', $administrativeStaff->id)
            ->pluck('adminStaffId')
            ->toArray();
        $keptStaffIds = [];

        // Process each staff member
        foreach ($staffMembers as $index => $member) {
            // IMPORTANT: Request payload values are strings; normalize id to int so strict comparisons work reliably.
            $memberId = (isset($member['id']) && $member['id'] !== null && $member['id'] !== '')
                ? (int) $member['id']
                : null;

            // Security + correctness:
            // If an id is provided, it must belong to the current AdministrativeStaff record; otherwise we risk
            // (a) leaking/replacing someone else’s files via the "existing path" parameter, and
            // (b) deleting the user’s real existing members because they won't be "kept".
            if ($memberId && !in_array($memberId, $existingStaffIds, true)) {
                return response()->json([
                    'message' => 'Validation error',
                    'errors' => [
                        "staff_members.{$index}.id" => ['Invalid staff member id. Please refresh the page and try again.'],
                    ],
                ], 422);
            }
            
            // Normalize join date
            $joinDate = isset($member['join_date']) ? $this->normalizeDate($member['join_date']) : null;

            $existingMember = $memberId ? AdminStaffMember::find($memberId) : null;

            // Handle file uploads with proper error handling
            try {
                $cvResume = $fileHandlerService->uploadFile(
                    $request->file("staff_members.{$index}.cv_resume"),
                    'administrative-staff',
                    'cv-resumes',
                    $existingMember?->cv
                );
                
                $appointmentLetter = $fileHandlerService->uploadFile(
                    $request->file("staff_members.{$index}.appointment_letter"),
                    'administrative-staff',
                    'appointment-letters',
                    $existingMember?->appointment_letter
                );
                
                $cnicFront = $fileHandlerService->uploadFile(
                    $request->file("staff_members.{$index}.cnic_front"),
                    'administrative-staff',
                    'cnics',
                    $existingMember?->cnic_front
                );
                
                $cnicBack = $fileHandlerService->uploadFile(
                    $request->file("staff_members.{$index}.cnic_back"),
                    'administrative-staff',
                    'cnics',
                    $existingMember?->cnic_back
                );
                
                $jobDescription = $fileHandlerService->uploadFile(
                    $request->file("staff_members.{$index}.job_description"),
                    'administrative-staff',
                    'job-descriptions',
                    $existingMember?->job_description
                );
                
            } catch (\InvalidArgumentException $e) {
                // Security validation failure (MIME type mismatch)
                Log::warning('File upload security validation failed', [
                    'instituteUserId' => $instituteUserId,
                    'step' => 'administrative_staff',
                    'staff_index' => $index,
                    'error' => $e->getMessage(),
                ]);
                
                return response()->json([
                    'message' => 'File upload failed security validation.',
                    'errors' => [
                        "staff_members.{$index}.file_upload" => [
                            'The uploaded file does not match the expected file type. Please ensure you are uploading a valid file.'
                        ],
                    ],
                ], 422);
                
            } catch (\Exception $e) {
                // Other file upload errors
                Log::error('File upload error', [
                    'instituteUserId' => $instituteUserId,
                    'step' => 'administrative_staff',
                    'staff_index' => $index,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                
                return response()->json([
                    'message' => 'An error occurred while uploading files. Please try again.',
                    'errors' => [
                        "staff_members.{$index}.file_upload" => [
                            'File upload failed. Please ensure files are valid and try again.'
                        ],
                    ],
                ], 500);
            }

            // Calculate staff score
            $staffScore = $calculateStaffScore($member['designation'] ?? '');

            // Create or update staff member
            $staffMemberData = [
                'instituteUserId' => $instituteUserId,
                'instituteId' => $institute->instituteId,
                'administrativeStaffId' => $administrativeStaff->id,
                'staffMemberName' => $member['staff_member_name'] ?? null,
                'staffCnic' => $member['staff_cnic'] ?? null,
                'designation' => $member['designation'] ?? null,
                'qualification' => $member['qualification'] ?? null,
                'email' => $member['email'] ?? null,
                'mobileNumber' => $member['mobile_number'] ?? null,
                'joinDate' => $joinDate,
                'employmentType' => $member['employment_type'] ?? null,
                'salary' => $member['salary'] ?? null,
                'staffScore' => $staffScore,
                'cv' => $cvResume ?? $existingMember?->cv,
                'appointmentLetter' => $appointmentLetter ?? $existingMember?->appointmentLetter,
                'cnicront' => $cnicFront ?? $existingMember?->cnicront,
                'cnicBack' => $cnicBack ?? $existingMember?->cnicBack,
                'jobDescription' => $jobDescription ?? $existingMember?->jobDescription,
            ];

            if ($memberId && in_array($memberId, $existingStaffIds)) {
                // Update existing staff member
                AdminStaffMember::where('adminStaffId', $memberId)->update($staffMemberData);
                $keptStaffIds[] = $memberId;
            } else {
                // Create new staff member
                $newStaffMember = AdminStaffMember::create($staffMemberData);
                $keptStaffIds[] = $newStaffMember->adminStaffId;
            }
        }

        // Delete staff members that were removed
        $staffIdsToDelete = array_diff($existingStaffIds, $keptStaffIds);
        if (!empty($staffIdsToDelete)) {
            AdminStaffMember::whereIn('adminStaffId', $staffIdsToDelete)->delete();
        }

        // Update staff count
        $administrativeStaff->update([
            'staffCount' => count($keptStaffIds),
        ]);

        // Keep institutes.filled_steps in sync with the actual saved data.
        app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);

        // Ensure draft evaluation exists and recompute after step save
        $this->recomputeDraftEvaluationAfterStepSave((int) $loginId, 'administrative_staff');

        // Return success response
        return response()->json([
            'ok' => true,
            'message' => 'Administrative & Support Staff details saved successfully.',
            'nextStep' => 'classrooms_details',
            'saved' => [
                'staff_count' => count($keptStaffIds),
            ],
        ]);
    }

    /**
     * List all classrooms for the current user
     */
    public function listClassrooms(): JsonResponse
    {
        $userId = (int) Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserIdByLoginId($userId);

        if (!$instituteUserId) {
            return response()->json([
                'ok' => true,
                'classrooms' => [],
            ]);
        }

        $classrooms = ClassroomDetail::where('instituteUserId', $instituteUserId)
            ->orderBy('classroomNumber')
            ->get()
            ->map(function ($classroom) {
                return [
                    'id' => $classroom->classroomId,
                    'classroom_number' => $classroom->classroomNumber,
                    'classroom_floor' => $classroom->classroomFloor,
                    'assigned_trade_id' => $classroom->assignedTradeId,
                    'seating_capacity' => $classroom->seatingCapacity,
                    'length_ft' => $classroom->lengthFt,
                    'width_ft' => $classroom->widthFt,
                    'total_area_sq_ft' => $classroom->totalAreaSqFt,
                    'required_area_sq_ft' => $classroom->requiredAreaSqFt,
                    'area_compliant' => $classroom->areaCompliant,
                    'ventilation_type' => $classroom->ventilationType,
                    'lighting_type' => $classroom->lightingType,
                    'furniture_condition' => $classroom->furnitureCondition,
                    'board_type' => $classroom->boardType,
                    'projector_available' => $classroom->projectorAvailable,
                    'desks_chairs_count' => $classroom->desksChairsCount,
                    'front_view_photo' => $classroom->frontViewPhoto,
                    'side_view_photo' => $classroom->sideViewPhoto,
                    'board_view_photo' => $classroom->boardViewPhoto,
                ];
            });

        return response()->json([
            'ok' => true,
            'classrooms' => $classrooms,
        ]);
    }

    /**
     * Create a single classroom
     */
    public function createClassroom(
        SaveClassroomRequest $request,
        FileHandlerService $fileHandlerService
    ): JsonResponse {
        $userId = (int) Auth::id();
        $loginId = $userId;

        // Get or create institute
        $institute = Institute::firstOrCreate(
            ['uid' => $loginId],
            []
        );
        
        $instituteUserId = RegistrationHelper::getInstituteUserId();

        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        $payload = $request->validated();

        // Calculate derived fields
        $lengthFt = (float) ($payload['length_ft'] ?? 0);
        $widthFt = (float) ($payload['width_ft'] ?? 0);
        $seatingCapacity = (int) ($payload['seating_capacity'] ?? 0);
        
        $totalAreaSqFt = $lengthFt * $widthFt;
        $requiredAreaSqFt = $seatingCapacity * 9;
        $availableAreaSqFt = $totalAreaSqFt;
        $areaCompliant = $totalAreaSqFt >= $requiredAreaSqFt ? 'Yes' : 'No';

        // Handle file uploads
        try {
            $frontViewPhotoPath = $fileHandlerService->uploadFile(
                $request->file('front_view_photo'),
                'classrooms',
                'front-view',
                null
            );
            
            $sideViewPhotoPath = $fileHandlerService->uploadFile(
                $request->file('side_view_photo'),
                'classrooms',
                'side-view',
                null
            );
            
            $boardViewPhotoPath = $fileHandlerService->uploadFile(
                $request->file('board_view_photo'),
                'classrooms',
                'board-view',
                null
            );
            
        } catch (\InvalidArgumentException $e) {
            Log::warning('File upload security validation failed', [
                'user_id' => $userId,
                'step' => 'classrooms_details',
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'message' => 'File upload failed security validation.',
                'errors' => [
                    'file_upload' => [
                        'The uploaded file does not match the expected file type. Please ensure you are uploading a valid image file.'
                    ],
                ],
            ], 422);
            
        } catch (\Exception $e) {
            Log::error('File upload error', [
                'user_id' => $userId,
                'step' => 'classrooms_details',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json([
                'message' => 'An error occurred while uploading files. Please try again.',
                'errors' => [
                    'file_upload' => [
                        'File upload failed. Please ensure files are valid and try again.'
                    ],
                ],
            ], 500);
        }

        // Enforce required files
        $requiredFiles = [
            'front_view_photo' => $frontViewPhotoPath,
            'side_view_photo' => $sideViewPhotoPath,
            'board_view_photo' => $boardViewPhotoPath,
        ];

        foreach ($requiredFiles as $fieldName => $filePath) {
            if (!$filePath) {
                return response()->json([
                    'message' => 'Validation error',
                    'errors' => [
                        $fieldName => ["The {$fieldName} field is required."],
                    ],
                ], 422);
            }
        }

        // Create classroom
        $classroom = ClassroomDetail::create([
            'instituteUserId' => $instituteUserId,
            'instituteId' => $institute->instituteId,
            'classroomNumber' => $payload['classroom_number'],
            'classroomFloor' => $payload['classroom_floor'],
            'assignedTradeId' => $payload['assigned_trade_id'],
            'seatingCapacity' => $seatingCapacity,
            'lengthFt' => $lengthFt,
            'widthFt' => $widthFt,
            'totalAreaSqFt' => $totalAreaSqFt,
            'requiredAreaSqFt' => $requiredAreaSqFt,
            'availableAreaSqFt' => $availableAreaSqFt,
            'areaCompliant' => $areaCompliant,
            'ventilationType' => $payload['ventilation_type'],
            'lightingType' => $payload['lighting_type'],
            'furnitureCondition' => $payload['furniture_condition'],
            'boardType' => $payload['board_type'],
            'projectorAvailable' => $payload['projector_available'],
            'desksChairsCount' => $payload['desks_chairs_count'],
            'frontViewPhoto' => $frontViewPhotoPath,
            'sideViewPhoto' => $sideViewPhotoPath,
            'boardViewPhoto' => $boardViewPhotoPath,
        ]);

        // Keep institutes.filledSteps in sync
        app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);

        // Recompute evaluation
        $this->recomputeDraftEvaluationAfterStepSave($userId, 'classrooms_details');

        return response()->json([
            'ok' => true,
            'message' => 'Classroom saved successfully.',
            'classroom' => [
                'id' => $classroom->classroomId,
                'classroom_number' => $classroom->classroomNumber,
                'classroom_floor' => $classroom->classroomFloor,
                'assigned_trade_id' => $classroom->assignedTradeId,
                'seating_capacity' => $classroom->seatingCapacity,
                'length_ft' => $classroom->lengthFt,
                'width_ft' => $classroom->widthFt,
                'total_area_sq_ft' => $classroom->totalAreaSqFt,
                'required_area_sq_ft' => $classroom->requiredAreaSqFt,
                'area_compliant' => $classroom->areaCompliant,
                'ventilation_type' => $classroom->ventilationType,
                'lighting_type' => $classroom->lightingType,
                'furniture_condition' => $classroom->furnitureCondition,
                'board_type' => $classroom->boardType,
                'projector_available' => $classroom->projectorAvailable,
                'desks_chairs_count' => $classroom->desksChairsCount,
                'front_view_photo' => $classroom->frontViewPhoto,
                'side_view_photo' => $classroom->sideViewPhoto,
                'board_view_photo' => $classroom->boardViewPhoto,
            ],
        ]);
    }

    /**
     * Update a single classroom
     */
    public function updateClassroom(
        int $id,
        SaveClassroomRequest $request,
        FileHandlerService $fileHandlerService
    ): JsonResponse {
        $userId = (int) Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserIdByLoginId($userId);

        // Find classroom and verify ownership (reg_classroom_details uses instituteUserId)
        $classroom = $instituteUserId
            ? ClassroomDetail::where('classroomId', $id)
                ->where('instituteUserId', $instituteUserId)
                ->first()
            : null;

        if (!$classroom) {
            return response()->json([
                'message' => 'Classroom not found or you do not have permission to edit it.',
            ], 404);
        }

        $payload = $request->validated();

        // Calculate derived fields
        $lengthFt = (float) ($payload['length_ft'] ?? 0);
        $widthFt = (float) ($payload['width_ft'] ?? 0);
        $seatingCapacity = (int) ($payload['seating_capacity'] ?? 0);
        
        $totalAreaSqFt = $lengthFt * $widthFt;
        $requiredAreaSqFt = $seatingCapacity * 9;
        $availableAreaSqFt = $totalAreaSqFt;
        $areaCompliant = $totalAreaSqFt >= $requiredAreaSqFt ? 'Yes' : 'No';

        // Handle file uploads (preserve existing if no new file)
        try {
            $frontViewPhotoPath = $fileHandlerService->uploadFile(
                $request->file('front_view_photo'),
                'classrooms',
                'front-view',
                $classroom->frontViewPhoto
            );
            
            $sideViewPhotoPath = $fileHandlerService->uploadFile(
                $request->file('side_view_photo'),
                'classrooms',
                'side-view',
                $classroom->sideViewPhoto
            );
            
            $boardViewPhotoPath = $fileHandlerService->uploadFile(
                $request->file('board_view_photo'),
                'classrooms',
                'board-view',
                $classroom->boardViewPhoto
            );
            
        } catch (\InvalidArgumentException $e) {
            Log::warning('File upload security validation failed', [
                'user_id' => $userId,
                'classroom_id' => $id,
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'message' => 'File upload failed security validation.',
                'errors' => [
                    'file_upload' => [
                        'The uploaded file does not match the expected file type. Please ensure you are uploading a valid image file.'
                    ],
                ],
            ], 422);
            
        } catch (\Exception $e) {
            Log::error('File upload error', [
                'user_id' => $userId,
                'classroom_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json([
                'message' => 'An error occurred while uploading files. Please try again.',
                'errors' => [
                    'file_upload' => [
                        'File upload failed. Please ensure files are valid and try again.'
                    ],
                ],
            ], 500);
        }

        // Enforce required files (must have existing or new)
        $requiredFiles = [
            'front_view_photo' => $frontViewPhotoPath,
            'side_view_photo' => $sideViewPhotoPath,
            'board_view_photo' => $boardViewPhotoPath,
        ];

        foreach ($requiredFiles as $fieldName => $filePath) {
            if (!$filePath) {
                return response()->json([
                    'message' => 'Validation error',
                    'errors' => [
                        $fieldName => ["The {$fieldName} field is required."],
                    ],
                ], 422);
            }
        }

        // Update classroom
        $classroom->update([
            'classroomNumber' => $payload['classroom_number'],
            'classroomFloor' => $payload['classroom_floor'],
            'assignedTradeId' => $payload['assigned_trade_id'],
            'seatingCapacity' => $seatingCapacity,
            'lengthFt' => $lengthFt,
            'widthFt' => $widthFt,
            'totalAreaSqFt' => $totalAreaSqFt,
            'requiredAreaSqFt' => $requiredAreaSqFt,
            'availableAreaSqFt' => $availableAreaSqFt,
            'areaCompliant' => $areaCompliant,
            'ventilationType' => $payload['ventilation_type'],
            'lightingType' => $payload['lighting_type'],
            'furnitureCondition' => $payload['furniture_condition'],
            'boardType' => $payload['board_type'],
            'projectorAvailable' => $payload['projector_available'],
            'desksChairsCount' => $payload['desks_chairs_count'],
            'frontViewPhoto' => $frontViewPhotoPath,
            'sideViewPhoto' => $sideViewPhotoPath,
            'boardViewPhoto' => $boardViewPhotoPath,
        ]);

        // Recompute evaluation
        $this->recomputeDraftEvaluationAfterStepSave($userId, 'classrooms_details');

        return response()->json([
            'ok' => true,
            'message' => 'Classroom updated successfully.',
            'classroom' => [
                'id' => $classroom->classroomId,
                'classroom_number' => $classroom->classroomNumber,
                'classroom_floor' => $classroom->classroomFloor,
                'assigned_trade_id' => $classroom->assignedTradeId,
                'seating_capacity' => $classroom->seatingCapacity,
                'length_ft' => $classroom->lengthFt,
                'width_ft' => $classroom->widthFt,
                'total_area_sq_ft' => $classroom->totalAreaSqFt,
                'required_area_sq_ft' => $classroom->requiredAreaSqFt,
                'area_compliant' => $classroom->areaCompliant,
                'ventilation_type' => $classroom->ventilationType,
                'lighting_type' => $classroom->lightingType,
                'furniture_condition' => $classroom->furnitureCondition,
                'board_type' => $classroom->boardType,
                'projector_available' => $classroom->projectorAvailable,
                'desks_chairs_count' => $classroom->desksChairsCount,
                'front_view_photo' => $classroom->frontViewPhoto,
                'side_view_photo' => $classroom->sideViewPhoto,
                'board_view_photo' => $classroom->boardViewPhoto,
            ],
        ]);
    }

    /**
     * Delete a single classroom
     */
    public function deleteClassroom(int $id): JsonResponse
    {
        $userId = (int) Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserIdByLoginId($userId);

        $classroom = $instituteUserId
            ? ClassroomDetail::where('classroomId', $id)
                ->where('instituteUserId', $instituteUserId)
                ->first()
            : null;

        if (!$classroom) {
            return response()->json([
                'message' => 'Classroom not found or you do not have permission to delete it.',
            ], 404);
        }

        $classroom->delete();

        // Keep institutes.filledSteps in sync
        if ($instituteUserId) {
            app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);
        }

        // Recompute evaluation
        $this->recomputeDraftEvaluationAfterStepSave($userId, 'classrooms_details');

        return response()->json([
            'ok' => true,
            'message' => 'Classroom deleted successfully.',
        ]);
    }

    /**
     * List all staff members for the current user
     */
    public function listStaff(): JsonResponse
    {
        $userId = (int) Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserIdByLoginId($userId);

        $administrativeStaff = $instituteUserId
            ? AdministrativeStaff::where('userId', $instituteUserId)->first()
            : null;
        if (!$administrativeStaff) {
            return response()->json([
                'ok' => true,
                'staff' => [],
            ]);
        }

        $staff = AdminStaffMember::where('administrativeStaffId', $administrativeStaff->id)
            ->orderBy('staffMemberName')
            ->get()
            ->map(function ($member) {
                return [
                    'id' => $member->adminStaffId,
                    'staff_member_name' => $member->staffMemberName,
                    'staff_cnic' => $member->staffCnic,
                    'designation' => $member->designation,
                    'qualification' => $member->qualification,
                    'email' => $member->email,
                    'mobile_number' => $member->mobileNumber,
                    'join_date' => $member->joinDate ? $member->joinDate->format('d-m-Y') : null,
                    'employment_type' => $member->employmentType,
                    'salary' => $member->salary,
                    'staff_score' => $member->staffScore,
                    'cv' => $member->cv,
                    'appointment_letter' => $member->appointmentLetter,
                    'cnic_front' => $member->cnicront,
                    'cnic_back' => $member->cnicBack,
                    'job_description' => $member->jobDescription,
                ];
            });

        return response()->json([
            'ok' => true,
            'staff' => $staff,
        ]);
    }

    /**
     * Create a single staff member
     */
    public function createStaff(
        SaveStaffMemberRequest $request,
        FileHandlerService $fileHandlerService
    ): JsonResponse {
        $userId = (int) Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserIdByLoginId($userId);

        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        // Get or create institute
        $institute = Institute::firstOrCreate(
            ['uid' => $userId],
            []
        );

        // Get or create AdministrativeStaff record (userId = instituteUserId, FK to tbl_institute_users)
        $administrativeStaff = AdministrativeStaff::firstOrCreate(
            ['userId' => $instituteUserId],
            ['staffCount' => 0]
        );

        $payload = $request->validated();

        // Calculate staff score based on designation
        $calculateStaffScore = function(string $designation): int {
            $scoringDesignations = [
                'Lab Assistant' => 1,
                'Receptionist' => 1,
                'Accountant' => 1,
                'Admin Officer' => 1,
                'Sweeper' => 1,
            ];
            return $scoringDesignations[$designation] ?? 0;
        };

        $staffScore = $calculateStaffScore($payload['designation'] ?? '');

        // Normalize join date
        $joinDate = isset($payload['join_date']) ? $this->normalizeDate($payload['join_date']) : null;

        // Handle file uploads
        try {
            $cvResume = $fileHandlerService->uploadFile(
                $request->file('cv_resume'),
                'administrative-staff',
                'cv-resumes',
                null
            );
            
            $appointmentLetter = $fileHandlerService->uploadFile(
                $request->file('appointment_letter'),
                'administrative-staff',
                'appointment-letters',
                null
            );
            
            $cnicFront = $fileHandlerService->uploadFile(
                $request->file('cnic_front'),
                'administrative-staff',
                'cnics',
                null
            );
            
            $cnicBack = $fileHandlerService->uploadFile(
                $request->file('cnic_back'),
                'administrative-staff',
                'cnics',
                null
            );
            
            $jobDescription = $fileHandlerService->uploadFile(
                $request->file('job_description'),
                'administrative-staff',
                'job-descriptions',
                null
            );
            
        } catch (\InvalidArgumentException $e) {
            Log::warning('File upload security validation failed', [
                'user_id' => $userId,
                'step' => 'administrative_staff',
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'message' => 'File upload failed security validation.',
                'errors' => [
                    'file_upload' => [
                        'The uploaded file does not match the expected file type. Please ensure you are uploading a valid file.'
                    ],
                ],
            ], 422);
            
        } catch (\Exception $e) {
            Log::error('File upload error', [
                'user_id' => $userId,
                'step' => 'administrative_staff',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json([
                'message' => 'An error occurred while uploading files. Please try again.',
                'errors' => [
                    'file_upload' => [
                        'File upload failed. Please ensure files are valid and try again.'
                    ],
                ],
            ], 500);
        }

        // Enforce required files
        $requiredFiles = [
            'cv_resume' => $cvResume,
            'appointment_letter' => $appointmentLetter,
            'cnic_front' => $cnicFront,
            'cnic_back' => $cnicBack,
            'job_description' => $jobDescription,
        ];

        foreach ($requiredFiles as $fieldName => $filePath) {
            if (!$filePath) {
                return response()->json([
                    'message' => 'Validation error',
                    'errors' => [
                        $fieldName => ["The {$fieldName} field is required."],
                    ],
                ], 422);
            }
        }

        // Create staff member
        $staffMember = AdminStaffMember::create([
            'instituteUserId' => $instituteUserId,
            'instituteId' => $institute->instituteId,
            'administrativeStaffId' => $administrativeStaff->id,
            'staffMemberName' => $payload['staff_member_name'],
            'staffCnic' => $payload['staff_cnic'],
            'designation' => $payload['designation'],
            'qualification' => $payload['qualification'],
            'email' => $payload['email'] ?? null,
            'mobileNumber' => $payload['mobile_number'],
            'joinDate' => $joinDate,
            'employmentType' => $payload['employment_type'],
            'salary' => $payload['salary'] ?? null,
            'staffScore' => $staffScore,
            'cv' => $cvResume,
            'appointmentLetter' => $appointmentLetter,
            'cnicront' => $cnicFront,
            'cnicBack' => $cnicBack,
            'jobDescription' => $jobDescription,
        ]);

        // Update staff count
        $administrativeStaff->update([
            'staffCount' => AdminStaffMember::where('administrativeStaffId', $administrativeStaff->id)->count(),
        ]);

        // Keep institutes.filled_steps in sync
        if ($instituteUserId) {
            app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);
        }

        // Recompute evaluation
        $this->recomputeDraftEvaluationAfterStepSave($userId, 'administrative_staff');

        return response()->json([
            'ok' => true,
            'message' => 'Staff member saved successfully.',
            'staff' => [
                'id' => $staffMember->adminStaffId,
                'staff_member_name' => $staffMember->staffMemberName,
                'staff_cnic' => $staffMember->staffCnic,
                'designation' => $staffMember->designation,
                'qualification' => $staffMember->qualification,
                'email' => $staffMember->email,
                'mobile_number' => $staffMember->mobileNumber,
                'join_date' => $staffMember->joinDate ? $staffMember->joinDate->format('d-m-Y') : null,
                'employment_type' => $staffMember->employmentType,
                'salary' => $staffMember->salary,
                'staff_score' => $staffMember->staffScore,
                'cv' => $staffMember->cv,
                'appointment_letter' => $staffMember->appointmentLetter,
                'cnic_front' => $staffMember->cnicront,
                'cnic_back' => $staffMember->cnicBack,
                'job_description' => $staffMember->jobDescription,
            ],
        ]);
    }

    /**
     * Update a single staff member
     */
    public function updateStaff(
        int $id,
        SaveStaffMemberRequest $request,
        FileHandlerService $fileHandlerService
    ): JsonResponse {
        $userId = (int) Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserIdByLoginId($userId);

        // Find staff member and verify ownership
        $staffMember = AdminStaffMember::where('adminStaffId', $id)
            ->where('instituteUserId', $instituteUserId)
            ->first();

        if (!$staffMember) {
            return response()->json([
                'message' => 'Staff member not found or you do not have permission to edit it.',
            ], 404);
        }

        $payload = $request->validated();

        // Calculate staff score
        $calculateStaffScore = function(string $designation): int {
            $scoringDesignations = [
                'Lab Assistant' => 1,
                'Receptionist' => 1,
                'Accountant' => 1,
                'Admin Officer' => 1,
                'Sweeper' => 1,
            ];
            return $scoringDesignations[$designation] ?? 0;
        };

        $staffScore = $calculateStaffScore($payload['designation'] ?? '');

        // Normalize join date
        $joinDate = isset($payload['join_date']) ? $this->normalizeDate($payload['join_date']) : null;

        // Handle file uploads (preserve existing if no new file)
        try {
            $cvResume = $fileHandlerService->uploadFile(
                $request->file('cv_resume'),
                'administrative-staff',
                'cv-resumes',
                $staffMember->cv
            );
            
            $appointmentLetter = $fileHandlerService->uploadFile(
                $request->file('appointment_letter'),
                'administrative-staff',
                'appointment-letters',
                $staffMember->appointmentLetter
            );
            
            $cnicFront = $fileHandlerService->uploadFile(
                $request->file('cnic_front'),
                'administrative-staff',
                'cnics',
                $staffMember->cnicront
            );
            
            $cnicBack = $fileHandlerService->uploadFile(
                $request->file('cnic_back'),
                'administrative-staff',
                'cnics',
                $staffMember->cnicBack
            );
            
            $jobDescription = $fileHandlerService->uploadFile(
                $request->file('job_description'),
                'administrative-staff',
                'job-descriptions',
                $staffMember->jobDescription
            );
            
        } catch (\InvalidArgumentException $e) {
            Log::warning('File upload security validation failed', [
                'user_id' => $userId,
                'staff_id' => $id,
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'message' => 'File upload failed security validation.',
                'errors' => [
                    'file_upload' => [
                        'The uploaded file does not match the expected file type. Please ensure you are uploading a valid file.'
                    ],
                ],
            ], 422);
            
        } catch (\Exception $e) {
            Log::error('File upload error', [
                'user_id' => $userId,
                'staff_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json([
                'message' => 'An error occurred while uploading files. Please try again.',
                'errors' => [
                    'file_upload' => [
                        'File upload failed. Please ensure files are valid and try again.'
                    ],
                ],
            ], 500);
        }

        // Enforce required files (must have existing or new)
        $requiredFiles = [
            'cv_resume' => $cvResume,
            'appointment_letter' => $appointmentLetter,
            'cnic_front' => $cnicFront,
            'cnic_back' => $cnicBack,
            'job_description' => $jobDescription,
        ];

        foreach ($requiredFiles as $fieldName => $filePath) {
            if (!$filePath) {
                return response()->json([
                    'message' => 'Validation error',
                    'errors' => [
                        $fieldName => ["The {$fieldName} field is required."],
                    ],
                ], 422);
            }
        }

        // Update staff member
        $staffMember->update([
            'staffMemberName' => $payload['staff_member_name'],
            'staffCnic' => $payload['staff_cnic'],
            'designation' => $payload['designation'],
            'qualification' => $payload['qualification'],
            'email' => $payload['email'] ?? null,
            'mobileNumber' => $payload['mobile_number'],
            'joinDate' => $joinDate,
            'employmentType' => $payload['employment_type'],
            'salary' => $payload['salary'] ?? null,
            'staffScore' => $staffScore,
            'cv' => $cvResume,
            'appointmentLetter' => $appointmentLetter,
            'cnicront' => $cnicFront,
            'cnicBack' => $cnicBack,
            'jobDescription' => $jobDescription,
        ]);

        // Update staff count
        $administrativeStaff = AdministrativeStaff::where('id', $staffMember->administrativeStaffId)->first();
        if ($administrativeStaff) {
            $administrativeStaff->update([
                'staffCount' => AdminStaffMember::where('administrativeStaffId', $administrativeStaff->id)->count(),
            ]);
        }

        // Recompute evaluation
        $this->recomputeDraftEvaluationAfterStepSave($userId, 'administrative_staff');

        return response()->json([
            'ok' => true,
            'message' => 'Staff member updated successfully.',
            'staff' => [
                'id' => $staffMember->adminStaffId,
                'staff_member_name' => $staffMember->staffMemberName,
                'staff_cnic' => $staffMember->staffCnic,
                'designation' => $staffMember->designation,
                'qualification' => $staffMember->qualification,
                'email' => $staffMember->email,
                'mobile_number' => $staffMember->mobileNumber,
                'join_date' => $staffMember->joinDate ? $staffMember->joinDate->format('d-m-Y') : null,
                'employment_type' => $staffMember->employmentType,
                'salary' => $staffMember->salary,
                'staff_score' => $staffMember->staffScore,
                'cv' => $staffMember->cv,
                'appointment_letter' => $staffMember->appointmentLetter,
                'cnic_front' => $staffMember->cnicront,
                'cnic_back' => $staffMember->cnicBack,
                'job_description' => $staffMember->jobDescription,
            ],
        ]);
    }

    /**
     * Delete a single staff member
     */
    public function deleteStaff(int $id): JsonResponse
    {
        $userId = (int) Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserIdByLoginId($userId);

        $administrativeStaff = $instituteUserId
            ? AdministrativeStaff::where('userId', $instituteUserId)->first()
            : null;
        if (!$administrativeStaff) {
            return response()->json([
                'message' => 'Staff member not found or you do not have permission to delete it.',
            ], 404);
        }

        $staffMember = AdminStaffMember::where('adminStaffId', $id)
            ->where('administrativeStaffId', $administrativeStaff->id)
            ->first();

        if (!$staffMember) {
            return response()->json([
                'message' => 'Staff member not found or you do not have permission to delete it.',
            ], 404);
        }

        $administrativeStaffId = $staffMember->administrativeStaffId;
        $staffMember->delete();

        // Update staff count
        $administrativeStaff = AdministrativeStaff::where('id', $administrativeStaffId)->first();
        if ($administrativeStaff) {
            $administrativeStaff->update([
                'staffCount' => AdminStaffMember::where('administrativeStaffId', $administrativeStaffId)->count(),
            ]);
        }

        // Keep institutes.filled_steps in sync
        if ($instituteUserId) {
            app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);
        }

        // Recompute evaluation
        $this->recomputeDraftEvaluationAfterStepSave($userId, 'administrative_staff');

        return response()->json([
            'ok' => true,
            'message' => 'Staff member deleted successfully.',
        ]);
    }

    /**
     * List all teachers for the current institute user.
     */
    public function listTeachers(): JsonResponse
    {
        $userId = (int) Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserIdByLoginId($userId);

        if (! $instituteUserId) {
            return response()->json([
                'ok' => true,
                'teachers' => [],
            ]);
        }

        $teachers = RegInstituteTeacher::where('instituteUserId', $instituteUserId)
            ->orderBy('teacherName')
            ->get()
            ->map(fn (RegInstituteTeacher $t) => $this->regInstituteTeacherToArray($t));

        return response()->json([
            'ok' => true,
            'teachers' => $teachers,
        ]);
    }

    /**
     * Prefill teacher form from master tbl_teacher by CNIC (optional lookup).
     */
    public function lookupTeacherByCnic(Request $request): JsonResponse
    {
        $cnic = preg_replace('/\D/', '', (string) $request->query('cnic', ''));
        if (strlen($cnic) !== 13) {
            return response()->json([
                'ok' => false,
                'message' => 'Invalid CNIC.',
            ], 422);
        }

        $teacher = Teacher::where('cnic', $cnic)->first();

        if (! $teacher) {
            return response()->json([
                'ok' => true,
                'teacher' => null,
            ]);
        }

        return response()->json([
            'ok' => true,
            'teacher' => [
                'staff_member_name' => $teacher->teacher_name,
                'father_name' => $teacher->father_name,
                'gender_id' => $teacher->gender,
                'dob' => $teacher->dob ? $teacher->dob->format('d-m-Y') : null,
                'qualification' => $teacher->pathWayId,
                'email' => $teacher->email,
                'mobile_number' => $teacher->mobile,
                'experience' => $teacher->experience,
            ],
        ]);
    }

    /**
     * Create a single teacher (Administrative Staff step — Add New Teacher).
     */
    public function createTeacher(
        SaveTeacherRequest $request,
        FileHandlerService $fileHandlerService
    ): JsonResponse {
        $userId = (int) Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserIdByLoginId($userId);

        if (! $instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        $institute = Institute::firstOrCreate(
            ['uid' => $userId],
            []
        );

        $payload = $request->validated();

        $dup = RegInstituteTeacher::where('instituteUserId', $instituteUserId)
            ->where('teacherCnic', $payload['staff_cnic'])
            ->exists();
        if ($dup) {
            return response()->json([
                'message' => 'Validation error',
                'errors' => [
                    'staff_cnic' => ['A teacher with this CNIC is already registered for your institute.'],
                ],
            ], 422);
        }

        $joinDate = isset($payload['join_date']) ? $this->normalizeDate($payload['join_date']) : null;
        $dob = isset($payload['dob']) ? $this->normalizeDate($payload['dob']) : null;

        try {
            $teacherPhoto = $fileHandlerService->uploadFile(
                $request->file('teacher_photo'),
                'institute-teachers',
                'photos',
                null
            );

            $cvResume = $fileHandlerService->uploadFile(
                $request->file('cv_resume'),
                'institute-teachers',
                'cv-resumes',
                null
            );

            $appointmentLetter = $fileHandlerService->uploadFile(
                $request->file('appointment_letter'),
                'institute-teachers',
                'appointment-letters',
                null
            );

            $cnicFront = $fileHandlerService->uploadFile(
                $request->file('cnic_front'),
                'institute-teachers',
                'cnics',
                null
            );

            $cnicBack = $fileHandlerService->uploadFile(
                $request->file('cnic_back'),
                'institute-teachers',
                'cnics',
                null
            );

            $jobDescription = $fileHandlerService->uploadFile(
                $request->file('job_description'),
                'institute-teachers',
                'job-descriptions',
                null
            );
        } catch (\InvalidArgumentException $e) {
            Log::warning('File upload security validation failed', [
                'user_id' => $userId,
                'step' => 'teacher_create',
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'File upload failed security validation.',
                'errors' => [
                    'file_upload' => [
                        'The uploaded file does not match the expected file type. Please ensure you are uploading a valid file.',
                    ],
                ],
            ], 422);
        } catch (\Exception $e) {
            Log::error('File upload error', [
                'user_id' => $userId,
                'step' => 'teacher_create',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'An error occurred while uploading files. Please try again.',
                'errors' => [
                    'file_upload' => [
                        'File upload failed. Please ensure files are valid and try again.',
                    ],
                ],
            ], 500);
        }

        if (! $teacherPhoto) {
            return response()->json([
                'message' => 'Validation error',
                'errors' => ['teacher_photo' => ['Photo is required.']],
            ], 422);
        }

        $qualificationVal = (string) ((int) $payload['qualification']);

        $teacher = RegInstituteTeacher::create([
            'instituteUserId' => $instituteUserId,
            'instituteId' => $institute->instituteId,
            'teacherName' => $payload['staff_member_name'],
            'teacherFatherName' => $payload['father_name'],
            'teacherCnic' => $payload['staff_cnic'],
            'genderId' => (int) $payload['gender_id'],
            'qualification' => $qualificationVal,
            'teacherDob' => $dob,
            'teacherExperience' => $payload['experience'],
            'teacherPhoto' => $teacherPhoto,
            'email' => $payload['email'] ?? null,
            'mobileNumber' => $payload['mobile_number'],
            'joinDate' => $joinDate,
            'employmentType' => $payload['employment_type'],
            'salary' => $payload['salary'] ?? null,
            'cv' => $cvResume,
            'appointmentLetter' => $appointmentLetter,
            'cnicFront' => $cnicFront,
            'cnicBack' => $cnicBack,
            'jobDescription' => $jobDescription,
        ]);

        app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);
        $this->recomputeDraftEvaluationAfterStepSave($userId, 'administrative_staff');

        return response()->json([
            'ok' => true,
            'message' => 'Teacher saved successfully.',
            'teacher' => $this->regInstituteTeacherToArray($teacher),
        ]);
    }

    /**
     * Update a single teacher.
     */
    public function updateTeacher(
        int $id,
        SaveTeacherRequest $request,
        FileHandlerService $fileHandlerService
    ): JsonResponse {
        $userId = (int) Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserIdByLoginId($userId);

        $teacher = $instituteUserId
            ? RegInstituteTeacher::where('id', $id)->where('instituteUserId', $instituteUserId)->first()
            : null;

        if (! $teacher) {
            return response()->json([
                'message' => 'Teacher not found or you do not have permission to edit it.',
            ], 404);
        }

        $payload = $request->validated();

        $dup = RegInstituteTeacher::where('instituteUserId', $instituteUserId)
            ->where('teacherCnic', $payload['staff_cnic'])
            ->where('id', '!=', $id)
            ->exists();
        if ($dup) {
            return response()->json([
                'message' => 'Validation error',
                'errors' => [
                    'staff_cnic' => ['A teacher with this CNIC is already registered for your institute.'],
                ],
            ], 422);
        }

        $joinDate = isset($payload['join_date']) ? $this->normalizeDate($payload['join_date']) : null;
        $dob = isset($payload['dob']) ? $this->normalizeDate($payload['dob']) : null;

        try {
            $teacherPhoto = $fileHandlerService->uploadFile(
                $request->file('teacher_photo'),
                'institute-teachers',
                'photos',
                $teacher->teacherPhoto
            );

            $cvResume = $fileHandlerService->uploadFile(
                $request->file('cv_resume'),
                'institute-teachers',
                'cv-resumes',
                $teacher->cv
            );

            $appointmentLetter = $fileHandlerService->uploadFile(
                $request->file('appointment_letter'),
                'institute-teachers',
                'appointment-letters',
                $teacher->appointmentLetter
            );

            $cnicFront = $fileHandlerService->uploadFile(
                $request->file('cnic_front'),
                'institute-teachers',
                'cnics',
                $teacher->cnicFront
            );

            $cnicBack = $fileHandlerService->uploadFile(
                $request->file('cnic_back'),
                'institute-teachers',
                'cnics',
                $teacher->cnicBack
            );

            $jobDescription = $fileHandlerService->uploadFile(
                $request->file('job_description'),
                'institute-teachers',
                'job-descriptions',
                $teacher->jobDescription
            );
        } catch (\InvalidArgumentException $e) {
            Log::warning('File upload security validation failed', [
                'user_id' => $userId,
                'teacher_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'File upload failed security validation.',
                'errors' => [
                    'file_upload' => [
                        'The uploaded file does not match the expected file type. Please ensure you are uploading a valid file.',
                    ],
                ],
            ], 422);
        } catch (\Exception $e) {
            Log::error('File upload error', [
                'user_id' => $userId,
                'teacher_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'An error occurred while uploading files. Please try again.',
                'errors' => [
                    'file_upload' => [
                        'File upload failed. Please ensure files are valid and try again.',
                    ],
                ],
            ], 500);
        }

        if (! $teacherPhoto) {
            return response()->json([
                'message' => 'Validation error',
                'errors' => ['teacher_photo' => ['Photo is required.']],
            ], 422);
        }

        $qualificationVal = (string) ((int) $payload['qualification']);

        $teacher->update([
            'teacherName' => $payload['staff_member_name'],
            'teacherFatherName' => $payload['father_name'],
            'teacherCnic' => $payload['staff_cnic'],
            'genderId' => (int) $payload['gender_id'],
            'qualification' => $qualificationVal,
            'teacherDob' => $dob,
            'teacherExperience' => $payload['experience'],
            'teacherPhoto' => $teacherPhoto,
            'email' => $payload['email'] ?? null,
            'mobileNumber' => $payload['mobile_number'],
            'joinDate' => $joinDate,
            'employmentType' => $payload['employment_type'],
            'salary' => $payload['salary'] ?? null,
            'cv' => $cvResume,
            'appointmentLetter' => $appointmentLetter,
            'cnicFront' => $cnicFront,
            'cnicBack' => $cnicBack,
            'jobDescription' => $jobDescription,
        ]);

        $teacher->refresh();

        app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);
        $this->recomputeDraftEvaluationAfterStepSave($userId, 'administrative_staff');

        return response()->json([
            'ok' => true,
            'message' => 'Teacher updated successfully.',
            'teacher' => $this->regInstituteTeacherToArray($teacher),
        ]);
    }

    /**
     * Delete a single teacher.
     */
    public function deleteTeacher(int $id): JsonResponse
    {
        $userId = (int) Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserIdByLoginId($userId);

        $teacher = $instituteUserId
            ? RegInstituteTeacher::where('id', $id)->where('instituteUserId', $instituteUserId)->first()
            : null;

        if (! $teacher) {
            return response()->json([
                'message' => 'Teacher not found or you do not have permission to delete it.',
            ], 404);
        }

        $teacher->delete();

        if ($instituteUserId) {
            app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);
        }

        $this->recomputeDraftEvaluationAfterStepSave($userId, 'administrative_staff');

        return response()->json([
            'ok' => true,
            'message' => 'Teacher deleted successfully.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function regInstituteTeacherToArray(RegInstituteTeacher $t): array
    {
        $qual = $t->qualification;
        $qualOut = is_numeric($qual) ? (int) $qual : $qual;

        return [
            'id' => $t->id,
            'staff_member_name' => $t->teacherName,
            'staff_cnic' => $t->teacherCnic,
            'gender_id' => $t->genderId,
            'qualification' => $qualOut,
            'father_name' => $t->teacherFatherName,
            'dob' => $t->teacherDob ? $t->teacherDob->format('d-m-Y') : null,
            'experience' => $t->teacherExperience,
            'photo' => $t->teacherPhoto,
            'email' => $t->email,
            'mobile_number' => $t->mobileNumber,
            'join_date' => $t->joinDate ? $t->joinDate->format('d-m-Y') : null,
            'employment_type' => $t->employmentType,
            'salary' => $t->salary,
            'cv' => $t->cv,
            'appointment_letter' => $t->appointmentLetter,
            'cnic_front' => $t->cnicFront,
            'cnic_back' => $t->cnicBack,
            'job_description' => $t->jobDescription,
        ];
    }

    /**
     * Save Labs/Workshops Details
     */
    public function saveLabsWorkshopDetails(
        SaveLabsWorkshopDetailsRequest $request,
        FileHandlerService $fileHandlerService
    ): JsonResponse {
        $loginId = Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserId();
        
        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        $institute = Institute::firstOrCreate(
            ['uid' => $loginId],
            []
        );

        $existing = LabsWorkshopDetail::where('instituteUserId', $instituteUserId)->first();
        $payload = $request->validated();

        // Enforce required files only if there is no existing stored path (reg_labs_workshops uses camelCase)
        $requiredIfMissing = [
            'lab_workshop_front' => 'labWorkshopFront',
            'lab_env_view' => 'labEnvView',
            'lab_working_area_view' => 'labWorkingAreaView',
            'lab_safety_equipment_view' => 'labSafetyEquipmentView',
        ];

        foreach ($requiredIfMissing as $inputKey => $dbField) {
            $hasExisting = $existing && !empty($existing->{$dbField});
            if (!$hasExisting && !$request->hasFile($inputKey)) {
                return response()->json([
                    'message' => 'Validation error',
                    'errors' => [
                        $inputKey => ["The {$inputKey} field is required."],
                    ],
                ], 422);
            }
        }

        try {
            $labWorkshopFront = $fileHandlerService->uploadFile(
                $request->file('lab_workshop_front'),
                'labs-workshop-details',
                'lab-workshop-front',
                $existing?->labWorkshopFront ?? null
            );
            $labEnvView = $fileHandlerService->uploadFile(
                $request->file('lab_env_view'),
                'labs-workshop-details',
                'lab-env-view',
                $existing?->labEnvView ?? null
            );
            $labWorkingAreaView = $fileHandlerService->uploadFile(
                $request->file('lab_working_area_view'),
                'labs-workshop-details',
                'lab-working-area',
                $existing?->labWorkingAreaView ?? null
            );
            $labSafetyEquipmentView = $fileHandlerService->uploadFile(
                $request->file('lab_safety_equipment_view'),
                'labs-workshop-details',
                'lab-safety-equipment',
                $existing?->labSafetyEquipmentView ?? null
            );
            $labMaintenanceRecord = $fileHandlerService->uploadFile(
                $request->file('lab_maintenance_record'),
                'labs-workshop-details',
                'lab-maintenance',
                $existing?->labMaintenanceRecord ?? null
            );
        } catch (\InvalidArgumentException $e) {
            Log::warning('File upload security validation failed', [
                'instituteUserId' => $instituteUserId,
                'step' => 'labs_workshop_details',
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'File upload failed security validation.',
                'errors' => [
                    'file_upload' => [
                        'The uploaded file does not match the expected file type. Please upload a valid file.',
                    ],
                ],
            ], 422);
        } catch (\Exception $e) {
            Log::error('File upload error', [
                'instituteUserId' => $instituteUserId,
                'step' => 'labs_workshop_details',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'An error occurred while uploading files. Please try again.',
                'errors' => [
                    'file_upload' => [
                        'File upload failed. Please ensure files are valid and try again.',
                    ],
                ],
            ], 500);
        }

        // Persist (reg_labs_workshops uses instituteUserId, camelCase columns)
        $record = LabsWorkshopDetail::updateOrCreate(
            ['instituteUserId' => $instituteUserId],
            [
                'instituteId' => $institute->instituteId,
                'labTypeId' => (int) $payload['lab_type_id'],
                'totalLabs' => (int) $payload['total_labs'],
                'labWorkshopNo' => (string) $payload['lab_workshop_no'],
                'labFloor' => (string) $payload['lab_floor'],
                'studentCapacity' => (int) $payload['student_capacity'],
                'labLength' => $payload['lab_length'],
                'labWidth' => $payload['lab_width'],
                'equipmentCondition' => (string) $payload['equipment_condition'],
                'electricityLoad' => $payload['electricity_load'] ?? null,
                'ventilationSystem' => (string) $payload['ventilation_system'],
                'validationSystem' => $payload['validation_system'] ?? null,
                'safetyEquipmentAvailable' => $payload['safety_equipment_available'] ?? [],
                'labWorkshopFront' => $labWorkshopFront ?? ($existing->labWorkshopFront ?? null),
                'labEnvView' => $labEnvView ?? ($existing->labEnvView ?? null),
                'labWorkingAreaView' => $labWorkingAreaView ?? ($existing->labWorkingAreaView ?? null),
                'labSafetyEquipmentView' => $labSafetyEquipmentView ?? ($existing->labSafetyEquipmentView ?? null),
                'labMaintenanceRecord' => $labMaintenanceRecord ?? ($existing->labMaintenanceRecord ?? null),
            ]
        );

        // Keep institutes.filled_steps in sync with the actual saved data.
        app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);

        // Ensure draft evaluation exists and recompute after step save
        $this->recomputeDraftEvaluationAfterStepSave((int) $loginId, 'labs_workshop_details');

        return response()->json([
            'ok' => true,
            'message' => 'Labs/Workshops Details saved successfully.',
            'nextStep' => 'biometric_attendance_system',
            'saved' => [
                'lab_workshop_front' => $record->labWorkshopFront,
                'lab_env_view' => $record->labEnvView,
                'lab_working_area_view' => $record->labWorkingAreaView,
                'lab_safety_equipment_view' => $record->labSafetyEquipmentView,
                'lab_maintenance_record' => $record->labMaintenanceRecord,
            ],
        ]);
    }

    /**
     * Save Biometric Attendance System
     */
    public function saveBiometricAttendanceSystem(
        SaveBiometricAttendanceSystemRequest $request,
        FileHandlerService $fileHandlerService
    ): JsonResponse {
        $loginId = Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserId();
        
        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        // Ensure institute exists (parent table)
        $institute = Institute::firstOrCreate(
            ['uid' => $loginId],
            []
        );

        $facilities = RegFacilitiesCompliance::firstOrCreate(
            ['instituteUserId' => $instituteUserId],
            ['instituteId' => $institute->instituteId]
        );

        // Determine storage prefix (registration vs affiliation) based on saved application_type_id.
        $registrationTypeId = (int) (ApplicationType::where('typeName', 'New Registration')->value('applicationTypeId') ?? 1);
        $appTypeId = (int) (RegRegistrationDocuments::where('instituteUserId', $instituteUserId)->value('applicationTypeId') ?? $registrationTypeId);
        $prefix = ($appTypeId && $appTypeId !== $registrationTypeId) ? 'affiliation' : 'registration';

        $payload = $request->validated();
        $installed = $payload['biometric_system_installed'] ?? null;

        // If installed is YES, enforce required documents only if missing existing.
        if ($installed === 'Yes') {
            $requiredIfMissing = [
                'biometric_device_photos' => 'biometricDevice',
                'sample_attendance_report' => 'sampleAttendanceReport',
                'system_installation_certificate' => 'systemInstallationCertificate',
                'purchase_invoice' => 'purchaseInvoice',
            ];

            foreach ($requiredIfMissing as $inputKey => $dbField) {
                $hasExisting = !empty($facilities->{$dbField});
                if (!$hasExisting && !$request->hasFile($inputKey)) {
                    return response()->json([
                        'message' => 'Validation error',
                        'errors' => [
                            $inputKey => ["The {$inputKey} field is required."],
                        ],
                    ], 422);
                }
            }
        }

        try {
            $folder = "{$prefix}/biometric-attendance-system";

            $devicePhotosPath = $fileHandlerService->uploadFile(
                $request->file('biometric_device_photos'),
                $folder,
                'device-photos',
                $facilities->biometricDevice ?? null
            );
            $sampleReportPath = $fileHandlerService->uploadFile(
                $request->file('sample_attendance_report'),
                $folder,
                'sample-attendance-report',
                $facilities->sampleAttendanceReport ?? null
            );
            $installationCertPath = $fileHandlerService->uploadFile(
                $request->file('system_installation_certificate'),
                $folder,
                'installation-certificate',
                $facilities->systemInstallationCertificate ?? null
            );
            $purchaseInvoicePath = $fileHandlerService->uploadFile(
                $request->file('purchase_invoice'),
                $folder,
                'purchase-invoice',
                $facilities->purchaseInvoice ?? null
            );
            $maintenanceContractPath = $fileHandlerService->uploadFile(
                $request->file('maintenance_contract'),
                $folder,
                'maintenance-contract',
                $facilities->maintenanceContract ?? null
            );
            $userManualPath = $fileHandlerService->uploadFile(
                $request->file('user_manual'),
                $folder,
                'user-manual',
                $facilities->userManualPath ?? null
            );
        } catch (\InvalidArgumentException $e) {
            Log::warning('File upload security validation failed', [
                'instituteUserId' => $instituteUserId,
                'step' => 'biometric_attendance_system',
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'File upload failed security validation.',
                'errors' => [
                    'file_upload' => [
                        'The uploaded file does not match the expected file type. Please upload a valid file.',
                    ],
                ],
            ], 422);
        } catch (\Exception $e) {
            Log::error('File upload error', [
                'instituteUserId' => $instituteUserId,
                'step' => 'biometric_attendance_system',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'An error occurred while uploading files. Please try again.',
                'errors' => [
                    'file_upload' => [
                        'File upload failed. Please ensure files are valid and try again.',
                    ],
                ],
            ], 500);
        }

        if ($installed !== 'Yes') {
            // If user says "No", clear dependent fields but keep biometricSystemInstalled.
            $facilities->update([
                'instituteId' => $institute->instituteId,
                'biometricSystemInstalled' => $installed,
                'biometricSystemType' => null,
                'numberOfDevices' => null,
                'deviceLocation' => [],
                'staffAttendanceTracking' => null,
                'traineeAttendanceTracking' => null,
                'softwareName' => null,
                'cloudLocal' => null,
                'realtimeReporting' => null,
                'integrationWithManagementSystem' => null,
            ]);

            // Keep institutes.filled_steps in sync with the actual saved data.
            app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);

            // Ensure draft evaluation exists and recompute after step save
            $this->recomputeDraftEvaluationAfterStepSave((int) $loginId, 'biometric_attendance_system');

            return response()->json([
                'ok' => true,
                'message' => 'Biometric Attendance System details saved successfully.',
                'nextStep' => 'cctv_system',
                'saved' => [],
            ]);
        }

        // Installed = YES: update all fields + preserve file paths if no new upload
        $facilities->update([
                    'instituteId' => $institute->instituteId,
            'biometricSystemInstalled' => $installed,
            'biometricSystemType' => $payload['biometric_system_type'] ?? null,
            'numberOfDevices' => $payload['number_of_devices'] ?? null,
            'deviceLocation' => $payload['device_location'] ?? [],
            'staffAttendanceTracking' => $payload['staff_attendance_tracking'] ?? null,
            'traineeAttendanceTracking' => $payload['trainee_attendance_tracking'] ?? null,
            'softwareName' => $payload['software_name'] ?? null,
            'cloudLocal' => $payload['cloud_local'] ?? null,
            'realtimeReporting' => $payload['realtime_reporting'] ?? null,
            'integrationWithManagementSystem' => $payload['integration_with_management_system'] ?? null,
            'biometricDevice' => $devicePhotosPath ?? ($facilities->biometricDevice ?? null),
            'sampleAttendanceReport' => $sampleReportPath ?? ($facilities->sampleAttendanceReport ?? null),
            'systemInstallationCertificate' => $installationCertPath ?? ($facilities->systemInstallationCertificate ?? null),
            'purchaseInvoice' => $purchaseInvoicePath ?? ($facilities->purchaseInvoice ?? null),
            'maintenanceContract' => $maintenanceContractPath ?? ($facilities->maintenanceContract ?? null),
            'userManualPath' => $userManualPath ?? ($facilities->userManualPath ?? null),
        ]);

        // Keep institutes.filled_steps in sync with the actual saved data.
        app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);

        // Ensure draft evaluation exists and recompute after step save
        $this->recomputeDraftEvaluationAfterStepSave((int) $loginId, 'biometric_attendance_system');

        return response()->json([
            'ok' => true,
            'message' => 'Biometric Attendance System details saved successfully.',
            'nextStep' => 'cctv_system',
            'saved' => [
                'biometric_device_photos' => $facilities->biometricDevice,
                'sample_attendance_report' => $facilities->sampleAttendanceReport,
                'system_installation_certificate' => $facilities->systemInstallationCertificate,
                'purchase_invoice' => $facilities->purchaseInvoice,
                'maintenance_contract' => $facilities->maintenanceContract,
                'user_manual' => $facilities->userManualPath,
            ],
        ]);
    }

    /**
     * Save CCTV System details
     *
     * @param SaveCctvSystemRequest $request
     * @param FileHandlerService $fileHandlerService
     * @return JsonResponse
     */
    public function saveCctvSystem(
        SaveCctvSystemRequest $request,
        FileHandlerService $fileHandlerService
    ): JsonResponse {
        $loginId = Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserId();
        
        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        // Ensure institute exists (parent table)
        $institute = Institute::firstOrCreate(
            ['uid' => $loginId],
            []
        );

        $facilities = RegFacilitiesCompliance::firstOrCreate(
            ['instituteUserId' => $instituteUserId],
            ['instituteId' => $institute->instituteId]
        );

        // Determine storage prefix (registration vs affiliation) based on saved application_type_id.
        $registrationTypeId = (int) (ApplicationType::where('typeName', 'New Registration')->value('applicationTypeId') ?? 1);
        $appTypeId = (int) (RegRegistrationDocuments::where('instituteUserId', $instituteUserId)->value('applicationTypeId') ?? $registrationTypeId);
        $prefix = ($appTypeId && $appTypeId !== $registrationTypeId) ? 'affiliation' : 'registration';

        $payload = $request->validated();
        $installed = $payload['cctv_system_installed'] ?? null;

        // If installed is YES, enforce required documents only if missing existing.
        if ($installed === 'Yes') {
            $requiredIfMissing = [
                'dvr_nvr_photos' => 'dvrNvrPhotosPath',
                'cctv_monitor_room_photo' => 'cctvMonitorRoom',
                'cameras_at_entry_points' => 'camerasAtEntryPoints',
                'cameras_in_classrooms' => 'camerasInClassrooms',
                'cameras_in_labs' => 'camerasInLabs',
                'sample_camera_footage' => 'cameraFootage',
                'installation_certificate' => 'installationCertificate',
            ];

            foreach ($requiredIfMissing as $inputKey => $dbField) {
                $hasExisting = !empty($facilities->{$dbField});
                if (!$hasExisting && !$request->hasFile($inputKey)) {
                    return response()->json([
                        'message' => 'Validation error',
                        'errors' => [
                            $inputKey => ["The {$inputKey} field is required."],
                        ],
                    ], 422);
                }
            }
        }

        try {
            $folder = "{$prefix}/cctv-system";

            $dvrNvrPhotosPath = $fileHandlerService->uploadFile(
                $request->file('dvr_nvr_photos'),
                $folder,
                'dvr-nvr-photos',
                $facilities->dvrNvrPhotosPath ?? null
            );
            $monitorRoomPhotoPath = $fileHandlerService->uploadFile(
                $request->file('cctv_monitor_room_photo'),
                $folder,
                'monitor-room-photo',
                $facilities->cctvMonitorRoom ?? null
            );
            $entryPointsPath = $fileHandlerService->uploadFile(
                $request->file('cameras_at_entry_points'),
                $folder,
                'cameras-entry-points',
                $facilities->camerasAtEntryPoints ?? null
            );
            $classroomsPath = $fileHandlerService->uploadFile(
                $request->file('cameras_in_classrooms'),
                $folder,
                'cameras-classrooms',
                $facilities->camerasInClassrooms ?? null
            );
            $labsPath = $fileHandlerService->uploadFile(
                $request->file('cameras_in_labs'),
                $folder,
                'cameras-labs',
                $facilities->camerasInLabs ?? null
            );
            $sampleFootagePath = $fileHandlerService->uploadFile(
                $request->file('sample_camera_footage'),
                $folder,
                'sample-footage',
                $facilities->cameraFootage ?? null
            );
            $installationCertPath = $fileHandlerService->uploadFile(
                $request->file('installation_certificate'),
                $folder,
                'installation-certificate',
                $facilities->installationCertificate ?? null
            );
            $maintenanceContractPath = $fileHandlerService->uploadFile(
                $request->file('maintenance_contract'),
                $folder,
                'maintenance-contract',
                $facilities->maintenanceContractCctv ?? null
            );
        } catch (\InvalidArgumentException $e) {
            Log::warning('File upload security validation failed', [
                'instituteUserId' => $instituteUserId,
                'step' => 'cctv_system',
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'File upload failed security validation.',
                'errors' => [
                    'file_upload' => [
                        'The uploaded file does not match the expected file type. Please ensure you are uploading a valid file.',
                    ],
                ],
            ], 422);
        } catch (\Exception $e) {
            Log::error('File upload error', [
                'instituteUserId' => $instituteUserId,
                'step' => 'cctv_system',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'An error occurred while uploading files. Please try again.',
                'errors' => [
                    'file_upload' => [
                        'File upload failed. Please ensure files are valid and try again.',
                    ],
                ],
            ], 500);
        }

        if ($installed !== 'Yes') {
            // If user says "No", clear dependent fields but keep cctvSystemInstalled.
            $facilities->update([
                'instituteId' => $institute->instituteId,
                'cctvSystemInstalled' => $installed,
                'totalCameras' => null,
                'dvrNvrSystem' => null,
                'recordingCapacity' => null,
                'recording24_7' => null,
                'coverageAreas' => [],
                'classroomsCoverage' => null,
                'labsCoverage' => null,
                'entryExitCoverage' => null,
                'parkingAreaCoverage' => null,
                'cameraSpecifications' => null,
            ]);

            // Keep institutes.filled_steps in sync with the actual saved data.
            app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);

            // Ensure draft evaluation exists and recompute after step save
            $this->recomputeDraftEvaluationAfterStepSave((int) $loginId, 'cctv_system');

            return response()->json([
                'ok' => true,
                'message' => 'CCTV System details saved successfully.',
                'nextStep' => 'health_safety',
                'saved' => [],
            ]);
        }

        // Installed = YES: update all fields + preserve file paths if no new upload
        $facilities->update([
                    'instituteId' => $institute->instituteId,
            'cctvSystemInstalled' => $installed,
            'totalCameras' => $payload['total_number_of_cameras'] ?? null,
            'dvrNvrSystem' => $payload['dvr_nvr_system'] ?? null,
            'recordingCapacity' => $payload['recording_capacity'] ?? null,
            'recording24_7' => $payload['recording_24_7'] ?? null,
            'coverageAreas' => $payload['coverage_areas'] ?? [],
            'classroomsCoverage' => $payload['classrooms_coverage'] ?? null,
            'labsCoverage' => $payload['labs_coverage'] ?? null,
            'entryExitCoverage' => $payload['entry_exit_coverage'] ?? null,
            'parkingAreaCoverage' => $payload['parking_area_coverage'] ?? null,
            'cameraSpecifications' => $payload['camera_specifications'] ?? null,
            'dvrNvrPhotosPath' => $dvrNvrPhotosPath ?? ($facilities->dvrNvrPhotosPath ?? null),
            'cctvMonitorRoom' => $monitorRoomPhotoPath ?? ($facilities->cctvMonitorRoom ?? null),
            'camerasAtEntryPoints' => $entryPointsPath ?? ($facilities->camerasAtEntryPoints ?? null),
            'camerasInClassrooms' => $classroomsPath ?? ($facilities->camerasInClassrooms ?? null),
            'camerasInLabs' => $labsPath ?? ($facilities->camerasInLabs ?? null),
            'cameraFootage' => $sampleFootagePath ?? ($facilities->cameraFootage ?? null),
            'installationCertificate' => $installationCertPath ?? ($facilities->installationCertificate ?? null),
            'maintenanceContractCctv' => $maintenanceContractPath ?? ($facilities->maintenanceContractCctv ?? null),
        ]);

        // Keep institutes.filled_steps in sync with the actual saved data.
        app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);

        // Ensure draft evaluation exists and recompute after step save
        $this->recomputeDraftEvaluationAfterStepSave((int) $loginId, 'cctv_system');

        return response()->json([
            'ok' => true,
            'message' => 'CCTV System details saved successfully.',
            'nextStep' => 'health_safety',
            'saved' => [
                'dvr_nvr_photos' => $facilities->dvrNvrPhotosPath,
                'cctv_monitor_room_photo' => $facilities->cctvMonitorRoom,
                'cameras_at_entry_points' => $facilities->camerasAtEntryPoints,
                'cameras_in_classrooms' => $facilities->camerasInClassrooms,
                'cameras_in_labs' => $facilities->camerasInLabs,
                'sample_camera_footage' => $facilities->cameraFootage,
                'installation_certificate' => $facilities->installationCertificate,
                'maintenance_contract' => $facilities->maintenanceContractCctv,
            ],
        ]);
    }

    /**
     * Save Health & Safety details
     *
     * @param SaveHealthSafetyRequest $request
     * @param FileHandlerService $fileHandlerService
     * @return JsonResponse
     */
    public function saveHealthSafety(
        SaveHealthSafetyRequest $request,
        FileHandlerService $fileHandlerService
    ): JsonResponse {
        $loginId = Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserId();
        
        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        // Ensure institute exists (parent table)
        $institute = Institute::firstOrCreate(
            ['uid' => $loginId],
            []
        );

        $facilities = RegFacilitiesCompliance::firstOrCreate(
            ['instituteUserId' => $instituteUserId],
            ['instituteId' => $institute->instituteId]
        );

        // Determine storage prefix (registration vs affiliation) based on saved application_type_id.
        $registrationTypeId = (int) (ApplicationType::where('typeName', 'New Registration')->value('applicationTypeId') ?? 1);
        $appTypeId = (int) (RegRegistrationDocuments::where('instituteUserId', $instituteUserId)->value('applicationTypeId') ?? $registrationTypeId);
        $prefix = ($appTypeId && $appTypeId !== $registrationTypeId) ? 'affiliation' : 'registration';

        $payload = $request->validated();

        // Enforce required files only if missing existing
        $requiredIfMissing = [
            'fire_extinguisher_photos' => 'fireExtinguisherPhotos',
            'emergency_exit_plan' => 'emergencyExitPlan',
            'safety_signage_photos' => 'safetySignagePhotos',
            'electrical_safety_certificate' => 'electricalSafetyCertificate',
        ];

        // Conditional required files
        if (($payload['dispensary_room_available'] ?? '') === 'Yes') {
            $requiredIfMissing['dispensary_photo'] = 'dispensaryPhoto';
        }
        if (($payload['first_aid_kit'] ?? '') === 'Yes') {
            $requiredIfMissing['first_aid_kit_photo'] = 'firstAidKitPhoto';
        }
        if (($payload['medical_staff_available'] ?? '') === 'Yes') {
            $requiredIfMissing['medical_staff_certificate'] = 'medicalStaffCertificate';
        }
        if (($payload['fire_safety_training'] ?? '') === 'Conducted') {
            $requiredIfMissing['fire_safety_training_certificate'] = 'fireSafetyTrainingCertificate';
        }

        foreach ($requiredIfMissing as $inputKey => $dbField) {
            $hasExisting = !empty($facilities->{$dbField});
            if (!$hasExisting && !$request->hasFile($inputKey)) {
                return response()->json([
                    'message' => 'Validation error',
                    'errors' => [
                        $inputKey => ["The {$inputKey} field is required."],
                    ],
                ], 422);
            }
        }

        try {
            $folder = "{$prefix}/health-safety";

            $dispensaryPhotoPath = $fileHandlerService->uploadFile(
                $request->file('dispensary_photo'),
                $folder,
                'dispensary-photo',
                $facilities->dispensaryPhoto ?? null
            );
            $firstAidKitPhotoPath = $fileHandlerService->uploadFile(
                $request->file('first_aid_kit_photo'),
                $folder,
                'first-aid-kit-photo',
                $facilities->firstAidKitPhoto ?? null
            );
            $medicalStaffCertPath = $fileHandlerService->uploadFile(
                $request->file('medical_staff_certificate'),
                $folder,
                'medical-staff-certificate',
                $facilities->medicalStaffCertificate ?? null
            );
            $fireExtinguisherPhotosPath = $fileHandlerService->uploadFile(
                $request->file('fire_extinguisher_photos'),
                $folder,
                'fire-extinguisher-photos',
                $facilities->fireExtinguisherPhotos ?? null
            );
            $fireSafetyTrainingCertPath = $fileHandlerService->uploadFile(
                $request->file('fire_safety_training_certificate'),
                $folder,
                'fire-safety-training-certificate',
                $facilities->fireSafetyTrainingCertificate ?? null
            );
            $emergencyExitPlanPath = $fileHandlerService->uploadFile(
                $request->file('emergency_exit_plan'),
                $folder,
                'emergency-exit-plan',
                $facilities->emergencyExitPlan ?? null
            );
            $safetySignagePhotosPath = $fileHandlerService->uploadFile(
                $request->file('safety_signage_photos'),
                $folder,
                'safety-signage-photos',
                $facilities->safetySignagePhotos ?? null
            );
            $electricalSafetyCertPath = $fileHandlerService->uploadFile(
                $request->file('electrical_safety_certificate'),
                $folder,
                'electrical-safety-certificate',
                $facilities->electricalSafetyCertificate ?? null
            );
        } catch (\InvalidArgumentException $e) {
            Log::warning('File upload security validation failed', [
                'instituteUserId' => $instituteUserId,
                'step' => 'health_safety',
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'File upload failed security validation.',
                'errors' => [
                    'file_upload' => [
                        'The uploaded file does not match the expected file type. Please ensure you are uploading a valid file.',
                    ],
                ],
            ], 422);
        } catch (\Exception $e) {
            Log::error('File upload error', [
                'instituteUserId' => $instituteUserId,
                'step' => 'health_safety',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'An error occurred while uploading files. Please try again.',
                'errors' => [
                    'file_upload' => [
                        'File upload failed. Please ensure files are valid and try again.',
                    ],
                ],
            ], 500);
        }

        // Normalize values to match DB casting:
        // - RegFacilitiesCompliance::fireExtinguisherType is a STRING (historically stored as CSV)
        // - RegFacilitiesCompliance::emergencyContactNumbers is an ARRAY (stored as JSON)
        $fireExtinguisherTypeCsv = null;
        if (isset($payload['fire_extinguisher_type']) && is_array($payload['fire_extinguisher_type'])) {
            $fireExtinguisherTypeCsv = implode(',', array_values($payload['fire_extinguisher_type']));
        }

        // Normalize Fire Safety Training to DB values (column is stored as Yes/No historically)
        $fireSafetyTrainingDb = $payload['fire_safety_training'] ?? null;
        if ($fireSafetyTrainingDb === 'Conducted') {
            $fireSafetyTrainingDb = 'Yes';
        } elseif ($fireSafetyTrainingDb === 'Not Conducted') {
            $fireSafetyTrainingDb = 'No';
        }

        $emergencyContactNumbersArray = [];
        $emergencyRaw = (string) ($payload['emergency_contact_numbers'] ?? '');
        if (trim($emergencyRaw) !== '') {
            $lines = preg_split("/\r\n|\n|\r/", $emergencyRaw) ?: [];
            $emergencyContactNumbersArray = array_values(array_filter(array_map('trim', $lines), fn ($v) => $v !== ''));
        }

        // Update all fields (only fields that exist in the model)
        $facilities->update([
                    'instituteId' => $institute->instituteId,
            'healthFacilityType' => $payload['health_facility_type'] ?? null,
            'dispensaryRoomAvailable' => $payload['dispensary_room_available'] ?? null,
            'dispensaryPhoto' => $dispensaryPhotoPath ?? ($facilities->dispensaryPhoto ?? null),
            'firstAidKit' => $payload['first_aid_kit'] ?? null,
            'firstAidKitPhoto' => $firstAidKitPhotoPath ?? ($facilities->firstAidKitPhoto ?? null),
            'firstAidSupplies' => $payload['first_aid_supplies_checklist'] ?? [],
            'medicalStaffAvailable' => $payload['medical_staff_available'] ?? null,
            'medicalMonitoringTools' => $payload['medical_monitoring_tools'] ?? [],
            'fireExtinguishersCount' => $payload['fire_extinguishers_count'] ?? null,
            'fireExtinguisherPhotos' => $fireExtinguisherPhotosPath ?? ($facilities->fireExtinguisherPhotos ?? null),
            'fireExtinguisherType' => $fireExtinguisherTypeCsv,
            'fireSafetyTraining' => $fireSafetyTrainingDb,
            'fireSafetyTrainingCertificate' => $fireSafetyTrainingCertPath ?? ($facilities->fireSafetyTrainingCertificate ?? null),
            'emergencyExitPlan' => $emergencyExitPlanPath ?? ($facilities->emergencyExitPlan ?? null),
            'safetySignagePhotos' => $safetySignagePhotosPath ?? ($facilities->safetySignagePhotos ?? null),
            'electricalSafetyCertificate' => $electricalSafetyCertPath ?? ($facilities->electricalSafetyCertificate ?? null),
            'emergencyContactNumbers' => $emergencyContactNumbersArray,
        ]);

        // Keep institutes.filled_steps in sync with the actual saved data.
        app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);

        // Ensure draft evaluation exists and recompute after step save
        $this->recomputeDraftEvaluationAfterStepSave((int) $loginId, 'health_safety');

        return response()->json([
            'ok' => true,
            'message' => 'Health & Safety details saved successfully.',
            'nextStep' => 'pwd_accessibility_general_facility',
            'saved' => [
                'dispensary_photo' => $facilities->dispensaryPhoto,
                'first_aid_kit_photo' => $facilities->firstAidKitPhoto,
                'medical_staff_certificate' => $facilities->medicalStaffCertificate,
                'fire_extinguisher_photos' => $facilities->fireExtinguisherPhotos,
                'fire_safety_training_certificate' => $facilities->fireSafetyTrainingCertificate,
                'emergency_exit_plan' => $facilities->emergencyExitPlan,
                'safety_signage_photos' => $facilities->safetySignagePhotos,
                'electrical_safety_certificate' => $facilities->electricalSafetyCertificate,
            ],
        ]);
    }

    /**
     * Save PWD Accessibility & General Facilities details
     */
    public function savePwdAccessibilityGeneralFacility(
        SavePwdAccessibilityGeneralFacilityRequest $request,
        FileHandlerService $fileHandlerService
    ): JsonResponse {
        $loginId = Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserId();
        
        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        // Ensure institute exists (parent table)
        $institute = Institute::firstOrCreate(
            ['uid' => $loginId],
            []
        );

        $facilities = RegFacilitiesCompliance::firstOrCreate(
            ['instituteUserId' => $instituteUserId],
            ['instituteId' => $institute->instituteId]
        );

        // Determine storage prefix (registration vs affiliation) based on saved application_type_id.
        $registrationTypeId = (int) (ApplicationType::where('typeName', 'New Registration')->value('applicationTypeId') ?? 1);
        $appTypeId = (int) (RegRegistrationDocuments::where('instituteUserId', $instituteUserId)->value('applicationTypeId') ?? $registrationTypeId);
        $prefix = ($appTypeId && $appTypeId !== $registrationTypeId) ? 'affiliation' : 'registration';

        $payload = $request->validated();

        // Enforce required files only if missing existing
        $requiredIfMissing = [
            'washrooms_photos' => 'washroomsPhotos',
        ];
        if (($payload['ramp_available'] ?? '') === 'Yes') $requiredIfMissing['ramp_photo'] = 'rampPhoto';
        if (($payload['wheelchair_available'] ?? '') === 'Yes') $requiredIfMissing['wheelchair_photo'] = 'wheelchairPhoto';
        if (($payload['pwd_toilet_available'] ?? '') === 'Yes') $requiredIfMissing['pwd_toilet_photo'] = 'pwdToiletPhoto';
        if (($payload['industry_linkage_mou'] ?? '') === 'Yes') $requiredIfMissing['mou_documents'] = 'mouDocuments';
        if (($payload['job_placement_services'] ?? '') === 'Yes') $requiredIfMissing['placement_records'] = 'placementRecords';
        if (($payload['sports_facilities'] ?? '') === 'Yes') $requiredIfMissing['sports_area_photos'] = 'sportsAreaPhotos';
        if (($payload['hostel_facility'] ?? '') === 'Yes') $requiredIfMissing['hostel_photos'] = 'hostelPhotos';
        if (($payload['transport_facility'] ?? '') === 'Yes') $requiredIfMissing['vehicle_registration_documents'] = 'vehicleRegistrationDocuments';
        if (($payload['library_available'] ?? '') === 'Yes') {
            $requiredIfMissing['library_photo'] = 'libraryPhoto';
            $requiredIfMissing['library_catalog'] = 'libraryCatalog';
        }
        if (($payload['feedback_mechanism'] ?? '') === 'Yes') $requiredIfMissing['feedback_form_sample'] = 'feedbackFormSamplePath';
        if (($payload['computer_lab_for_it'] ?? '') === 'Yes') $requiredIfMissing['it_lab_photo'] = 'itLabPhoto';
        if (($payload['environmental_sustainability'] ?? '') === 'Yes') $requiredIfMissing['sustainability_evidence'] = 'sustainabilityEvidence';
        if (($payload['parking_area_available'] ?? '') === 'Yes') $requiredIfMissing['parking_area_photo'] = 'parkingAreaPhoto';
        if (($payload['staff_room_available'] ?? '') === 'Yes') $requiredIfMissing['staff_room_photo'] = 'staffRoomPhoto';
        if (($payload['clean_drinking_water'] ?? '') === 'Yes') $requiredIfMissing['water_facility_photo'] = 'waterFacilityPhoto';

        foreach ($requiredIfMissing as $inputKey => $dbField) {
            $hasExisting = !empty($facilities->{$dbField});
            if (!$hasExisting && !$request->hasFile($inputKey)) {
                return response()->json([
                    'message' => 'Validation error',
                    'errors' => [
                        $inputKey => ["The {$inputKey} field is required."],
                    ],
                ], 422);
            }
        }

        // Conditional scalar requirements (server authoritative)
        if (($payload['wheelchair_available'] ?? '') === 'Yes' && empty($payload['number_of_wheelchairs'])) {
            return response()->json(['message' => 'Validation error', 'errors' => ['number_of_wheelchairs' => ['The number_of_wheelchairs field is required.']]], 422);
        }
        if (($payload['job_placement_services'] ?? '') === 'Yes' && empty($payload['placement_cell_details'])) {
            return response()->json(['message' => 'Validation error', 'errors' => ['placement_cell_details' => ['The placement_cell_details field is required.']]], 422);
        }
        if (($payload['sports_facilities'] ?? '') === 'Yes' && empty($payload['sports_facilities_details'])) {
            return response()->json(['message' => 'Validation error', 'errors' => ['sports_facilities_details' => ['The sports_facilities_details field is required.']]], 422);
        }
        if (($payload['hostel_facility'] ?? '') === 'Yes' && empty($payload['hostel_capacity'])) {
            return response()->json(['message' => 'Validation error', 'errors' => ['hostel_capacity' => ['The hostel_capacity field is required.']]], 422);
        }
        if (($payload['transport_facility'] ?? '') === 'Yes') {
            if (empty($payload['number_of_vehicles'])) {
                return response()->json(['message' => 'Validation error', 'errors' => ['number_of_vehicles' => ['The number_of_vehicles field is required.']]], 422);
            }
            if (empty($payload['transport_routes'])) {
                return response()->json(['message' => 'Validation error', 'errors' => ['transport_routes' => ['The transport_routes field is required.']]], 422);
            }
        }
        if (($payload['library_available'] ?? '') === 'Yes') {
            $libTypes = $payload['library_type'] ?? [];
            if (!is_array($libTypes) || count($libTypes) < 1) {
                return response()->json(['message' => 'Validation error', 'errors' => ['library_type' => ['The library_type field is required.']]], 422);
            }
            if (empty($payload['number_of_books'])) {
                return response()->json(['message' => 'Validation error', 'errors' => ['number_of_books' => ['The number_of_books field is required.']]], 422);
            }
        }
        if (($payload['computer_lab_for_it'] ?? '') === 'Yes' && empty($payload['number_of_computers'])) {
            return response()->json(['message' => 'Validation error', 'errors' => ['number_of_computers' => ['The number_of_computers field is required.']]], 422);
        }
        if (($payload['parking_area_available'] ?? '') === 'Yes' && empty($payload['parking_capacity'])) {
            return response()->json(['message' => 'Validation error', 'errors' => ['parking_capacity' => ['The parking_capacity field is required.']]], 422);
        }

        // Calculate derived scores
        $pwdAccessibilityScore = 0;
        if (($payload['ramp_available'] ?? '') === 'Yes' && ($payload['wheelchair_available'] ?? '') === 'Yes' && ($payload['pwd_toilet_available'] ?? '') === 'Yes') {
            $pwdAccessibilityScore = 2;
        } elseif (($payload['ramp_available'] ?? '') === 'Yes' && ($payload['wheelchair_available'] ?? '') === 'Yes') {
            $pwdAccessibilityScore = 1;
        }
        $totalWashrooms = (int) ($payload['total_washrooms'] ?? 0);
        $washroomScore = $totalWashrooms >= 5 ? 5 : ($totalWashrooms >= 2 ? 3 : ($totalWashrooms >= 1 ? 1 : 0));

        $washroomsPhotos = null;
        $rampPhoto = null;
        $wheelchairPhoto = null;
        $pwdToiletPhoto = null;
        $mouDocuments = null;
        $placementRecords = null;
        $sportsAreaPhotos = null;
        $hostelPhotos = null;
        $vehicleRegistrationDocuments = null;
        $libraryPhoto = null;
        $libraryCatalog = null;
        $feedbackFormSample = null;
        $itLabPhoto = null;
        $sustainabilityEvidence = null;
        $parkingAreaPhoto = null;
        $staffRoomPhoto = null;
        $waterFacilityPhoto = null;

        try {
            $folder = "{$prefix}/pwd-accessibility-general-facility";

            $washroomsPhotos = $fileHandlerService->uploadFile($request->file('washrooms_photos'), $folder, 'washrooms-photos', $facilities->washroomsPhotos ?? null);
            $rampPhoto = $fileHandlerService->uploadFile($request->file('ramp_photo'), $folder, 'ramp-photo', $facilities->rampPhoto ?? null);
            $wheelchairPhoto = $fileHandlerService->uploadFile($request->file('wheelchair_photo'), $folder, 'wheelchair-photo', $facilities->wheelchairPhoto ?? null);
            $pwdToiletPhoto = $fileHandlerService->uploadFile($request->file('pwd_toilet_photo'), $folder, 'pwd-toilet-photo', $facilities->pwdToiletPhoto ?? null);
            $mouDocuments = $fileHandlerService->uploadFile($request->file('mou_documents'), $folder, 'mou-documents', $facilities->mouDocuments ?? null);
            $placementRecords = $fileHandlerService->uploadFile($request->file('placement_records'), $folder, 'placement-records', $facilities->placementRecords ?? null);
            $sportsAreaPhotos = $fileHandlerService->uploadFile($request->file('sports_area_photos'), $folder, 'sports-area-photos', $facilities->sportsAreaPhotos ?? null);
            $hostelPhotos = $fileHandlerService->uploadFile($request->file('hostel_photos'), $folder, 'hostel-photos', $facilities->hostelPhotos ?? null);
            $vehicleRegistrationDocuments = $fileHandlerService->uploadFile($request->file('vehicle_registration_documents'), $folder, 'vehicle-registration-documents', $facilities->vehicleRegistrationDocuments ?? null);
            $libraryPhoto = $fileHandlerService->uploadFile($request->file('library_photo'), $folder, 'library-photo', $facilities->libraryPhoto ?? null);
            $libraryCatalog = $fileHandlerService->uploadFile($request->file('library_catalog'), $folder, 'library-catalog', $facilities->libraryCatalog ?? null);
            $feedbackFormSample = $fileHandlerService->uploadFile($request->file('feedback_form_sample'), $folder, 'feedback-form-sample', $facilities->feedbackFormSamplePath ?? null);
            $itLabPhoto = $fileHandlerService->uploadFile($request->file('it_lab_photo'), $folder, 'it-lab-photo', $facilities->itLabPhoto ?? null);
            $sustainabilityEvidence = $fileHandlerService->uploadFile($request->file('sustainability_evidence'), $folder, 'sustainability-evidence', $facilities->sustainabilityEvidence ?? null);
            $parkingAreaPhoto = $fileHandlerService->uploadFile($request->file('parking_area_photo'), $folder, 'parking-area-photo', $facilities->parkingAreaPhoto ?? null);
            $staffRoomPhoto = $fileHandlerService->uploadFile($request->file('staff_room_photo'), $folder, 'staff-room-photo', $facilities->staffRoomPhoto ?? null);
            $waterFacilityPhoto = $fileHandlerService->uploadFile($request->file('water_facility_photo'), $folder, 'water-facility-photo', $facilities->waterFacilityPhoto ?? null);
        } catch (\InvalidArgumentException $e) {
            Log::warning('File upload security validation failed', [
                'instituteUserId' => $instituteUserId,
                'step' => 'pwd_accessibility_general_facility',
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'File upload failed security validation.',
                'errors' => [
                    'file_upload' => [
                        'The uploaded file does not match the expected file type. Please ensure you are uploading a valid file.',
                    ],
                ],
            ], 422);
        } catch (\Exception $e) {
            Log::error('File upload error', [
                'instituteUserId' => $instituteUserId,
                'step' => 'pwd_accessibility_general_facility',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'An error occurred while uploading files. Please try again.',
                'errors' => [
                    'file_upload' => [
                        'File upload failed. Please ensure files are valid and try again.',
                    ],
                ],
            ], 500);
        }

        $facilities->update([
                    'instituteId' => $institute->instituteId,
            'rampAvailable' => $payload['ramp_available'] ?? null,
            'rampPhoto' => $rampPhoto ?? ($facilities->rampPhoto ?? null),
            'rampSpecifications' => $payload['ramp_specifications'] ?? null,
            'wheelchairAvailable' => $payload['wheelchair_available'] ?? null,
            'numberOfWheelchairs' => $payload['number_of_wheelchairs'] ?? null,
            'wheelchairPhoto' => $wheelchairPhoto ?? ($facilities->wheelchairPhoto ?? null),
            'pwdToiletAvailable' => $payload['pwd_toilet_available'] ?? null,
            'pwdToiletPhoto' => $pwdToiletPhoto ?? ($facilities->pwdToiletPhoto ?? null),
            'elevatorLiftForPwd' => $payload['elevator_lift_for_pwd'] ?? null,
            'pwdDesignatedParking' => $payload['pwd_designated_parking'] ?? null,
            'pwdAccessibilityScore' => $pwdAccessibilityScore,
            'totalWashrooms' => $payload['total_washrooms'] ?? null,
            'washroomsPhotos' => $washroomsPhotos ?? ($facilities->washroomsPhotos ?? null),
            'separateMaleFemaleWashrooms' => $payload['separate_male_female_washrooms'] ?? null,
            'washroomCleanliness' => $payload['washroom_cleanliness'] ?? null,
            'washroomScore' => $washroomScore,
            'industryLinkageMou' => $payload['industry_linkage_mou'] ?? null,
            'mouDocuments' => $mouDocuments ?? ($facilities->mouDocuments ?? null),
            'jobPlacementServices' => $payload['job_placement_services'] ?? null,
            'placementCellDetails' => $payload['placement_cell_details'] ?? null,
            'placementRecords' => $placementRecords ?? ($facilities->placementRecords ?? null),
            'sportsFacilities' => $payload['sports_facilities'] ?? null,
            'sportsFacilitiesDetails' => $payload['sports_facilities_details'] ?? null,
            'sportsAreaPhotos' => $sportsAreaPhotos ?? ($facilities->sportsAreaPhotos ?? null),
            'hostelFacility' => $payload['hostel_facility'] ?? null,
            'hostelCapacity' => $payload['hostel_capacity'] ?? null,
            'hostelPhotos' => $hostelPhotos ?? ($facilities->hostelPhotos ?? null),
            'transportFacility' => $payload['transport_facility'] ?? null,
            'numberOfVehicles' => $payload['number_of_vehicles'] ?? null,
            'vehicleRegistrationDocuments' => $vehicleRegistrationDocuments ?? ($facilities->vehicleRegistrationDocuments ?? null),
            'transportRoutes' => $payload['transport_routes'] ?? null,
            'libraryAvailable' => $payload['library_available'] ?? null,
            'libraryType' => $payload['library_type'] ?? [],
            'numberOfBooks' => $payload['number_of_books'] ?? null,
            'libraryPhoto' => $libraryPhoto ?? ($facilities->libraryPhoto ?? null),
            'libraryCatalog' => $libraryCatalog ?? ($facilities->libraryCatalog ?? null),
            'feedbackMechanism' => $payload['feedback_mechanism'] ?? null,
            'feedbackFormSamplePath' => $feedbackFormSample ?? ($facilities->feedbackFormSamplePath ?? null),
            'digitalLiteracyPrograms' => $payload['digital_literacy_programs'] ?? null,
            'computerLabForIt' => $payload['computer_lab_for_it'] ?? null,
            'numberOfComputers' => $payload['number_of_computers'] ?? null,
            'itLabPhoto' => $itLabPhoto ?? ($facilities->itLabPhoto ?? null),
            'environmentalSustainability' => $payload['environmental_sustainability'] ?? null,
            'sustainabilityInitiatives' => $payload['sustainability_initiatives'] ?? [],
            'sustainabilityEvidence' => $sustainabilityEvidence ?? ($facilities->sustainabilityEvidence ?? null),
            'parkingAreaAvailable' => $payload['parking_area_available'] ?? null,
            'parkingCapacity' => $payload['parking_capacity'] ?? null,
            'parkingAreaPhoto' => $parkingAreaPhoto ?? ($facilities->parkingAreaPhoto ?? null),
            'staffRoomAvailable' => $payload['staff_room_available'] ?? null,
            'staffRoomPhoto' => $staffRoomPhoto ?? ($facilities->staffRoomPhoto ?? null),
            'cleanDrinkingWater' => $payload['clean_drinking_water'] ?? null,
            'waterSource' => $payload['water_source'] ?? null,
            'waterFacilityPhoto' => $waterFacilityPhoto ?? ($facilities->waterFacilityPhoto ?? null),
        ]);

        // Keep institutes.filled_steps in sync with the actual saved data.
        app(InstituteFilledStepsService::class)->syncForUser($instituteUserId);

        // Ensure draft evaluation exists and recompute after step save
        $this->recomputeDraftEvaluationAfterStepSave((int) $loginId, 'pwd_accessibility_general_facility');

        return response()->json([
            'ok' => true,
            'message' => 'PWD Accessibility & General Facilities saved successfully.',
            'nextStep' => 'bank_account_financial_details',
            'saved' => [
                'washrooms_photos' => $facilities->washroomsPhotos,
                'ramp_photo' => $facilities->rampPhoto,
                'wheelchair_photo' => $facilities->wheelchairPhoto,
                'pwd_toilet_photo' => $facilities->pwdToiletPhoto,
                'mou_documents' => $facilities->mouDocuments,
                'placement_records' => $facilities->placementRecords,
                'sports_area_photos' => $facilities->sportsAreaPhotos,
                'hostel_photos' => $facilities->hostelPhotos,
                'vehicle_registration_documents' => $facilities->vehicleRegistrationDocuments,
                'library_photo' => $facilities->libraryPhoto,
                'library_catalog' => $facilities->libraryCatalog,
                'feedback_form_sample' => $facilities->feedbackFormSamplePath,
                'it_lab_photo' => $facilities->itLabPhoto,
                'sustainability_evidence' => $facilities->sustainabilityEvidence,
                'parking_area_photo' => $facilities->parkingAreaPhoto,
                'staff_room_photo' => $facilities->staffRoomPhoto,
                'water_facility_photo' => $facilities->waterFacilityPhoto,
            ],
        ]);
    }

    /**
     * Save Bank Account & Financial Details
     *
     * @param SaveBankAccountFinancialDetailsRequest $request
     * @param FileHandlerService $fileHandlerService
     * @return JsonResponse
     */
    public function saveBankAccountFinancialDetails(
        SaveBankAccountFinancialDetailsRequest $request,
        FileHandlerService $fileHandlerService
    ): JsonResponse {
        $loginId = Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserId();
        
        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }

        // Ensure institute exists (parent table)
        $institute = Institute::firstOrCreate(
            ['uid' => $loginId],
            []
        );

        $facilities = RegFacilitiesCompliance::firstOrCreate(
            ['instituteUserId' => $instituteUserId],
            ['instituteId' => $institute->instituteId]
        );

        // Determine storage prefix (registration vs affiliation) based on saved application_type_id.
        $registrationTypeId = (int) (ApplicationType::where('typeName', 'New Registration')->value('applicationTypeId') ?? 1);
        $appTypeId = (int) (RegRegistrationDocuments::where('instituteUserId', $instituteUserId)->value('applicationTypeId') ?? $registrationTypeId);
        $prefix = ($appTypeId && $appTypeId !== $registrationTypeId) ? 'affiliation' : 'registration';

        $payload = $request->validated();

        // Enforce required files only if missing existing
        $requiredIfMissing = [
            'bank_statement' => 'bankStatement',
            'bank_account_certificate' => 'bankAccountCertificate',
            'budget_allocation_document' => 'budgetAllocationDocument',
        ];

        foreach ($requiredIfMissing as $inputKey => $dbField) {
            $hasExisting = !empty($facilities->{$dbField});
            if (!$hasExisting && !$request->hasFile($inputKey)) {
                return response()->json([
                    'message' => 'Validation error',
                    'errors' => [
                        $inputKey => ["The {$inputKey} field is required."],
                    ],
                ], 422);
            }
        }

        $previousBankStatement = $facilities->bankStatement;

        try {
            $folder = "{$prefix}/bank-account-financial-details";

            $bankStatementPath = $fileHandlerService->uploadFile(
                $request->file('bank_statement'),
                $folder,
                'bank-statement',
                $facilities->bankStatement ?? null
            );
            $bankAccountCertPath = $fileHandlerService->uploadFile(
                $request->file('bank_account_certificate'),
                $folder,
                'bank-account-certificate',
                $facilities->bankAccountCertificate ?? null
            );
            $budgetAllocationDocPath = $fileHandlerService->uploadFile(
                $request->file('budget_allocation_document'),
                $folder,
                'budget-allocation-document',
                $facilities->budgetAllocationDocument ?? null
            );
        } catch (\InvalidArgumentException $e) {
            Log::warning('File upload security validation failed', [
                'instituteUserId' => $instituteUserId,
                'step' => 'bank_account_financial_details',
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'File upload failed security validation.',
                'errors' => [
                    'file_upload' => [
                        'The uploaded file does not match the expected file type. Please ensure you are uploading a valid file.',
                    ],
                ],
            ], 422);
        } catch (\Exception $e) {
            Log::error('File upload error', [
                'instituteUserId' => $instituteUserId,
                'step' => 'bank_account_financial_details',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'An error occurred while uploading files. Please try again.',
                'errors' => [
                    'file_upload' => [
                        'File upload failed. Please ensure files are valid and try again.',
                    ],
                ],
            ], 500);
        }

        // Normalize date: accept d-m-Y or Y-m-d
        $accountOpeningDate = null;
        if (isset($payload['account_opening_date'])) {
            $accountOpeningDate = $this->normalizeDate($payload['account_opening_date']);
        }

        // Clean IBAN (remove spaces)
        $ibanNumber = isset($payload['iban_number']) ? preg_replace('/\s+/', '', strtoupper($payload['iban_number'])) : null;

        // Update all fields
        $facilities->update([
                    'instituteId' => $institute->instituteId,
            'bankId' => $payload['bank_id'] ?? null,
            'branchName' => $payload['branch_name'] ?? null,
            'branchCode' => $payload['branch_code'] ?? null,
            'accountTitle' => $payload['account_title'] ?? null,
            'accountNumber' => $payload['account_number'] ?? null,
            'ibanNumber' => $ibanNumber,
            'accountType' => $payload['account_type'] ?? null,
            'bankStatement' => $bankStatementPath ?? ($facilities->bankStatement ?? null),
            'bankAccountCertificate' => $bankAccountCertPath ?? ($facilities->bankAccountCertificate ?? null),
            'accountOpeningDate' => $accountOpeningDate,
            'minimumBalance' => $payload['minimum_balance'] ?? null,
            'budgetAllocationDocument' => $budgetAllocationDocPath ?? ($facilities->budgetAllocationDocument ?? null),
        ]);

        $facilities->refresh();

        $bankOcrDispatched = false;
        $bankStmtFinal = $facilities->bankStatement;
        if (!empty($bankStmtFinal)) {
            $existingBankOcr = OcrResult::where('filePath', $bankStmtFinal)
                ->where('instituteUserId', $instituteUserId)
                ->where('documentType', 'bank_statement')
                ->where('processingStatus', 'completed')
                ->exists();

            $bankStmtChanged = $previousBankStatement !== $bankStmtFinal;

            if (!$existingBankOcr || $bankStmtChanged) {
                try {
                    ProcessOcrJob::dispatch($instituteUserId, $bankStmtFinal, 'bank_statement');
                    $bankOcrDispatched = true;
                    Log::info('Bank statement OCR job dispatched after save', [
                        'instituteUserId' => $instituteUserId,
                        'file_path' => $bankStmtFinal,
                    ]);
                } catch (\Throwable $e) {
                    Log::error('Failed to dispatch bank statement OCR job', [
                        'error' => $e->getMessage(),
                        'instituteUserId' => $instituteUserId,
                        'file_path' => $bankStmtFinal,
                    ]);
                }
            }
        }

        // Keep institutes.filled_steps in sync with the actual saved data (final step).
        $filledStepsService = app(InstituteFilledStepsService::class);
        $filledStepsService->syncForUser($instituteUserId);

        // Ensure draft evaluation exists and recompute after step save
        $this->recomputeDraftEvaluationAfterStepSave((int) $loginId, 'bank_account_financial_details');

        $savedBank = [
            'bank_statement' => $facilities->bankStatement,
            'bank_account_certificate' => $facilities->bankAccountCertificate,
            'budget_allocation_document' => $facilities->budgetAllocationDocument,
        ];

        $ocrBankPayload = ($bankOcrDispatched && !empty($bankStmtFinal))
            ? ['ocr_processing_required' => true, 'files' => ['bank_statement' => $bankStmtFinal]]
            : [];

        // If some earlier steppers are missing, do NOT treat this as a final submission.
        // Return the first missing step so the UI can navigate the user to it.
        $missing = $filledStepsService->missingSteps($instituteUserId);
        if (!empty($missing)) {
            return response()->json(array_merge([
                'ok' => true,
                'message' => 'Bank details saved, but your application is not complete yet. Please complete the missing steps to submit.',
                'nextStep' => $missing[0]['key'],
                'missingSteps' => $missing,
                'redirectUrl' => null,
                'saved' => $savedBank,
            ], $ocrBankPayload));
        }

        return response()->json(array_merge([
            'ok' => true,
            'message' => 'Bank Account & Financial Details saved successfully.',
            'nextStep' => null, // This is the last step
            'redirectUrl' => \App\Filament\Resources\InstituteRegistration\Pages\ApplicationDetails::getUrl(),
            'saved' => $savedBank,
        ], $ocrBankPayload));
    }

    /**
     * Save Institute Basic Info
     *
     * @param SaveInstituteBasicInfoRequest $request
     * @return JsonResponse
     */
    public function saveInstituteBasicInfo(
        SaveInstituteBasicInfoRequest $request
    ): JsonResponse {
        $loginId = Auth::id();
        $instituteUserId = RegistrationHelper::getInstituteUserId();
        
        if (!$instituteUserId) {
            return response()->json([
                'message' => 'Institute user not found. Please complete registration.',
                'errors' => ['user' => ['Institute user profile not found.']],
            ], 422);
        }
        
        $user = Auth::user();
        if (!$user->institute) {
            return response()->json([
                'message' => 'No institute found for your account.',
                'errors' => [],
            ], 422);
        }

        $payload = $request->validated();
        
        // Map old column names to new camelCase column names for tbl_institute
        $mappedPayload = [];
        if (isset($payload['institute_name'])) {
            $mappedPayload['instituteName'] = $payload['institute_name'];
        }
        if (isset($payload['institute_address'])) {
            $mappedPayload['PostalAddress'] = $payload['institute_address'];  // tbl_institute uses PostalAddress
        }
        if (isset($payload['focal_person_name'])) {
            $mappedPayload['principalName'] = $payload['focal_person_name'];
        }
        if (isset($payload['focal_person_email'])) {
            $mappedPayload['email'] = $payload['focal_person_email'];
        }
        if (isset($payload['focal_person_mobile'])) {
            $mappedPayload['principalPhone'] = $payload['focal_person_mobile'];
        }
        if (isset($payload['principal_name'])) {
            $mappedPayload['principalName'] = $payload['principal_name'];
        }
        if (isset($payload['principal_mobile'])) {
            $mappedPayload['principalPhone'] = $payload['principal_mobile'];
        }
        // Note: head_of_institute_name and other fields may not exist in tbl_institute
        // Only update fields that exist in the new table structure
        
        // Update institute basic information
        $user->institute->update($mappedPayload);

        // Ensure draft evaluation exists and recompute after step save
        $this->recomputeDraftEvaluationAfterStepSave($loginId, 'institute_basic_info');
        
        // Return success response with mapped column names
        $freshInstitute = $user->institute->fresh();
        return response()->json([
            'ok' => true,
            'message' => 'Institute basic information updated successfully.',
            'saved' => [
                'institute_name' => $freshInstitute->instituteName ?? null,
                'institute_address' => $freshInstitute->PostalAddress ?? null,
                'focal_person_name' => $freshInstitute->principalName ?? null,
                'focal_person_email' => $freshInstitute->email ?? null,
                'principal_name' => $freshInstitute->principalName ?? null,
                'head_of_institute_name' => null,  // Not available in tbl_institute
            ],
        ]);
    }

    /**
     * Get score preview data for institute user (for submission modal)
     *
     * @return JsonResponse
     */
    public function getScorePreview(): JsonResponse
    {
        $user = Auth::user();

        if (!$user || !$user->hasRole(RegistrationRoleCode::INST_REG_INST_USER->value)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access.',
            ], 403);
        }

        try {
            /** @var InstituteEvaluationAutoCreateService $autoCreateService */
            $autoCreateService = app(InstituteEvaluationAutoCreateService::class);
            $evaluation = $autoCreateService->ensureSystemPreviewEvaluationForUser((int) $user->id);

            if (!$evaluation) {
                return response()->json([
                    'success' => false,
                    'message' => 'No active rubric found. Preview not available.',
                ]);
            }

            /** @var InstituteEvaluationScoringService $scoringService */
            $scoringService = app(InstituteEvaluationScoringService::class);

            // Keep system preview up-to-date using saved registration data.
            $scoringService->computeScores($evaluation, true);

            // Extract computed-only totals for the institute preview.
            $raw = $scoringService->computeAutoObtainedTotals($evaluation);

            /**
             * SECURITY: do not expose raw computedPayload to institute users.
             * Only expose a safe "reason" string (and keep score numeric fields).
             */
            $computedCriteriaSafe = array_map(function (array $criterion): array {
                $payload = $criterion['computedPayload'] ?? null;
                $reason = null;
                if (is_array($payload)) {
                    $reason = $payload['reason'] ?? $payload['message'] ?? null;
                }

                return [
                    'criterionId' => $criterion['criterionId'] ?? null,
                    'code' => $criterion['code'] ?? null,
                    'title' => $criterion['title'] ?? null,
                    'maxMarks' => (int) ($criterion['maxMarks'] ?? 0),
                    'scoreAwarded' => (int) ($criterion['scoreAwarded'] ?? 0),
                    'reason' => is_string($reason) ? $reason : null,
                ];
            }, $raw['computedCriteria'] ?? []);

            return response()->json([
                'success' => true,
                'autoObtainedMarks' => $raw['autoObtainedMarks'] ?? 0,
                'autoPossibleMarks' => $raw['autoPossibleMarks'] ?? 0,
                'computedCriteria' => $computedCriteriaSafe,
                'improvementHints' => [],
            ]);
        } catch (\Throwable $e) {
            Log::error('Error fetching score preview (AJAX)', [
                'user_id' => $user?->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to load score preview. Please try again.',
            ], 500);
        }
    }
}



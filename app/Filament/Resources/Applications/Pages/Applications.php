<?php

namespace App\Filament\Resources\Applications\Pages;

use App\Models\RegFacilitiesCompliance;
use App\Models\InstituteApplication;
use App\Models\DepositSlip;
use App\Models\District;
use App\Models\ClassroomDetail;
use App\Models\RegAssignedQualification;
use App\Models\Qualification;
use App\Models\Institute;
use App\Models\LabDetail;
use App\Models\RegRegistrationDocuments;
use App\Models\LabsWorkshopDetail;
use App\Models\AdministrativeStaff;
use App\Models\AffiliationFeeSetting;
use App\Models\ApplicationType;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use App\Helpers\RegistrationHelper;
use App\Services\InstituteAdminActionVisibilityService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Applications extends Page
{
    protected static ?string $title = '';

    protected static ?string $navigationLabel = 'Applications';

    protected static ?int $navigationSort = 2;

    protected static string $routePath = 'applications';
    
    protected static ?string $slug = 'applications';

    protected string $view = 'filament.resources.applications.applications';
    
    public static function getSlug(\Filament\Panel $panel = null): string
    {
        return 'applications';
    }

    public ?string $tableSearch = null;

    public ?string $feeStatus = null;

    public ?string $district = null;

    public int $tableRecordsPerPage = 10;

    public int $page = 1;

    public ?string $sortBy = null;

    public ?string $sortDirection = null;

    // Alert properties
    public $alertMessage = '';
    public $alertType = ''; // 'success' or 'error'

    // Use custom layout
    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    // Only allow Super Admin (4) to access
    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user && $user->hasRole('INST_REG_ADMIN');
    }

    public function getApplications()
    {
        // Query from tbl_institute table (parent table) using ORM relationships
        // Show only approved users (approve = 1) with user role
        // Note: otpVerified check is removed as it's already validated in Phase 1 (Users Waiting for Approval)
        $query = Institute::with(['user.roles.role', 'district', 'applications.depositSlips'])
            ->whereHas('user', function ($q) {
                $q->whereHas('instituteUser', function ($iuQuery) {
                    // Only check approve = 1 (otpVerified is redundant - already checked in Phase 1)
                    $iuQuery->where('approve', 1); // Only show approved users
                })
                  ->whereHas('roles', function ($roleQuery) {
                      // Note: roles() returns SysUserRole, need to join to SysRole via role relationship
                      $roleQuery->whereHas('role', function ($r) {
                          // Use roleCode for reliability (INST_REG_INST_USER) or roleName if it's 'user'
                          $r->where(function ($q) {
                              $q->where('roleCode', 'INST_REG_INST_USER')
                                ->orWhere('roleName', 'user')
                                ->orWhere('roleName', 'Institute User');
                          });
                      });
                  });
            })
            ->whereHas('applications', function ($q) {
                // Show applications that are not initiated
                $q->where(function ($subQ) {
                      $subQ->whereNull('isInitiatedApplication')
                           ->orWhere('isInitiatedApplication', 0);
                  });
            });

        // Search filter
        if (!empty($this->tableSearch)) {
            $search = '%' . $this->tableSearch . '%';
            $query->where(function ($q) use ($search) {
                $q->where('instituteName', 'LIKE', $search)
                    ->orWhere('instituteId', 'LIKE', $search)
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'LIKE', $search)
                                  ->orWhere('email', 'LIKE', $search);
                    })
                    ->orWhereHas('district', function ($districtQuery) use ($search) {
                        $districtQuery->where('districtName', 'LIKE', $search);
                    });
            });
        }

        // District filter - use districtId (camelCase column in tbl_institute)
        if (! empty($this->district) && (int) $this->district > 0) {
            $query->where('districtId', (int) $this->district);
        }

        // Fee status filter — same rules as the Fee Status column (steps complete + Class A/B deposit logic)
        if ($this->feeStatus === 'Paid' || $this->feeStatus === 'Not Paid') {
            $wantPaid = $this->feeStatus === 'Paid';
            $candidateIds = $query->clone()->pluck('tbl_institute.instituteId')->unique()->filter()->values();
            $matched = [];
            foreach ($candidateIds->chunk(200) as $chunk) {
                $chunkIds = $chunk->all();
                if ($chunkIds === []) {
                    continue;
                }
                $institutes = Institute::query()
                    ->with(['applications.depositSlips', 'user.roles.role', 'district'])
                    ->whereIn('instituteId', $chunkIds)
                    ->get()
                    ->keyBy('instituteId');
                foreach ($chunkIds as $id) {
                    $inst = $institutes->get($id);
                    if (! $inst) {
                        continue;
                    }
                    if ($this->resolveIsFeePaidForApplicationsList($inst) === $wantPaid) {
                        $matched[] = (int) $id;
                    }
                }
            }
            if ($matched === []) {
                $query->whereRaw('0 = 1');
            } else {
                $query->whereIn('tbl_institute.instituteId', $matched);
            }
        }

        // Status filter removed - we only show approved users (approve = 1)
        // Application status column is kept untouched in database

        // Handle sorting - use tbl_institute.createdAt (parent table)
        $orderBy = 'createdAt';
        $orderDirection = 'DESC';

        $allowedSortColumns = [
            'institute_name' => 'tbl_institute.instituteName',
            'district' => 'district_id', // Will need to join for sorting
            'phone_number' => 'tbl_institute.principalPhone',
            'email' => 'user_id', // Will need to join for sorting
        ];

        if (!empty($this->sortBy) && isset($allowedSortColumns[$this->sortBy])) {
            if ($this->sortBy === 'district') {
                // For district sorting, we need to join
                $query->join('tbl_ref_district as districts', 'tbl_institute.districtId', '=', 'districts.districtId');
                $orderBy = 'districts.districtName';
            } elseif ($this->sortBy === 'email') {
                // For email sorting, we need to join
                $query->join('login as l', 'tbl_institute.uid', '=', 'l.loginId');
                $orderBy = 'l.email';
            } else {
                $orderBy = $allowedSortColumns[$this->sortBy];
            }
            $orderDirection = (!empty($this->sortDirection) && strtoupper($this->sortDirection) === 'DESC') ? 'DESC' : 'ASC';
        }

        $query->orderBy($orderBy, $orderDirection);

        // Pagination
        $currentPage = max(1, (int) $this->page);
        $paginator = $query->paginate($this->tableRecordsPerPage, ['*'], 'page', $currentPage);

        // Transform results to match expected structure
        $paginator->getCollection()->transform(function ($institute) {
            // Get all non-initiated applications for this institute
            $nonInitiatedApplications = $institute->applications
                ->filter(function ($app) {
                    return (is_null($app->isInitiatedApplication) || $app->isInitiatedApplication == 0);
                });
            
            // If no application found in loaded relationship, query it
            if ($nonInitiatedApplications->isEmpty()) {
                $nonInitiatedApplications = $institute->applications()
                    ->where(function ($q) {
                        $q->whereNull('isInitiatedApplication')
                          ->orWhere('isInitiatedApplication', 0);
                    })
                    ->get();
            }
            
            // Get the latest non-initiated application (order by id DESC to get most recent)
            $application = $nonInitiatedApplications->sortByDesc('id')->first();
            
            // If no non-initiated application exists, skip this institute (shouldn't happen due to whereHas filter)
            if (!$application) {
                return null;
            }
            
            // Get step completion status
            $loginId = $institute->uid;
            $stepStatus = $this->getStepCompletionStatus($loginId, $institute->instituteId);

            $isFeePaid = $this->resolveIsFeePaidForApplicationsList($institute);
            
            return (object) [
                'id' => $institute->uid, // uid (loginId) for backward compatibility
                'name' => $institute->user->name ?? '',
                'email' => $institute->user->email ?? '',
                'user_status' => $institute->user->approve ?? 0, // Fixed: Changed from status to approve
                'principal_phone' => $institute->principalPhone ?? '',
                'instituteId' => $institute->instituteId,
                'institute_id' => $institute->instituteId, // Added for blade template compatibility (snake_case)
                'institute_name' => $institute->instituteName ?? '',
                'district_name' => $institute->district->districtName ?? '',
                'created_at' => $institute->createdAt,
                'application_id' => $application->id ?? null,
                'is_initiated_application' => $application->isInitiatedApplication ?? null,
                'user_id_for_steps' => $institute->uid, // loginId for steps
                'approve' => $institute->user->approve ?? 0, // Applicant Status
                'steps_completed' => $stepStatus['completed'],
                'steps_total' => $stepStatus['total'],
                'all_steps_complete' => $stepStatus['is_complete'],
                'filled_forms' => $stepStatus['completed'] . '/' . $stepStatus['total'], // Filled Forms of Application
                'is_fee_paid' => $isFeePaid, // true only when all steps complete and deposit rules satisfied; false otherwise (UI shows Not Paid)
            ];
        })->filter(); // Remove any null entries if any were filtered

        // Add query parameters to paginator
        $queryParams = array_filter([
            'tableSearch' => $this->tableSearch,
            'feeStatus' => $this->feeStatus,
            'district' => $this->district,
            'sortBy' => $this->sortBy,
            'sortDirection' => $this->sortDirection,
            'tableRecordsPerPage' => $this->tableRecordsPerPage != 10 ? $this->tableRecordsPerPage : null,
        ]);

        return $paginator->appends($queryParams);
    }

    /**
     * Fee Status column + fee filters use this (Class A/B, only when registration steps are complete).
     */
    private function resolveIsFeePaidForApplicationsList(Institute $institute): bool
    {
        $nonInitiatedApplications = $institute->applications
            ->filter(function ($app) {
                return is_null($app->isInitiatedApplication) || $app->isInitiatedApplication == 0;
            });

        if ($nonInitiatedApplications->isEmpty()) {
            $nonInitiatedApplications = $institute->applications()
                ->where(function ($q) {
                    $q->whereNull('isInitiatedApplication')
                        ->orWhere('isInitiatedApplication', 0);
                })
                ->get();
        }

        $loginId = $institute->uid;
        $instituteUserId = RegistrationHelper::getInstituteUserIdByLoginId($loginId);
        $stepStatus = $this->getStepCompletionStatus($loginId, $institute->instituteId);

        $isFeePaid = false;
        if (! $stepStatus['is_complete']) {
            return false;
        }

        $tevtaId = null;
        if ($instituteUserId) {
            $regDocs = RegRegistrationDocuments::where('instituteUserId', $instituteUserId)->first();
            if ($regDocs) {
                $tevtaId = $regDocs->tevtaId;
            }
        }

        if (! $tevtaId && $institute->tevtaId) {
            $tevtaId = $institute->tevtaId;
        }

        $isClassB = $tevtaId ? AffiliationFeeSetting::isTevtaAutoPaid($tevtaId) : false;

        $regTypeId = ApplicationType::where('typeName', 'New Registration')->value('applicationTypeId') ?? 1;
        $affTypeId = ApplicationType::where('typeName', 'Affiliation')->value('applicationTypeId') ?? 2;

        $regApp = $nonInitiatedApplications->first(function ($app) use ($regTypeId) {
            return (string) $app->applicationType === (string) $regTypeId || $app->applicationType == $regTypeId;
        });
        $affApp = $nonInitiatedApplications->first(function ($app) use ($affTypeId) {
            return (string) $app->applicationType === (string) $affTypeId || $app->applicationType == $affTypeId;
        });

        $instituteId = (int) $institute->instituteId;

        $regFeePaid = DepositSlip::where('instituteId', $instituteId)
            ->where('isFeeSubmitted', 1)
            ->whereIn('feeType', ['registration', 'combined'])
            ->when($regApp && $regApp->instApplicationId, function ($query) use ($regApp) {
                return $query->where('instApplicationId', (int) $regApp->instApplicationId);
            })
            ->exists();

        if ($isClassB) {
            $combinedFeePaid = DepositSlip::where('instituteId', $instituteId)
                ->where('isFeeSubmitted', 1)
                ->where('feeType', 'combined')
                ->when($regApp && $regApp->instApplicationId, function ($query) use ($regApp) {
                    return $query->where('instApplicationId', (int) $regApp->instApplicationId);
                })
                ->exists();

            return $regFeePaid || $combinedFeePaid;
        }

        $combinedPaidInstitute = DepositSlip::where('instituteId', $instituteId)
            ->where('isFeeSubmitted', 1)
            ->where('feeType', 'combined')
            ->exists();

        if ($combinedPaidInstitute) {
            return true;
        }

        $affFeePaid = DepositSlip::where('instituteId', $instituteId)
            ->where('isFeeSubmitted', 1)
            ->whereIn('feeType', ['affiliation', 'combined'])
            ->when($affApp && $affApp->instApplicationId, function ($query) use ($affApp) {
                return $query->where('instApplicationId', (int) $affApp->instApplicationId);
            })
            ->exists();

        return $regFeePaid && $affFeePaid;
    }

    private function getInstituteId($instituteIdOrRegComplianceId): ?int
    {
        // First, try if it's already an instituteId from tbl_institute (parent table)
        $institute = \App\Models\Institute::find($instituteIdOrRegComplianceId);
        if ($institute) {
            return $institute->instituteId;
        }
        
        // If not found, it might be reg_facilities_compliance.id - get the parent instituteId
        $regCompliance = RegFacilitiesCompliance::find($instituteIdOrRegComplianceId);
        if ($regCompliance && $regCompliance->instituteId) {
            return $regCompliance->instituteId;
        }
        
        return null;
    }

    public function getDistricts()
    {
        try {
            return District::orderBy('districtName', 'asc')->get();
        } catch (\Exception $e) {
            Log::error('Error fetching districts: ' . $e->getMessage());
            return collect();
        }
    }

    /**
     * Check completion of all 14 registration steps for an institute
     * Returns array with completed count and total steps
     * Now reads from filled_steps column in institutes table instead of checking multiple tables
     * 
     * Group mapping:
     * - Group 1 (value "1") = 6 steps (reg_registration_documents - steps 1-6)
     * - Group 2 (value "2") = 1 step (reg_admin_staff_members - step 7)
     * - Group 3 (value "3") = 1 step (reg_classroom_details - step 8)
     * - Group 4 (value "4") = 1 step (reg_labs_workshops - step 9)
     * - Group 5 (value "5") = 5 steps (reg_facilities_compliance - steps 10-14)
     */
    public function getStepCompletionStatus($userId, $instituteId): array
    {
        $totalSteps = 14;
        $completedSteps = 0;
        
        // Get institute with filledSteps column
        $institute = Institute::find($instituteId);
        
        if (!$institute) {
            return [
                'completed' => 0,
                'total' => $totalSteps,
                'is_complete' => false,
            ];
        }
        
        // Read filledSteps from tbl_institute table
        // filledSteps stores comma-separated values like "1,2,3,4,5"
        $filledSteps = $institute->filledSteps;
        
        if ($filledSteps) {
            // Parse comma-separated values (SET type returns as comma-separated string)
            $groups = explode(',', $filledSteps);
            $groups = array_map('trim', $groups); // Remove any whitespace
            
            // Calculate total steps based on which groups are completed
            // Group 1 = 6 steps
            if (in_array('1', $groups)) {
                $completedSteps += 6;
            }
            
            // Group 2 = 1 step
            if (in_array('2', $groups)) {
                $completedSteps += 1;
            }
            
            // Group 3 = 1 step
            if (in_array('3', $groups)) {
                $completedSteps += 1;
            }
            
            // Group 4 = 1 step
            if (in_array('4', $groups)) {
                $completedSteps += 1;
            }
            
            // Group 5 = 5 steps
            if (in_array('5', $groups)) {
                $completedSteps += 5;
            }
        }
        
        return [
            'completed' => $completedSteps,
            'total' => $totalSteps,
            'is_complete' => $completedSteps >= 14, // All 14 steps completed
        ];
    }

    public function initiateApplication($applicationId, $instituteId)
    {
        if (!Auth::check()) {
            session()->flash('alert_message', 'Your session has expired. Please log in again.');
            session()->flash('alert_type', 'error');
            return;
        }

        try {
            // Get institutes.id from institutes table (parent table)
            $actualInstituteId = $this->getInstituteId($instituteId);
            if (!$actualInstituteId) {
                session()->flash('alert_message', 'Institute not found.');
                session()->flash('alert_type', 'error');
                return;
            }

            // Get the institute record from tbl_institute table
            $institute = \App\Models\Institute::find($actualInstituteId);
            if (!$institute) {
                session()->flash('alert_message', 'Institute record not found.');
                session()->flash('alert_type', 'error');
                return;
            }
            
            // Check if all steps are completed (using loginId and actualInstituteId)
            $loginId = $institute->uid;
            $stepStatus = $this->getStepCompletionStatus($loginId, $actualInstituteId);
            if (!$stepStatus['is_complete']) {
                session()->flash('alert_message', "Cannot initiate application. Only {$stepStatus['completed']}/{$stepStatus['total']} registration steps are completed. Please complete all steps before initiating the application.");
                session()->flash('alert_type', 'error');
                return;
            }
            
            // Note: Fee status check is NOT required for initiation
            // Fee status is only used for UI button enabling/disabling, not for business logic
            // Initiation and reversal are independent of fee payment status
            
            // Get the application using instituteId from tbl_institute (parent table)
            $application = InstituteApplication::where('instApplicationId', $applicationId)
                ->where('instituteId', $actualInstituteId)
                ->first();

            if (!$application) {
                $this->alertType = 'error';
                $this->alertMessage = 'Active institute application not found.';
                session()->flash('alert_message', 'Active institute application not found.');
                session()->flash('alert_type', 'error');
                return;
            }

            // Check if already initiated (fast path)
            if ($application->isInitiatedApplication == 1) {
                $this->alertType = 'warning';
                $this->alertMessage = 'Application is already initiated.';
                session()->flash('alert_message', 'Application is already initiated.');
                session()->flash('alert_type', 'warning');
                return;
            }

            DB::beginTransaction();

            try {
                // Atomic transition: only one concurrent request can flip not-initiated → initiated.
                // Prevents duplicate admin emails when two requests race past the check above.
                $affected = InstituteApplication::query()
                    ->where('instApplicationId', $applicationId)
                    ->where('instituteId', $actualInstituteId)
                    ->where(function ($q) {
                        $q->whereNull('isInitiatedApplication')
                            ->orWhere('isInitiatedApplication', 0)
                            ->orWhere('isInitiatedApplication', false);
                    })
                    ->update([
                        'isInitiatedApplication' => 1,
                        'initiatedAt' => now(),
                    ]);

                DB::commit();

                if ($affected === 0) {
                    $this->alertType = 'warning';
                    $this->alertMessage = 'Application is already initiated.';
                    session()->flash('alert_message', 'Application is already initiated.');
                    session()->flash('alert_type', 'warning');
                    return;
                }

                // Verify the update was successful
                $updatedApplication = InstituteApplication::find($applicationId);
                if (!$updatedApplication || $updatedApplication->isInitiatedApplication != 1) {
                    throw new \Exception('Failed to verify application initiation update.');
                }

                // Set success message - application is initiated, not deleted
                // It will disappear from this list because it's now filtered out (is_initiated_application = 1)
                // but the record still exists in the database
                $this->alertType = 'success';
                $this->alertMessage = 'Application initiated successfully. The application record has been marked as initiated (ID: ' . $applicationId . '). It will no longer appear in this list but the record is preserved in the database.';
                
                // Also set session flash for compatibility
                session()->flash('alert_message', 'Application initiated successfully. The application record has been marked as initiated and will no longer appear in this list.');
                session()->flash('alert_type', 'success');
                
                Log::info('Application initiated successfully', [
                    'application_id' => $applicationId,
                    'instituteId' => $actualInstituteId,
                    'uid' => $institute->uid
                ]);

                // Livewire re-render updates the list (row disappears when no longer matched)
            } catch (\Exception $updateException) {
                DB::rollBack();
                throw $updateException;
            }

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error initiating application: ' . $e->getMessage());
            session()->flash('alert_message', 'Error initiating application: ' . $e->getMessage());
            session()->flash('alert_type', 'error');
        }
    }

    public function deleteApplication($instituteId)
    {
        if (!Auth::check()) {
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => 'Your session has expired. Please log in again.'
            ]);
            return;
        }

        try {
            // Get institutes.id from institutes table (parent table)
            $actualInstituteId = $this->getInstituteId($instituteId);
            if (!$actualInstituteId) {
                $this->dispatch('notify', [
                    'type' => 'error',
                    'message' => 'Institute not found.'
                ]);
                return;
            }

            // Get the institute record from tbl_institute table
            $institute = \App\Models\Institute::find($actualInstituteId);
            if (!$institute) {
                $this->dispatch('notify', [
                    'type' => 'error',
                    'message' => 'Institute record not found.'
                ]);
                return;
            }

            // Get the reg_institute_applications record using instituteId from tbl_institute (parent table)
            $instituteUserId = RegistrationHelper::getInstituteUserIdByLoginId($institute->uid);
            $application = InstituteApplication::where('instituteId', $actualInstituteId)
                ->where('instituteUserId', $instituteUserId)
                ->first();

            DB::beginTransaction();

            // IMPORTANT: Keep institute_applications record for audit/history
            // Do NOT update application.status - keep it untouched

            // Temporarily disable foreign key checks to prevent CASCADE DELETE
            // This ensures institute_applications and deposit_slips records are not deleted
            Schema::disableForeignKeyConstraints();

            // Delete from related tables that are not needed for audit

            // Get instituteUserId from institute to delete LayoutPlanBuildingApproval data from consolidated table
            if ($institute && $institute->uid) {
                $instituteUserId = RegistrationHelper::getInstituteUserIdByLoginId($institute->uid);
                if ($instituteUserId) {
                    RegRegistrationDocuments::where('instituteUserId', $instituteUserId)
                        ->whereNotNull('buildingApprovalCertificate')
                        ->update(['buildingApprovalCertificate' => null, 'approvedLayoutPlan' => null]);
                }
            }

            // Delete from child tables - all use instituteId from tbl_institute
            // Check both to be safe during transition
            ClassroomDetail::where('instituteId', $instituteId)
                ->orWhere('instituteId', $actualInstituteId)
                ->delete();

            // Remove CourseAppliedFor deletion - using institute_trades instead
            // InstituteTrade records are managed through the registration process

            LabDetail::where('instituteId', $instituteId)
                ->orWhere('instituteId', $actualInstituteId)
                ->delete();

            // Delete from reg_facilities_compliance using instituteId from tbl_institute (parent table)
            // Find reg_facilities_compliance record by instituteId (parent reference)
            $regCompliance = RegFacilitiesCompliance::where('instituteId', $actualInstituteId)->first();
            
            if ($regCompliance) {
                // Also try to delete by the passed ID if it's different (backward compatibility)
                if ($regCompliance->id != $instituteId) {
                    RegFacilitiesCompliance::where('facilitieComplianceId', $instituteId)->delete();
                }
                // Delete the record found by instituteId
                $deleted = $regCompliance->delete();

                if ($deleted === 0) {
                    throw new \Exception('Failed to delete from reg_facilities_compliance. Record exists but delete returned 0 rows.');
                }

                Log::info('Successfully deleted reg_facilities_compliance record with id: ' . $instituteId);
                
                // Verify deletion
                $stillExists = RegFacilitiesCompliance::where('facilitieComplianceId', $instituteId)->exists();
                
                if ($stillExists) {
                    throw new \Exception('Record still exists after delete operation. Foreign key constraint may be preventing deletion.');
                }
            }

            // Re-enable foreign key checks
            Schema::enableForeignKeyConstraints();

            // Note: This is a delete operation for institute data, not a rejection
            // Rejection (approve = 2) should only happen from "Users Waiting for Approval" page
            // Do NOT update approve status here - users on this page are already approved (approve = 1)

            DB::commit();

            $this->dispatch('notify', [
                'type' => 'success',
                'message' => 'Institute deleted successfully. Application record kept for audit.'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting institute: ' . $e->getMessage());
            Log::error('Error trace: ' . $e->getTraceAsString());
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => 'Error deleting institute: ' . $e->getMessage()
            ]);
        }
    }

    public function downloadApplication($instituteId)
    {
        try {
            // Get institutes.id from institutes table (parent table)
            $actualInstituteId = $this->getInstituteId($instituteId);
            if (!$actualInstituteId) {
                throw new \Exception('Institute not found');
            }

            $institute = Institute::query()->with('applications')->find($actualInstituteId);
            if (! $institute) {
                $this->alertType = 'error';
                $this->alertMessage = 'Institute not found.';

                return;
            }

            // Same Class A / Class B + reg+affiliation rules as the Applications list (not a single instApplicationId row).
            if (! app(InstituteAdminActionVisibilityService::class)->hasPaidChallan($institute)) {
                $this->alertType = 'error';
                $this->alertMessage = 'Please submit the challan before downloading the application.';

                return;
            }

            // Match the list row: latest non-initiated application (Class A often has separate reg + aff application IDs).
            $nonInitiated = $institute->applications
                ->filter(function ($app) {
                    return $app->isInitiatedApplication === null || (int) $app->isInitiatedApplication === 0;
                });
            if ($nonInitiated->isEmpty()) {
                $nonInitiated = InstituteApplication::query()
                    ->where('instituteId', $actualInstituteId)
                    ->where(function ($q) {
                        $q->whereNull('isInitiatedApplication')
                            ->orWhere('isInitiatedApplication', 0);
                    })
                    ->orderByDesc('instApplicationId')
                    ->get();
            }

            $application = $nonInitiated->sortByDesc(fn ($app) => $app->instApplicationId)->first();
            if (! $application) {
                $application = InstituteApplication::query()
                    ->where('instituteId', $actualInstituteId)
                    ->orderByDesc('instApplicationId')
                    ->first();
            }

            if (! $application) {
                $this->alertType = 'error';
                $this->alertMessage = 'No application found for this institute.';

                return;
            }

            $appKey = (int) $application->instApplicationId;

            // Representative slip for the PDF (Class A: reg and aff may be on different instApplicationId values).
            $deposit = DepositSlip::query()
                ->where('instituteId', $actualInstituteId)
                ->where('isFeeSubmitted', 1)
                ->orderByRaw("CASE feeType WHEN 'combined' THEN 0 WHEN 'registration' THEN 1 WHEN 'affiliation' THEN 2 ELSE 3 END")
                ->orderByDesc('depositId')
                ->first();

            $feeDetails = DepositSlip::query()
                ->where('instituteId', $actualInstituteId)
                ->where('isFeeSubmitted', 1)
                ->orderByDesc('depositId')
                ->get();

            if (! $deposit && $feeDetails->isNotEmpty()) {
                $deposit = $feeDetails->sortBy(function ($s) {
                    return match ($s->feeType) {
                        'combined' => 0,
                        'registration' => 1,
                        'affiliation' => 2,
                        default => 3,
                    };
                })->first();
            }

            // Fetch all required data from tbl_institute table (parent table)
            $basicInfo = \App\Models\Institute::find($actualInstituteId);

            if (!$basicInfo) {
                $this->alertType = 'error';
                $this->alertMessage = 'Basic institute information not found.';

                return;
            }

            // Fetch related data using instituteId from tbl_institute (parent table)
            $loginId = $basicInfo->uid;
            $instituteUserId = RegistrationHelper::getInstituteUserIdByLoginId($loginId);
            $buildingInfo = $instituteUserId ? RegRegistrationDocuments::where('instituteUserId', $instituteUserId)
                ->whereNotNull('buildingApprovalCertificate')
                ->first() : null;
            $classroomDetails = ClassroomDetail::where('instituteId', $instituteId)
                ->orWhere('instituteId', $actualInstituteId)
                ->get();
            // Get trades/courses - using institute_trades + trades
            // Use instituteId from tbl_institute directly (parent table)
            $correctInstituteId = $actualInstituteId;
            
            // Create a collection with similar structure to CourseAppliedFor for backward compatibility
            $courseAppliedFor = collect([]);
            if ($correctInstituteId) {
                $instituteQualifications = RegAssignedQualification::where('instituteId', $correctInstituteId)
                    ->with(['qualification.qualificationLevel'])
                    ->get();
                
                // Transform to match CourseAppliedFor structure for PDF compatibility
                $courseAppliedFor = $instituteQualifications->map(function($instituteQualification) {
                    return (object)[
                        'course_name' => $instituteQualification->qualification->qualification_title ?? $instituteQualification->qualification->getTradeNameAttribute() ?? '',
                        'duration' => $instituteQualification->qualification->nvqfLevel->duration ?? '',
                        'trade_name' => $instituteQualification->qualification->qualification_title ?? $instituteQualification->qualification->getTradeNameAttribute() ?? '',
                    ];
                });
            }
            $labDetails = LabDetail::where('instituteId', $instituteId)
                ->orWhere('instituteId', $actualInstituteId)
                ->get();
            // Legacy PDF expected reg_tool_details; tools now live under labs (tbl_tools) — keep empty for view compatibility.
            $tooldetails = collect([]);
            // Generate PDF
            $viewExists = view()->exists('filament.resources.download.pdf-application');
            
            if ($viewExists) {
                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('filament.resources.download.pdf-application', compact(
                   
                    'buildingInfo',
                    'classroomDetails',
                    'courseAppliedFor',
                    'basicInfo',
                    'labDetails',
                    'tooldetails',
                    'feeDetails',
                    'deposit',
                    'application'
                ));
            } else {
                // Fallback: create a simple PDF with basic info
                $html = '<html><body><h1>Application for ' . htmlspecialchars($basicInfo->instituteName ?? 'N/A') . '</h1>';
                $html .= '<p>Institute ID: ' . $instituteId . '</p>';
                $html .= '<p>Application ID: ' . $appKey . '</p>';
                $html .= '</body></html>';
                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html);
            }

            $pdf->setPaper('A4', 'portrait');

            $instituteName = preg_replace('/[^A-Za-z0-9\-]/', '_', $basicInfo->instituteName ?? 'application');
            $fileName = $instituteName . '_application.pdf';

            // Save PDF to temporary storage
            $tempPath = storage_path('app/public/temp/' . $fileName);
            $directory = dirname($tempPath);
            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }
            $pdf->save($tempPath);

            // Dispatch Livewire event to trigger download (Livewire v3: named params for browser listeners)
            $this->dispatch('download-application', url: asset('storage/temp/'.$fileName));
        } catch (\Exception $e) {
            Log::error('Error downloading application: ' . $e->getMessage());
            $this->alertType = 'error';
            $this->alertMessage = 'Error downloading application: '.$e->getMessage();
        }
    }

    public function mount(): void
    {
        // Initialize all URL-backed state from query parameters (avoids repeated #[Url] attribute)
        $this->tableSearch = request()->query->get('tableSearch');
        $this->feeStatus = request()->query->get('feeStatus');
        $this->district = request()->query->get('district');
        $tableRecordsPerPage = (int) request()->query->get('tableRecordsPerPage', 10);
        $this->tableRecordsPerPage = $tableRecordsPerPage > 0 ? $tableRecordsPerPage : 10;
        $urlPage = (int) request()->query->get('page', 1);
        $this->page = $urlPage > 0 ? $urlPage : 1;
        $this->sortBy = request()->query->get('sortBy');
        $this->sortDirection = request()->query->get('sortDirection');

        // Check for alert messages from session
        if (session()->has('alert_message')) {
            $this->alertMessage = session('alert_message');
            $this->alertType = session('alert_type', 'success');
            session()->forget(['alert_message', 'alert_type']);
        }

        // Also check for alertType and alertMessage (from UserApproval)
        if (session()->has('alertType') && session()->has('alertMessage')) {
            $this->alertType = session('alertType');
            $this->alertMessage = session('alertMessage');
            session()->forget(['alertType', 'alertMessage']);
        }
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    /**
     * Whether any list filter or column sort differs from defaults (for showing Reset Filters only when needed).
     */
    public function hasActiveTableFilters(): bool
    {
        if (trim((string) ($this->tableSearch ?? '')) !== '') {
            return true;
        }
        if (($this->feeStatus ?? '') !== '') {
            return true;
        }
        if (($this->district ?? '') !== '') {
            return true;
        }
        if (filled($this->sortBy)) {
            return true;
        }

        return false;
    }

    public function updatedTableSearch(): void
    {
        $this->page = 1;
    }

    public function updatedFeeStatus(): void
    {
        $this->page = 1;
    }

    public function updatedDistrict(): void
    {
        $this->page = 1;
    }

    public function updatedTableRecordsPerPage(): void
    {
        $this->page = 1;
    }

    public function updatedPage(): void
    {
        // Intentionally empty: page is bound in the view; no full redirect.
    }

    public function sortTableColumn(string $column): void
    {
        // Check if column is allowed
        $allowedSortColumns = [
            'institute_name' => 'tbl_institute.instituteName',
            'district' => 'districts.districtName',
            'phone_number' => 'tbl_institute.principalPhone',
            'email' => 'login.email',
        ];
        
        if (!isset($allowedSortColumns[$column])) {
            return;
        }
        
        if ($this->sortBy === $column) {
            // Toggle direction if same column
            $this->sortDirection = ($this->sortDirection === 'asc') ? 'desc' : 'asc';
        } else {
            // New column, default to ascending
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }
        
        $this->page = 1;
        // No redirect: let Livewire re-render so the table updates without a full page reload
    }

    public function getSortDirection(string $column): ?string
    {
        if ($this->sortBy === $column) {
            return $this->sortDirection;
        }
        return null;
    }

    public function gotoPage($page, $pageName = 'page'): void
    {
        $this->page = (int) $page;
    }

    public function previousPage($pageName = 'page'): void
    {
        if ($this->page > 1) {
            $this->page--;
        }
    }

    public function nextPage($pageName = 'page'): void
    {
        $this->page++;
    }

    public function resetFilters(): void
    {
        $this->tableSearch = '';
        $this->feeStatus = null;
        $this->district = null;
        $this->sortBy = null;
        $this->sortDirection = null;
        $this->page = 1;
        $this->dispatch('filters-reset');
    }
}



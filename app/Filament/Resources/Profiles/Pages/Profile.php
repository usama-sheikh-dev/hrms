<?php

namespace App\Filament\Resources\Profiles\Pages;

use App\Models\AssessorInfo;
use App\Models\ConvenorInfo;
use App\Models\InstituteUser;
use App\Models\Job;
use App\Models\Designation;
use App\Models\Wing;
use App\Models\Qualification;
use App\Enums\RegistrationRoleCode;
use App\Services\FileHandlerService;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Livewire\WithFileUploads;

class Profile extends Page
{
    use WithFileUploads;

    protected static ?string $title = 'Profile';

    protected static ?string $navigationLabel = 'Profile';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'profile';

    protected string $view = 'filament.resources.profiles.profile';

    // Use custom layout like Dashboard
    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    // Common fields
    public $name = '';
    public $email = '';
    public $approve = 0;
    public $profilePicture = null;
    public $existingProfilePicture = null;
    public $alertMessage = '';
    public $alertType = ''; // 'success' or 'error'
    public $institute = null;
    public $allStepsComplete = false;

    // Role flags (avoid hitting relationships from Blade)
    public bool $isConvenor = false;
    public bool $isAssessor = false;
    public bool $hasConvenorInfo = false;
    public bool $hasAssessorInfo = false;

    /** Display label for user type(s), e.g. "Admin", "Institute User", "Convenor", "Assessor" */
    public string $userTypeDisplay = '';

    // Cached select options (avoid duplicate queries on rerenders)
    public array $jobOptions = [];
    public array $designationOptions = [];
    public array $wingOptions = [];
    public array $tradeOptions = [];

    // About tab display values (avoid lazy-loading queries in Blade)
    public ?string $aboutJobTypeName = null;
    public ?string $aboutDesignationName = null;
    public ?string $aboutWingDisplay = null;
    public ?string $aboutTradeExpert1Name = null;
    public ?string $aboutTradeExpert2Name = null;

    // Convenor-specific fields
    public $phone = '';
    public $job_type_id = null;
    public $designation_id = null;
    public $wing_id = null;
    public $e_signature = null;
    public $existing_signature = null;

    // Assessor-specific fields
    public $assessor_name = '';
    public $assessor_cnic = '';
    public $assessor_mobile = '';
    public $assessorFatherName = '';
    public $assessor_dob = null;
    public $gender = '';
    public $permanent_address = '';
    public $present_address = '';
    public $assessorDesignation = '';
    public ?int $experience_duration = null;
    public $trade_expert1 = null;
    public $trade_expert2 = null;
    public $experience = '';
    public $assessor_qualification = '';
    public $professional_qualification = '';
    public $relevant_qualification = '';
    public $degree_picture = null;
    public $certification_picture = null;
    public $existing_degree_picture = null;
    public $existing_certification_picture = null;
    public $assessor_bank_name = '';
    public $assessor_account_no = '';
    public $assessor_account_title = '';
    
    /**
     * Get the approval status as a boolean
     */
    public function getIsApprovedProperty(): bool
    {
        return $this->approve == 1;
    }

    /**
     * Get human-readable user type(s) for profile display (e.g. "Admin", "Institute User", "Convenor", "Assessor").
     */
    protected function getDisplayUserTypes($user): string
    {
        if (!$user || !method_exists($user, 'getRoles')) {
            return 'N/A';
        }
        $roleCodes = $user->getRoles()->pluck('roleCode')->filter()->toArray();
        $labels = [];
        $map = [
            RegistrationRoleCode::INST_REG_ADMIN->value => 'Admin',
            RegistrationRoleCode::INST_REG_INST_USER->value => 'Institute User',
            RegistrationRoleCode::INST_REG_CONVENOR->value => 'Convenor',
            RegistrationRoleCode::INST_REG_ASSESSOR->value => 'Assessor',
        ];
        foreach ($roleCodes as $code) {
            $code = is_string($code) ? $code : ($code->value ?? (string) $code);
            $labels[] = $map[$code] ?? str_replace('_', ' ', $code);
        }
        return $labels !== [] ? implode(', ', array_unique($labels)) : 'N/A';
    }

    public function mount(): void
    {
        // Get user - reuse Auth::user() to avoid duplicate query
        // The user is already loaded by EloquentUserProvider
        $user = Auth::user();

        $this->isConvenor = $user->hasRole('convenor');
        $this->isAssessor = $user->hasRole('assessor');

        // Preload relations needed for display in Blade (prevents lazy-loading queries)
        $relations = ['institute'];
        if ($this->isConvenor) {
            $relations = array_merge($relations, [
                'convenorInfo.jobType',
                'convenorInfo.designation',
                'convenorInfo.wing',
            ]);
        }
        if ($this->isAssessor) {
            $relations = array_merge($relations, [
                'assessorInfo',
                'assessorInfo.tradeExpertOne',
                'assessorInfo.tradeExpertTwo',
            ]);
        }
        $user->loadMissing($relations);
        
        $this->name = $user->name ?? '';
        $this->email = $user->email ?? '';
        
        // Get approve value - ensure it's cast to integer
        // The User model casts approve to integer, but we'll be explicit
        $approveRaw = $user->approve;
        $this->approve = is_numeric($approveRaw) ? (int)$approveRaw : 0;
        
        $this->existingProfilePicture = $user->profile_picture ?? null;
        
        // Load institute data for display
        $this->institute = $user->institute;
        
        // User type(s) for profile display (Admin, Institute User, Convenor, Assessor)
        $this->userTypeDisplay = $this->getDisplayUserTypes($user);
        
        // Cache dropdown options once (Livewire may call option getters multiple times)
        if ($this->isConvenor) {
            $this->jobOptions = Job::query()
                ->select(['jodId', 'jobName'])
                ->orderBy('jobName')
                ->get()
                ->map(fn (Job $job) => ['id' => $job->jodId, 'name' => $job->jobName])
                ->toArray();

            $this->designationOptions = Designation::query()
                ->select(['id', 'designationName'])
                ->orderBy('designationName')
                ->get()
                ->map(fn (Designation $designation) => ['id' => $designation->id, 'name' => $designation->designationName])
                ->toArray();

            $this->wingOptions = Wing::query()
                ->select(['wingId', 'wingName', 'departmentName'])
                ->orderBy('wingName')
                ->get()
                ->map(fn (Wing $wing) => ['id' => $wing->wingId, 'name' => trim(($wing->wingName ?? '') . ' - ' . ($wing->departmentName ?? ''), ' -')])
                ->toArray();
        }

        if ($this->isAssessor) {
            $this->tradeOptions = Qualification::query()
                ->select(['qualificationId', 'qualification_title'])
                ->orderBy('qualification_title')
                ->get()
                ->map(fn (Qualification $qualification) => ['id' => $qualification->qualificationId, 'name' => $qualification->qualification_title ?? $qualification->getTradeNameAttribute()])
                ->toArray();
        }

        // Load role-specific fields
        if ($this->isConvenor) {
            $this->hasConvenorInfo = (bool) $user->convenorInfo;
            if ($this->hasConvenorInfo) {
                $this->loadConvenorFields($user);
            }
        } elseif ($this->isAssessor) {
            $this->hasAssessorInfo = (bool) $user->assessorInfo;
            if ($this->hasAssessorInfo) {
                $this->loadAssessorFields($user);
            } else {
                // Initialize with user name if no assessor info exists yet
                $this->assessor_name = $user->name;
            }
        }
    }

    protected function loadConvenorFields($user): void
    {
        $info = $user->convenorInfo;
        $this->phone = $info->convenerPhone ?? '';
        $this->job_type_id = $info->jobTypeId ?? null;
        $this->designation_id = $info->designationId ?? null;
        $this->wing_id = $info->wingId ?? null;
        $this->existing_signature = $info->ESignature ?? null;

        // About tab display (no extra queries; relations are eager-loaded in mount/update)
        $this->aboutJobTypeName = $info->jobType?->jobName;
        $this->aboutDesignationName = $info->designation?->designationName;
        $this->aboutWingDisplay = $info->wing
            ? trim(($info->wing->wingName ?? '') . ($info->wing->departmentName ? ' - ' . $info->wing->departmentName : ''))
            : null;
    }

    protected function loadAssessorFields($user): void
    {
        $info = $user->assessorInfo;
        $this->assessor_name = $info->assessor_name ?? $user->name;
        $this->assessor_cnic = $info->assessor_cnic ?? '';
        $this->assessor_mobile = $info->assessor_mobile ?? '';
        $this->assessorFatherName = $info->assessorFatherName ?? '';
        $this->assessor_dob = $info->assessor_dob ? $info->assessor_dob->format('Y-m-d') : null;
        $this->gender = $info->gender ?? '';
        $this->permanent_address = $info->permanent_address ?? '';
        $this->present_address = $info->present_address ?? '';
        $this->assessorDesignation = $info->assessorDesignation ?? '';
        $this->experience_duration = $info->experience_duration ?? null;
        $this->trade_expert1 = $info->trade_expert1 ?? null;
        $this->trade_expert2 = $info->trade_expert2 ?? null;
        $this->experience = $info->experience ?? '';
        $this->assessor_qualification = $info->assessor_qualification ?? '';
        $this->professional_qualification = $info->professional_qualification ?? '';
        $this->relevant_qualification = $info->relevant_qualification ?? '';
        $this->existing_degree_picture = $info->degree_picture ?? null;
        $this->existing_certification_picture = $info->certification_picture ?? null;
        $this->assessor_bank_name = $info->assessor_bank_name ?? '';
        $this->assessor_account_no = $info->assessor_account_no ?? '';
        $this->assessor_account_title = $info->assessor_account_title ?? '';

        // About tab display values (relations eager-loaded in mount/update)
        $this->aboutTradeExpert1Name = $info->qualificationExpertOne?->qualification_title ?? $info->qualificationExpertOne?->getTradeNameAttribute();
        $this->aboutTradeExpert2Name = $info->qualificationExpertTwo?->qualification_title ?? $info->qualificationExpertTwo?->getTradeNameAttribute();

    }

    public function getProfilePictureUrl($path)
    {
        if (!$path) {
            return null;
        }
        return asset('storage/' . $path);
    }

    /**
     * Validation rules for profile form (role-based). Used by updateProfile and validateOnly in updated* hooks.
     */
    protected function getValidationRules(): array
    {
        $user = Auth::user();
        $isConvenor = $user->hasRole('convenor');
        $isAssessor = $user->hasRole('assessor');

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:login,email,' . $user->loginId . ',loginId'],
            'profilePicture' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if ($isConvenor) {
            $rules = array_merge($rules, [
                'phone' => ['required', 'string', 'max:20'],
                'job_type_id' => ['required', 'exists:tbl_ref_jobs,jodId'],
                'designation_id' => ['required', 'exists:reg_designations,id'],
                'wing_id' => ['required', 'exists:navttc_wings,wingId'],
                'e_signature' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            ]);
        }

        if ($isAssessor) {
            $rules = array_merge($rules, [
                'assessor_name' => ['required', 'string', 'max:255'],
                'assessor_cnic' => ['required', 'string', 'regex:/^\d{5}-\d{7}-\d{1}$/', 'max:15'],
                'assessor_mobile' => [
                    'required',
                    'string',
                    'max:20',
                    function (string $attribute, mixed $value, \Closure $fail): void {
                        $trimmed = trim((string) $value);
                        $digits = preg_replace('/\D+/', '', $trimmed) ?: '';
                        $len = strlen($digits);
                        if ($len === 12 && str_starts_with($digits, '92')) {
                            return;
                        }
                        if ($len === 11 && str_starts_with($digits, '03')) {
                            return;
                        }
                        if ($len === 10 && str_starts_with($digits, '3')) {
                            return;
                        }
                        $fail(__('The mobile number must be a valid Pakistan mobile (11 digits e.g. 03001234567 or 0300-1234567).'));
                    },
                ],
                'assessorFatherName' => ['nullable', 'string', 'max:255'],
                'assessor_dob' => ['required', 'date'],
                'gender' => ['required', 'string', 'in:male,female,other'],
                'permanent_address' => ['required', 'string', 'max:500'],
                'present_address' => ['required', 'string', 'max:500'],
                'assessorDesignation' => ['nullable', 'string', 'max:255'],
                'experience_duration' => ['nullable', 'integer', 'min:0', 'max:100'],
                'trade_expert1' => ['nullable', 'integer', 'exists:tbl_qualification_registration,qualificationId'],
                'trade_expert2' => ['nullable', 'integer', 'exists:tbl_qualification_registration,qualificationId'],
                'experience' => ['nullable', 'string', 'max:500'],
                'assessor_qualification' => ['required', 'string', 'max:255'],
                'professional_qualification' => ['nullable', 'string', 'max:255'],
                'relevant_qualification' => ['nullable', 'string', 'max:255'],
                'degree_picture' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
                'certification_picture' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
                'assessor_bank_name' => ['nullable', 'string', 'max:255'],
                'assessor_account_no' => ['nullable', 'string', 'max:50'],
                'assessor_account_title' => ['nullable', 'string', 'max:255'],
            ]);
        }

        return $rules;
    }

    protected function prepareAssessorFieldsForValidation(): void
    {
        if ($this->experience_duration === '' || $this->experience_duration === null) {
            $this->experience_duration = null;
        } else {
            $this->experience_duration = is_numeric($this->experience_duration) ? (int) $this->experience_duration : null;
        }
        foreach (['trade_expert1', 'trade_expert2'] as $field) {
            $value = $this->{$field};
            if ($value === '' || $value === null) {
                $this->{$field} = null;
                continue;
            }
            $this->{$field} = is_numeric($value) ? (int) $value : null;
        }
        $this->assessor_mobile = is_string($this->assessor_mobile) ? trim($this->assessor_mobile) : $this->assessor_mobile;
    }

    public function updateProfile()
    {
        DB::beginTransaction();
        try {
            $user = Auth::user();
            $isConvenor = $user->hasRole('convenor');
            $isAssessor = $user->hasRole('assessor');

            if ($isAssessor) {
                $this->prepareAssessorFieldsForValidation();
            }

            $validationRules = $this->getValidationRules();
            $validated = $this->validate($validationRules);

            // IMPORTANT:
            // User model maps `name` -> login.`Name` (capital N) via mutator, and
            // login table uses camelCase `emailVerifiedAt`. Avoid mass-assignment here.
            $user->name = $validated['name'];

            // If email changed, reset email verification
            if ($user->email !== $validated['email']) {
                $user->email = $validated['email'];
                $user->emailVerifiedAt = null;
            }

            // Handle profile picture upload (path is stored in tbl_institute_users.profilePicture)
            if ($this->profilePicture) {
                // Delete old profile picture if exists
                if ($user->profile_picture && Storage::disk('public')->exists($user->profile_picture)) {
                    Storage::disk('public')->delete($user->profile_picture);
                }

                // Store new profile picture
                $path = $this->profilePicture->store('profile-pictures/' . $user->id, 'public');
                
                // Verify the file was stored
                if (!Storage::disk('public')->exists($path)) {
                    throw new \Exception('Profile picture was not saved correctly. Please try again.');
                }

                // Persist path to tbl_institute_users.profilePicture (User->profile_picture reads from there)
                InstituteUser::updateOrCreate(
                    ['uid' => $user->loginId],
                    [
                        'profilePicture' => $path,
                        'name' => $user->name,
                        'email' => $user->email,
                    ]
                );
            }

            // Update user (login table: Name, email, etc. — not profile_picture)
            $origName = $user->getOriginal('Name');
            $origEmail = $user->getOriginal('email');
            $updated = $user->save();
            
            if (!$updated) {
                throw new \Exception('Failed to update user profile. Please try again.');
            }

            // Handle Convenor-specific data
            if ($isConvenor) {
                $fileHandlerService = app(FileHandlerService::class);
                $signaturePath = $this->existing_signature;
                
                if ($this->e_signature) {
                    $signaturePath = $fileHandlerService->uploadFile(
                        $this->e_signature,
                        'convenor-signatures',
                        null,
                        $this->existing_signature
                    );
                }

                ConvenorInfo::updateOrCreate(
                    ['uid' => $user->loginId],
                    [
                        'convenerName' => $validated['name'],
                        'convenerPhone' => $validated['phone'],
                        'jobTypeId' => $validated['job_type_id'],
                        'designationId' => $validated['designation_id'],
                        'wingId' => $validated['wing_id'],
                        'ESignature' => $signaturePath,
                    ]
                );

                $this->existing_signature = $signaturePath;
                $this->e_signature = null;
            }

            // Handle Assessor-specific data
            if ($isAssessor) {
                $fileHandlerService = app(FileHandlerService::class);

                $normalizedAssessorMobile = $this->normalizePkMobile($validated['assessor_mobile'] ?? null);
                
                $degreePath = $this->existing_degree_picture;
                if ($this->degree_picture) {
                    $degreePath = $fileHandlerService->uploadFile(
                        $this->degree_picture,
                        'assessor-documents',
                        'degree',
                        $this->existing_degree_picture
                    );
                }

                $certificationPath = $this->existing_certification_picture;
                if ($this->certification_picture) {
                    $certificationPath = $fileHandlerService->uploadFile(
                        $this->certification_picture,
                        'assessor-documents',
                        'certification',
                        $this->existing_certification_picture
                    );
                }

                $assessorInfo = AssessorInfo::updateOrCreate(
                    ['uid' => $user->loginId],
                    [
                        'assessor_name' => $validated['assessor_name'],
                        'assessor_cnic' => $validated['assessor_cnic'],
                        // Store normalized mobile (no formatting characters)
                        'assessor_mobile' => $normalizedAssessorMobile,
                        'assessorFatherName' => $validated['assessorFatherName'] ?? null,
                        'assessor_dob' => $validated['assessor_dob'],
                        'gender' => $validated['gender'],
                        'permanent_address' => $validated['permanent_address'],
                        'present_address' => $validated['present_address'],
                        'assessorDesignation' => $validated['assessorDesignation'] ?? null,
                        'experience_duration' => $this->experience_duration,
                        'trade_expert1' => $validated['trade_expert1'] ?? null,
                        'trade_expert2' => $validated['trade_expert2'] ?? null,
                        'experience' => $validated['experience'] ?? null,
                        'assessor_qualification' => $validated['assessor_qualification'],
                        'professional_qualification' => $validated['professional_qualification'] ?? null,
                        'relevant_qualification' => $validated['relevant_qualification'] ?? null,
                        'degree_picture' => $degreePath,
                        'certification_picture' => $certificationPath,
                        'assessor_bank_name' => $validated['assessor_bank_name'] ?? null,
                        'assessor_account_no' => $validated['assessor_account_no'] ?? null,
                        'assessor_account_title' => $validated['assessor_account_title'] ?? null,
                    ]
                );

                $this->existing_degree_picture = $degreePath;
                $this->existing_certification_picture = $certificationPath;
                $this->degree_picture = null;
                $this->certification_picture = null;
            }
            
            DB::commit();
            
            // Get fresh instance from database and reload assessorInfo relationship
            $user = $user->fresh();
            
            // For assessors, explicitly reload the assessorInfo relationship to ensure it's available
            if ($isAssessor) {
                $user->load('assessorInfo');
            }
            
            // Eager-load relations used for display to prevent lazy-loading queries in Blade
            $relations = ['institute'];
            if ($isConvenor) {
                $relations = array_merge($relations, [
                    'convenorInfo.jobType',
                    'convenorInfo.designation',
                    'convenorInfo.wing',
                ]);
            }
            if ($isAssessor) {
                $relations = array_merge($relations, [
                    'assessorInfo.tradeExpertOne',
                    'assessorInfo.tradeExpertTwo',
                ]);
            }
            $user->loadMissing($relations);

            // Update Auth user to ensure session has latest data
            Auth::setUser($user);

            // Update component properties with fresh data
            $this->name = $user->name ?? '';
            $this->email = $user->email ?? '';
            $this->approve = (int)($user->approve ?? 0);
            $this->existingProfilePicture = $user->profile_picture;
            $this->profilePicture = null;
            
            // Reload role-specific fields
            if ($isConvenor && $user->convenorInfo) {
                $this->loadConvenorFields($user);
            } elseif ($isAssessor && $user->assessorInfo) {
                $this->loadAssessorFields($user);
            }
            
            // Force Livewire to update the view
            $this->dispatch('$refresh');

            $this->alertType = 'success';
            $this->alertMessage = 'Profile updated successfully!';
            
            // Dispatch event to refresh header/profile picture
            $profilePictureUrl = null;
            if (!empty($this->existingProfilePicture)) {
                // Cache-bust so browsers immediately show the latest uploaded image
                $profilePictureUrl = asset('storage/' . $this->existingProfilePicture) . '?v=' . time();
            }
            $this->dispatch('profile-updated', profilePictureUrl: $profilePictureUrl, name: $user->name, email: $user->email);
            
            // Clear alert after 5 seconds
            $this->dispatch('alert-timeout');
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            $this->alertType = 'error';
            // Get first validation error message
            $errors = $e->errors();
            $this->alertMessage = !empty($errors) ? reset($errors)[0] : 'Validation failed. Please check your input.';
            $this->dispatch('alert-timeout');
        } catch (\Exception $e) {
            DB::rollBack();
            $this->alertType = 'error';
            $this->alertMessage = 'An error occurred while updating your profile: ' . $e->getMessage();
            $this->dispatch('alert-timeout');
        }
    }

    public function removeProfilePicture()
    {
        try {
            $user = Auth::user();
            
            // Delete file from storage
            if ($user->profile_picture && Storage::disk('public')->exists($user->profile_picture)) {
                Storage::disk('public')->delete($user->profile_picture);
            }

            // Remove path from tbl_institute_users.profilePicture (User->profile_picture reads from there)
            $instituteUser = $user->instituteUser;
            if ($instituteUser) {
                $instituteUser->update(['profilePicture' => null]);
            }

            // Refresh user data so profile_picture accessor returns null
            $user->refresh();
            $user->load('instituteUser');
            Auth::setUser($user);

            $this->existingProfilePicture = null;
            $this->profilePicture = null;

            $this->alertType = 'success';
            $this->alertMessage = 'Profile picture removed successfully!';
            
            // Dispatch event to refresh header/profile picture
            $this->dispatch('profile-updated', profilePictureUrl: null, name: $user->name, email: $user->email);
            
            $this->dispatch('alert-timeout');
        } catch (\Exception $e) {
            $this->alertType = 'error';
            $this->alertMessage = 'An error occurred while removing profile picture.';
            $this->dispatch('alert-timeout');
        }
    }

    public function closeAlert()
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    public static function canAccess(): bool
    {
        return Auth::check();
    }

    public static function getLabel(): string
    {
        return static::$navigationLabel ?? static::$title ?? 'Profile';
    }

    // Hide from navigation since it's accessible via user menu
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    // Convenor helper methods
    public function getJobs(): array
    {
        return $this->jobOptions;
    }

    public function getWings(): array
    {
        return $this->wingOptions;
    }

    public function getDesignations(): array
    {
        return $this->designationOptions;
    }


    public function updatedExperienceDuration($value): void
    {
        if ($value === '' || $value === null) {
            $this->experience_duration = null;
        } else {
            $this->experience_duration = is_numeric($value) ? (int) $value : null;
        }
        if ($this->isAssessor) {
            $rules = $this->getValidationRules();
            if (isset($rules['experience_duration'])) {
                $this->validateOnly('experience_duration', ['experience_duration' => $rules['experience_duration']]);
            }
        }
    }

    public function updatedName(): void
    {
        $rules = $this->getValidationRules();
        if (isset($rules['name'])) {
            $this->validateOnly('name', ['name' => $rules['name']]);
        }
    }

    public function updatedEmail(): void
    {
        $rules = $this->getValidationRules();
        if (isset($rules['email'])) {
            $this->validateOnly('email', ['email' => $rules['email']]);
        }
    }

    public function updatedPhone(): void
    {
        if (!$this->isConvenor) {
            return;
        }
        $rules = $this->getValidationRules();
        if (isset($rules['phone'])) {
            $this->validateOnly('phone', ['phone' => $rules['phone']]);
        }
    }

    public function updatedJobTypeId(): void
    {
        if (!$this->isConvenor) {
            return;
        }
        $rules = $this->getValidationRules();
        if (isset($rules['job_type_id'])) {
            $this->validateOnly('job_type_id', ['job_type_id' => $rules['job_type_id']]);
        }
    }

    public function updatedDesignationId(): void
    {
        if (!$this->isConvenor) {
            return;
        }
        $rules = $this->getValidationRules();
        if (isset($rules['designation_id'])) {
            $this->validateOnly('designation_id', ['designation_id' => $rules['designation_id']]);
        }
    }

    public function updatedWingId(): void
    {
        if (!$this->isConvenor) {
            return;
        }
        $rules = $this->getValidationRules();
        if (isset($rules['wing_id'])) {
            $this->validateOnly('wing_id', ['wing_id' => $rules['wing_id']]);
        }
    }

    public function updatedAssessorName(): void
    {
        if (!$this->isAssessor) {
            return;
        }
        $rules = $this->getValidationRules();
        if (isset($rules['assessor_name'])) {
            $this->validateOnly('assessor_name', ['assessor_name' => $rules['assessor_name']]);
        }
    }

    public function updatedAssessorCnic(): void
    {
        if (!$this->isAssessor) {
            return;
        }
        $rules = $this->getValidationRules();
        if (isset($rules['assessor_cnic'])) {
            $this->validateOnly('assessor_cnic', ['assessor_cnic' => $rules['assessor_cnic']]);
        }
    }

    public function updatedAssessorMobile(): void
    {
        if (!$this->isAssessor) {
            return;
        }
        $this->assessor_mobile = is_string($this->assessor_mobile) ? trim($this->assessor_mobile) : $this->assessor_mobile;
        $rules = $this->getValidationRules();
        if (isset($rules['assessor_mobile'])) {
            $this->validateOnly('assessor_mobile', ['assessor_mobile' => $rules['assessor_mobile']]);
        }
    }

    public function updatedAssessorDob(): void
    {
        if (!$this->isAssessor) {
            return;
        }
        $rules = $this->getValidationRules();
        if (isset($rules['assessor_dob'])) {
            $this->validateOnly('assessor_dob', ['assessor_dob' => $rules['assessor_dob']]);
        }
    }

    public function updatedGender(): void
    {
        if (!$this->isAssessor) {
            return;
        }
        $rules = $this->getValidationRules();
        if (isset($rules['gender'])) {
            $this->validateOnly('gender', ['gender' => $rules['gender']]);
        }
    }

    public function updatedPermanentAddress(): void
    {
        if (!$this->isAssessor) {
            return;
        }
        $rules = $this->getValidationRules();
        if (isset($rules['permanent_address'])) {
            $this->validateOnly('permanent_address', ['permanent_address' => $rules['permanent_address']]);
        }
    }

    public function updatedPresentAddress(): void
    {
        if (!$this->isAssessor) {
            return;
        }
        $rules = $this->getValidationRules();
        if (isset($rules['present_address'])) {
            $this->validateOnly('present_address', ['present_address' => $rules['present_address']]);
        }
    }

    public function updatedAssessorQualification(): void
    {
        if (!$this->isAssessor) {
            return;
        }
        $rules = $this->getValidationRules();
        if (isset($rules['assessor_qualification'])) {
            $this->validateOnly('assessor_qualification', ['assessor_qualification' => $rules['assessor_qualification']]);
        }
    }

    public function updatedTradeExpert1($value): void
    {
        if (!$this->isAssessor) {
            return;
        }
        if ($value === '' || $value === null) {
            $this->trade_expert1 = null;
        } else {
            $this->trade_expert1 = is_numeric($value) ? (int) $value : null;
        }
        $rules = $this->getValidationRules();
        if (isset($rules['trade_expert1'])) {
            $this->validateOnly('trade_expert1', ['trade_expert1' => $rules['trade_expert1']]);
        }
    }

    public function updatedTradeExpert2($value): void
    {
        if (!$this->isAssessor) {
            return;
        }
        if ($value === '' || $value === null) {
            $this->trade_expert2 = null;
        } else {
            $this->trade_expert2 = is_numeric($value) ? (int) $value : null;
        }
        $rules = $this->getValidationRules();
        if (isset($rules['trade_expert2'])) {
            $this->validateOnly('trade_expert2', ['trade_expert2' => $rules['trade_expert2']]);
        }
    }

    public function updatedProfilePicture(): void
    {
        $rules = $this->getValidationRules();
        if (isset($rules['profilePicture'])) {
            $this->validateOnly('profilePicture', ['profilePicture' => $rules['profilePicture']]);
        }
    }

    protected function normalizePkMobile(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', (string) $value) ?? '';
        if ($digits === '') {
            return null;
        }

        // +92XXXXXXXXXX
        if (str_starts_with($digits, '92') && strlen($digits) === 12) {
            return '+92' . substr($digits, 2);
        }

        // 03XXXXXXXXX (Pakistan mobile)
        if (str_starts_with($digits, '03') && strlen($digits) === 11) {
            return $digits;
        }

        // Sometimes user enters 3XXXXXXXXX (10 digits) -> normalize to 03XXXXXXXXX
        if (str_starts_with($digits, '3') && strlen($digits) === 10) {
            return '0' . $digits;
        }

        // Fallback: store digits as-is
        return $digits;
    }

    public function getTrades(): array
    {
        return $this->tradeOptions;
    }

    public function getGenderOptions(): array
    {
        return [
            ['id' => 'male', 'name' => 'Male'],
            ['id' => 'female', 'name' => 'Female'],
            ['id' => 'other', 'name' => 'Other'],
        ];
    }

    // Save Convenor profile
    public function saveConvenorProfile(): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'job_type_id' => ['required', 'exists:tbl_ref_jobs,jodId'],
            'designation_id' => ['required', 'exists:reg_designations,id'],
            'wing_id' => ['required', 'exists:navttc_wings,wingId'],
            'e_signature' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);

        DB::beginTransaction();
        try {
            $user = Auth::user();

            // Update user name
            $user->update(['name' => $this->name]);

            // Handle signature upload
            $signaturePath = $this->existing_signature;
            if ($this->e_signature) {
                $fileHandlerService = app(FileHandlerService::class);
                $signaturePath = $fileHandlerService->uploadFile(
                    $this->e_signature,
                    'convenor-signatures',
                    null,
                    $this->existing_signature
                );
            }

            // Update or create convenor info
            ConvenorInfo::updateOrCreate(
                ['uid' => $user->loginId],
                [
                    'convenerName' => $this->name,
                    'convenerPhone' => $this->phone,
                    'jobTypeId' => $this->job_type_id,
                    'designationId' => $this->designation_id,
                    'wingId' => $this->wing_id,
                    'ESignature' => $signaturePath,
                ]
            );

            DB::commit();
            
            $this->existing_signature = $signaturePath;
            $this->e_signature = null;
            $this->alertType = 'success';
            $this->alertMessage = 'Profile updated successfully.';
            $this->dispatch('alert-timeout');
        } catch (\Exception $e) {
            DB::rollBack();
            $this->alertType = 'error';
            $this->alertMessage = 'Error updating profile: ' . $e->getMessage();
            $this->dispatch('alert-timeout');
        }
    }

    // Save Assessor profile
    public function saveAssessorProfile(): void
    {
        // Pre-process experience_duration
        if ($this->experience_duration === '' || $this->experience_duration === null) {
            $this->experience_duration = null;
        } else {
            $this->experience_duration = is_numeric($this->experience_duration) ? (int) $this->experience_duration : null;
        }

        $this->assessor_mobile = is_string($this->assessor_mobile) ? trim($this->assessor_mobile) : $this->assessor_mobile;

        $this->validate([
            'assessor_name' => ['required', 'string', 'max:255'],
            'assessor_cnic' => ['required', 'string', 'regex:/^\d{5}-\d{7}-\d{1}$/', 'max:15'],
            'assessor_mobile' => [
                'required',
                'string',
                'max:20',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $trimmed = trim((string) $value);
                    $digits = preg_replace('/\D+/', '', $trimmed) ?: '';
                    $len = strlen($digits);
                    if ($len === 12 && str_starts_with($digits, '92')) {
                        return;
                    }
                    if ($len === 11 && str_starts_with($digits, '03')) {
                        return;
                    }
                    if ($len === 10 && str_starts_with($digits, '3')) {
                        return;
                    }
                    $fail(__('The mobile number must be a valid Pakistan mobile (11 digits e.g. 03001234567 or 0300-1234567).'));
                },
            ],
            'assessorFatherName' => ['nullable', 'string', 'max:255'],
            'assessor_dob' => ['required', 'date'],
            'gender' => ['required', 'string', 'in:male,female,other'],
            'permanent_address' => ['required', 'string', 'max:500'],
            'present_address' => ['required', 'string', 'max:500'],
            'assessorDesignation' => ['nullable', 'string', 'max:255'],
            'experience_duration' => ['nullable', 'integer', 'min:0', 'max:100'],
            'trade_expert1' => ['nullable', 'integer', 'exists:trades,id'],
            'trade_expert2' => ['nullable', 'integer', 'exists:trades,id'],
            'experience' => ['nullable', 'string', 'max:500'],
            'assessor_qualification' => ['required', 'string', 'max:255'],
            'professional_qualification' => ['nullable', 'string', 'max:255'],
            'relevant_qualification' => ['nullable', 'string', 'max:255'],
            'degree_picture' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'certification_picture' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'assessor_bank_name' => ['nullable', 'string', 'max:255'],
            'assessor_account_no' => ['nullable', 'string', 'max:50'],
            'assessor_account_title' => ['nullable', 'string', 'max:255'],
        ]);

        DB::beginTransaction();
        try {
            $user = Auth::user();

            // Update user name
            $user->update(['name' => $this->assessor_name]);

            // Handle file uploads
            $fileHandlerService = app(FileHandlerService::class);
            
            $degreePath = $this->existing_degree_picture;
            if ($this->degree_picture) {
                $degreePath = $fileHandlerService->uploadFile(
                    $this->degree_picture,
                    'assessor-documents',
                    'degree',
                    $this->existing_degree_picture
                );
            }

            $certificationPath = $this->existing_certification_picture;
            if ($this->certification_picture) {
                $certificationPath = $fileHandlerService->uploadFile(
                    $this->certification_picture,
                    'assessor-documents',
                    'certification',
                    $this->existing_certification_picture
                );
            }

            // Update or create assessor info
            AssessorInfo::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'assessor_name' => $this->assessor_name,
                    'assessor_cnic' => $this->assessor_cnic,
                    'assessor_mobile' => $this->normalizePkMobile($this->assessor_mobile),
                    'assessorFatherName' => $this->assessorFatherName ?? null,
                    'assessor_dob' => $this->assessor_dob,
                    'gender' => $this->gender,
                    'permanent_address' => $this->permanent_address,
                    'present_address' => $this->present_address,
                    'assessorDesignation' => $this->assessorDesignation,
                    'experience_duration' => $this->experience_duration,
                    'trade_expert1' => $this->trade_expert1,
                    'trade_expert2' => $this->trade_expert2,
                    'experience' => $this->experience,
                    'assessor_qualification' => $this->assessor_qualification,
                    'professional_qualification' => $this->professional_qualification,
                    'relevant_qualification' => $this->relevant_qualification,
                    'degree_picture' => $degreePath,
                    'certification_picture' => $certificationPath,
                    'assessor_bank_name' => $this->assessor_bank_name,
                    'assessor_account_no' => $this->assessor_account_no,
                    'assessor_account_title' => $this->assessor_account_title,
                ]
            );

            DB::commit();
            
            $this->existing_degree_picture = $degreePath;
            $this->existing_certification_picture = $certificationPath;
            $this->degree_picture = null;
            $this->certification_picture = null;
            $this->alertType = 'success';
            $this->alertMessage = 'Profile updated successfully.';
            $this->dispatch('alert-timeout');
        } catch (\Exception $e) {
            DB::rollBack();
            $this->alertType = 'error';
            $this->alertMessage = 'Error updating profile: ' . $e->getMessage();
            $this->dispatch('alert-timeout');
        }
    }
}

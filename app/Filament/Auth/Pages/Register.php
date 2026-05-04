<?php

namespace App\Filament\Auth\Pages;

use App\Jobs\SendVerifyEmailJob;
use App\Models\User;
use App\Models\InstituteUser;
use App\Models\Province;
use App\Models\District;
use App\Models\RegFacilitiesCompliance;
use App\Models\ApplicationType;
use App\Models\InstituteApplication;
use App\Models\Institute;
use App\Models\Tehsil;
use App\Services\InstituteRegistrationNotificationService;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;

class Register extends Page
{
    protected static ?string $title = 'Register Institute';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.auth.register';

    protected static ?string $slug = 'register';

    // Allow guest access - exclude auth middleware
    protected static string | array $routeMiddleware = ['guest'];
    
    protected static string | array $withoutRouteMiddleware = [
        \Filament\Http\Middleware\Authenticate::class,
    ];

    // Location dropdowns data
    public $districts = [];
    public $tehsils = [];
    
    // Location selections
    public $province = null;
    public $district = null;
    public $tehsil = null;
    
    // Form fields
    public $instituteName = '';
    /** @var string 'Private'|'Government' */
    public $institute_type = '';
    public $principal_name = '';
    public $principal_cnic = '';
    public $principal_email = '';
    public $principal_phone = '';
    public $full_name = '';
    public $username = '';
    public $email = '';
    public $password = '';
    public $password_confirmation = '';

    protected static string $layout = 'filament-panels::components.layout.base';

    protected function getLayoutData(): array
    {
        return [];
    }

    public function mount(): void
    {
        // This registration form is ONLY for institute users (role = 'user')
        // Other roles (admin, convenor, assessor) should not use this form
        // They should be created by admin through user management
        
        // Initialize empty arrays for dependent dropdowns
        $this->districts = [];
        $this->tehsils = [];
    }
    
    /**
     * Check if user can access this registration page
     * Only allow guest users (not logged in) to register
     * This ensures only new institute users can register through this form
     */
    public static function canAccess(): bool
    {
        // Only allow guests (not logged in users) to access registration
        // This ensures the form is only used for new institute user registration
        return Auth::guest();
    }
    
    /**
     * Get provinces from tbl_ref_province table (geographic location)
     * Cached for 24 hours since provinces rarely change
     * 
     * Note: Province = Geographic location (WHERE things are)
     *       Region = Organizational management (HOW things are managed)
     *       For registration, we use Province for geographic location
     */
    public function getProvinces(): array
    {
        return Cache::remember('provinces_list', 60 * 60 * 24, function () {
            return Province::orderBy('provinceName')->get()->map(function ($province) {
                return [
                    'id' => $province->provinceId,
                    'name' => $province->provinceName,
                ];
            })->toArray();
        });
    }

    /**
     * When province is selected, load districts for that province
     * This is automatically called by Livewire when province property changes
     */
    public function updatedProvince($value): void
    {
        // Reset dependent fields
        $this->reset(['district', 'tehsil', 'tehsils']);
        $this->districts = [];
        
        // Load districts if a province is selected
        // Note: Districts belong to Provinces (geographic hierarchy)
        if (!empty($value) && $value !== '' && $value !== '0' && (int)$value > 0) {
            $this->loadDistricts((int)$value); // Pass provinceId, not regionId
        }
    }

    /**
     * Load districts for the selected province (geographic location)
     * Cached per provinceId for 24 hours since districts rarely change
     * 
     * Note: Districts belong to Provinces (geographic hierarchy)
     *       Province → District → Institute (geographic flow)
     */
    protected function loadDistricts(int $provinceId): void
    {
        if (empty($provinceId) || $provinceId <= 0) {
            $this->districts = [];
            return;
        }
        
        try {
            $this->districts = Cache::remember("districts_province_{$provinceId}", 60 * 60 * 24, function () use ($provinceId) {
                $districts = District::where('provinceId', $provinceId)
                    ->orderBy('districtName')
                    ->get();
                
                return $districts->map(function ($district) {
                    return [
                        'id' => $district->districtId,
                        'name' => $district->districtName,
                    ];
                })->toArray();
            });
        } catch (\Exception $e) {
            Log::error('Error loading districts: ' . $e->getMessage());
            $this->districts = [];
        }
    }

    /**
     * When district is selected, load tehsils for that district
     * This is automatically called by Livewire when district property changes
     */
    public function updatedDistrict($value): void
    {
        // Reset dependent field
        $this->reset(['tehsil']);
        $this->tehsils = [];
        
        // Load tehsils if a district is selected
        if (!empty($value) && $value !== '' && $value !== '0' && (int)$value > 0) {
            $this->loadTehsils((int)$value);
        }
    }

    /**
     * Load tehsils for the selected district
     * Note: tehsiles table uses 'districtId' as FK to tbl_ref_district.districtId
     * Cached per districtId for 24 hours since tehsils rarely change
     */
    protected function loadTehsils(int $districtId): void
    {
        if (empty($districtId) || $districtId <= 0) {
            $this->tehsils = [];
            return;
        }
        
        try {
            $this->tehsils = Cache::remember("tehsils_district_{$districtId}", 60 * 60 * 24, function () use ($districtId) {
                $tehsils = Tehsil::where('districtId', $districtId)
                    ->orderBy('tehsilName')
                    ->get();
                
                return $tehsils->map(function ($tehsil) {
                    return [
                        'id' => $tehsil->tehsilId,
                        'name' => $tehsil->tehsilName,
                    ];
                })->toArray();
            });
        } catch (\Exception $e) {
            Log::error('Error loading tehsils: ' . $e->getMessage());
            $this->tehsils = [];
        }
    }

    public function register(): void
    {
        // Tehsil is optional: clear placeholder / empty values before validation
        if ($this->tehsil === '' || $this->tehsil === '0' || $this->tehsil === 0) {
            $this->tehsil = null;
        }

        // Validate the request
        $validatedData = $this->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', function ($attribute, $value, $fail) {
                try {
                    $pdo = DB::connection()->getPdo();
                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM `login` WHERE LOWER(`username`) = LOWER(?)");
                    $stmt->execute([$value]);
                    $result = $stmt->fetch(\PDO::FETCH_OBJ);
                    if ($result && $result->count > 0) {
                        $fail('The username has already been taken.');
                    }
                } catch (\Exception $e) {
                    Log::warning('Could not validate username uniqueness: ' . $e->getMessage());
                }
            }],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', function ($attribute, $value, $fail) {
                try {
                    $pdo = DB::connection()->getPdo();
                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM `login` WHERE LOWER(`email`) = LOWER(?)");
                    $stmt->execute([$value]);
                    $result = $stmt->fetch(\PDO::FETCH_OBJ);
                    if ($result && $result->count > 0) {
                        $fail('The email has already been taken.');
                    }
                } catch (\Exception $e) {
                    Log::warning('Could not validate email uniqueness: ' . $e->getMessage());
                }
            }],
            'password' => ['required', 'confirmed', Password::defaults()],
            'institute_type' => ['required', 'string', 'in:Private,Government'],
            'instituteName' => ['required', 'string', 'max:255', function ($attribute, $value, $fail) {
                try {
                    $trimmedValue = trim($value);
                    $count = Institute::whereRaw('LOWER(TRIM(instituteName)) = ?', [strtolower($trimmedValue)])
                        ->whereHas('user', function ($q) {
                            $q->whereHas('instituteUser', function ($q2) {
                                $q2->whereIn('approve', [0, 1]);
                            });
                        })
                        ->count();

                    if ($count > 0) {
                        $fail('An institute with this name already exists. Please choose a different name.');
                    }
                } catch (\Exception $e) {
                    Log::error('Could not validate institute name uniqueness: ' . $e->getMessage());
                }
            }],
            'principal_name' => ['required', 'string', 'max:255'],
            'principal_cnic' => ['required', 'string', 'max:15'],
            'principal_email' => ['required', 'string', 'email', 'max:255'],
            'principal_phone' => [
                'required',
                'string',
                'max:12',
                function ($attribute, $value, $fail) {
                    // Remove non-digits for validation
                    $digits = preg_replace('/[^0-9]/', '', $value);
                    if (strlen($digits) !== 11) {
                        $fail('The principal phone must be exactly 11 digits.');
                    }
                }
            ],
            'province' => ['required', 'integer'],
            'district' => ['required', 'integer'],
            // Tehsil is optional; tbl_institute.townId may be null
            'tehsil' => ['nullable', 'integer', 'min:1'],
        ], [
            'institute_type.required' => 'Please select whether the institute is Private or Government.',
            'institute_type.in' => 'Institute Registration must be either Private or Government.',
        ]);

        // Generate cryptographically secure OTP
        $otp = random_int(100000, 999999);

        DB::beginTransaction();

        try {
            // Step 1: Create login record (authentication table)
            // Note: We use systemId = 2 (INST_REG system) instead of typeId (old RBAC system)
            // typeId is deprecated and should not be set - it will remain NULL
            $login = User::create([
                'Name' => $validatedData['full_name'],
                'username' => strtolower($validatedData['username']),
                'email' => strtolower($validatedData['email']),
                'password' => Hash::make($validatedData['password']),
                'systemId' => 2, // INST_REG system (replaces old typeId)
                'status' => 1, // Active status
            ]);

            if (!$login || !$login->loginId) {
                throw new \Exception('Failed to create login record.');
            }

            // Step 2: Create institute user record (tbl_institute_users table)
            $instituteUser = \App\Models\InstituteUser::create([
                'uid' => $login->loginId, // Foreign key to login.loginId
                'name' => $validatedData['full_name'],
                'email' => strtolower($validatedData['email']),
                'otp' => (string)$otp,
                'otpExpiresAt' => now()->addMinutes(10),
                'otpVerified' => false,
                'approve' => 0, // 0 = pending, 1 = approved by admin
                'status' => 0, // 0 = pending verification
            ]);

            if (!$instituteUser || !$instituteUser->instituteUserId) {
                throw new \Exception('Failed to create institute user record.');
            }

            // Load institute user relationship for easy access
            $user = $login->load('instituteUser');

            // Step 3: Create Institute (tbl_institute table) - PARENT TABLE
            // Note: 
            // - districtId: Geographic location (required) - links to tbl_ref_district.districtId
            // - regionId: Organizational management (optional) - links to tbl_region.regionId
            //   For registration, we focus on geographic location, so regionId can be NULL
            //   It can be set later by admin for organizational management purposes
            // Map Private/Government to instituteTypeId (1 = Private, 2 = Government) if ref table exists
            $instituteTypeId = $validatedData['institute_type'] === 'Private' ? 1 : 2;

            $townId = ! empty($validatedData['tehsil']) ? (int) $validatedData['tehsil'] : null;

            $institute = \App\Models\Institute::create([
                'uid' => $login->loginId, // Foreign key to login.loginId (standard: uid)
                'instituteName' => $validatedData['instituteName'],
                'instituteTypeId' => $instituteTypeId,
                'regionId' => null, // Organizational field - can be set later by admin if needed
                'districtId' => $validatedData['district'], // Geographic location (required)
                'townId' => $townId, // Optional; tbl_institute uses townId (tehsil) instead of tehsilId
                'principalName' => $validatedData['principal_name'],
                'principalCnic' => $validatedData['principal_cnic'],
                'principalPhone' => preg_replace('/[^0-9]/', '', $validatedData['principal_phone']),
                'email' => $validatedData['principal_email'],
            ]);

            if (!$institute || !$institute->instituteId) {
                throw new \Exception('Failed to create institute record.');
            }

            // Assign default "INST_REG_INST_USER" role with correct scope
            // For institute users: scopeId = instituteId, scopeType = 'institute'
            // This creates an entry in sys_user_roles table
            // Using role code instead of hardcoded ID for reliability
            try {
                $user->assignRole(
                    'INST_REG_INST_USER',
                    'institute',  // scopeType
                    $institute->instituteId  // scopeId
                );
            } catch (\Exception $e) {
                Log::error('Failed to assign role during registration: ' . $e->getMessage());
                // Continue registration even if role assignment fails
                // The role can be assigned later by admin if needed
            }

            // Step 4: Create InstituteApplication with instituteId and applicationType (New Registration)
            // Setting applicationType ensures Fee Details finds this row and does not create a duplicate
            $registrationTypeId = ApplicationType::where('typeName', 'New Registration')->value('applicationTypeId');
            $registrationTypeId = $registrationTypeId !== null ? (string) $registrationTypeId : '1';

            $application = InstituteApplication::create([
                'instituteUserId' => $instituteUser->instituteUserId,
                'instituteId' => $institute->instituteId,
                'applicationType' => $registrationTypeId,
            ]);

            // Step 5: Ensure system preview evaluation exists for this application (used for institute score preview)
            try {
                app(\App\Services\InstituteEvaluationAutoCreateService::class)
                    ->ensureDraftEvaluation($institute, $application);
            } catch (\Throwable $e) {
                // Log but don't fail registration if evaluation creation fails
                \Log::warning('Failed to create draft evaluation during registration', [
                    'user_id' => $user->id,
                    'institute_id' => $institute->instituteId,
                    'application_id' => $application->instApplicationId,
                    'error' => $e->getMessage(),
                ]);
            }

            // Send verification email
            try {
                $mailer = config('mail.default');
                
                if ($mailer === 'log') {
                    Log::info('OTP for ' . $user->email . ' is: ' . $otp . ' (stored in database - check logs for OTP)');
                } else {
                    SendVerifyEmailJob::dispatch(
                        $user->email,
                        (string) $otp,
                        Institute::idForEmailActivityUser($user),
                        User::class,
                        (int) $user->getKey(),
                    );
                    Log::info('OTP verify email queued for: ' . $user->email);
                }
            } catch (\Exception $e) {
                Log::error('Failed to send OTP email: ' . $e->getMessage());
            }

            DB::commit();

            try {
                $institute->load(['district', 'tehsil']);
                app(InstituteRegistrationNotificationService::class)->notifyNewInstituteAdmin($institute, $login);
            } catch (\Throwable $e) {
                Log::error('Failed to send new institute admin notification: '.$e->getMessage());
            }

            // Store email in session for OTP page
            session()->put('email', $user->email);
            session()->put('registration_success', true);
            session()->put('registration_message', 'Registration successful! Please verify your email — your OTP is being sent and should arrive shortly.');

            // Redirect to OTP verification page
            $this->redirect(route('filament.admin.pages.otp-verify') . '?email=' . urlencode($user->email));
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Registration failed: ' . $e->getMessage());
            
            \Filament\Notifications\Notification::make()
                ->title('Registration Failed')
                ->danger()
                ->body('An error occurred: ' . $e->getMessage())
                ->send();
                
            $this->addError('error', app()->environment('local') ? $e->getMessage() : 'Registration failed. Please try again.');
        }
    }
}

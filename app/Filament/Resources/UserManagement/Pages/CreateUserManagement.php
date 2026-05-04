<?php

namespace App\Filament\Resources\UserManagement\Pages;

use App\Filament\Resources\UserManagement\UserManagementResource;
use App\Models\AssessorInfo;
use App\Models\ConvenorInfo;
use App\Models\Designation;
use App\Models\User;
use App\Models\Wing;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CreateUserManagement extends CreateRecord
{
    protected static string $resource = UserManagementResource::class;

    protected static ?string $title = 'Create User';

    // Override the view to use your custom Blade template
    protected string $view = 'filament.resources.user-management.create-user-management';

    // Track role separately to ensure it's always available
    public string $selectedRole = 'convener';

    // Use custom layout
    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function updatedSelectedRole($value): void
    {
        // Update the form data when role changes
        if (isset($this->data)) {
            $this->data['role'] = $value;
        }
        // Also update the selectedRole to ensure it's synced
        $this->selectedRole = $value;
    }

    public function create(bool $another = false): void
    {
        // Clear previous validation errors so a new submit with fixed data doesn't show stale errors (e.g. "email already taken" after user changed email).
        $this->resetErrorBag();

        try {
            parent::create($another);
        } catch (ValidationException $e) {
            $this->dispatch('user-create-validation-failed');
            throw $e;
        } catch (\Throwable $e) {
            throw $e;
        }
    }

    public function mount(): void
    {
        parent::mount();
        
        // For create page, ensure all fields are explicitly empty
        // Clear any data that might have been set by parent::mount() or previous requests
        $this->data = $this->data ?? [];
        
        // Explicitly clear sensitive and all form fields
        $this->data['name'] = '';
        $this->data['username'] = '';
        $this->data['email'] = '';
        $this->data['password'] = '';
        $this->data['role'] = 'convener';
        $this->data['mobile'] = '';
        $this->data['wing_id'] = null;
        $this->data['designation_id'] = null;
        $this->data['assessor_mobile'] = '';
        $this->data['cnic'] = '';
        $this->data['permanent_address'] = '';
        $this->data['bank_name'] = '';
        $this->data['account_no'] = '';
        $this->data['account_title'] = '';
        $this->data['qualification'] = '';
        $this->data['date_of_birth'] = '';
        
        // Set default role
        $this->selectedRole = 'convener';
    }

    // Username uniqueness validation
    public function updatedDataUsername($value): void
    {
        if (empty($value)) {
            return;
        }
        
        $exists = User::where('username', $value)->exists();
        if ($exists) {
            $this->addError('data.username', 'This username already exists.');
        } else {
            $this->resetErrorBag('data.username');
        }
    }

    // CNIC formatting and uniqueness validation
    public function updatedDataCnic($value): void
    {
        if (empty($value)) {
            return;
        }
        
        // Remove all non-numeric characters
        $numbers = preg_replace('/[^0-9]/', '', $value);
        
        // Format as XXXXX-XXXXXXX-X
        if (strlen($numbers) <= 5) {
            $formatted = $numbers;
        } elseif (strlen($numbers) <= 13) {
            $formatted = substr($numbers, 0, 5) . '-' . substr($numbers, 5);
        } else {
            $formatted = substr($numbers, 0, 5) . '-' . substr($numbers, 5, 7) . '-' . substr($numbers, 12, 1);
        }
        
        // Update the value
        $this->data['cnic'] = $formatted;
        
        // Validate length
        if (strlen(str_replace('-', '', $formatted)) !== 13) {
            $this->addError('data.cnic', 'CNIC must be 13 digits (format: XXXXX-XXXXXXX-X)');
            return;
        }
        
        // Check uniqueness
        $exists = AssessorInfo::where('CNIC', $formatted)->exists();
        if ($exists) {
            $this->addError('data.cnic', 'This CNIC already exists in the system.');
        } else {
            $this->resetErrorBag('data.cnic');
        }
    }

    // Mobile phone validation
    public function updatedDataMobile($value): void
    {
        if (empty($value)) {
            return;
        }
        
        // Remove spaces and dashes
        $cleaned = preg_replace('/[\s\-]/', '', $value);
        
        // Check if it starts with +92
        if (strpos($cleaned, '+92') === 0) {
            // Format: +92XXXXXXXXXX (should be 13 characters total)
            if (strlen($cleaned) !== 13 || !preg_match('/^\+92[0-9]{10}$/', $cleaned)) {
                $this->addError('data.mobile', 'Invalid format. Use +92XXXXXXXXXX (13 characters)');
            } else {
                $this->resetErrorBag('data.mobile');
            }
        } elseif (strpos($cleaned, '03') === 0) {
            // Format: 03XXXXXXXXX (should be 11 characters)
            if (strlen($cleaned) !== 11 || !preg_match('/^03[0-9]{9}$/', $cleaned)) {
                $this->addError('data.mobile', 'Invalid format. Use 03XXXXXXXXX (11 characters)');
            } else {
                $this->resetErrorBag('data.mobile');
            }
        } else {
            $this->addError('data.mobile', 'Mobile must start with +92 or 03');
        }

        // Convener role: phone must be unique in tbl_conveners_info
        if ($this->selectedRole === 'convener' && empty($this->getErrorBag()->get('data.mobile'))) {
            $exists = ConvenorInfo::whereRaw(
                "REPLACE(REPLACE(convenerPhone, ' ', ''), '-', '') = ?",
                [$cleaned]
            )->exists();
            if ($exists) {
                $this->addError('data.mobile', 'This phone number is already registered for another convener.');
            } else {
                $this->resetErrorBag('data.mobile');
            }
        }
    }

    // Assessor mobile validation
    public function updatedDataAssessorMobile($value): void
    {
        if (empty($value)) {
            return;
        }
        
        // Remove spaces and dashes
        $cleaned = preg_replace('/[\s\-]/', '', $value);
        
        // Check if it starts with +92
        if (strpos($cleaned, '+92') === 0) {
            // Format: +92XXXXXXXXXX (should be 13 characters total)
            if (strlen($cleaned) !== 13 || !preg_match('/^\+92[0-9]{10}$/', $cleaned)) {
                $this->addError('data.assessor_mobile', 'Invalid format. Use +92XXXXXXXXXX (13 characters)');
            } else {
                $this->resetErrorBag('data.assessor_mobile');
            }
        } elseif (strpos($cleaned, '03') === 0) {
            // Format: 03XXXXXXXXX (should be 11 characters)
            if (strlen($cleaned) !== 11 || !preg_match('/^03[0-9]{9}$/', $cleaned)) {
                $this->addError('data.assessor_mobile', 'Invalid format. Use 03XXXXXXXXX (11 characters)');
            } else {
                $this->resetErrorBag('data.assessor_mobile');
            }
        } else {
            $this->addError('data.assessor_mobile', 'Mobile must start with +92 or 03');
        }
    }

    // Account title validation (no numbers)
    public function updatedDataAccountTitle($value): void
    {
        if (empty($value)) {
            return;
        }
        
        if (preg_match('/[0-9]/', $value)) {
            $this->addError('data.account_title', 'Account title cannot contain numbers');
        } else {
            $this->resetErrorBag('data.account_title');
        }
    }

    // Bank name validation (no numbers)
    public function updatedDataBankName($value): void
    {
        if (empty($value)) {
            return;
        }
        
        if (preg_match('/[0-9]/', $value)) {
            $this->addError('data.bank_name', 'Bank name cannot contain numbers');
        } else {
            $this->resetErrorBag('data.bank_name');
        }
    }

    // Account number validation (no text, only numbers)
    public function updatedDataAccountNo($value): void
    {
        if (empty($value)) {
            return;
        }
        
        if (!preg_match('/^[0-9]+$/', $value)) {
            $this->addError('data.account_no', 'Account number can only contain numbers');
        } else {
            $this->resetErrorBag('data.account_no');
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreatedNotification(): ?\Filament\Notifications\Notification
    {
        // Disable Filament's default "Created" notification.
        // We show our own `x-alert` on the index page via session flash.
        return null;
    }

    protected function afterCreate(): void
    {
        // Always redirect to index after successful create
        // and show our reusable `x-alert` on the index page.
        session()->flash('alertType', 'success');
        session()->flash('alertMessage', 'User created successfully.');

        // Filament v4 + Livewire v3 uses client-side navigation; ensure redirect happens.
        $this->redirect($this->getRedirectUrl(), navigate: true);
    }

    public function getWings(): array
    {
        return Wing::all()->map(function ($wing) {
            return [
                'id' => $wing->wingId,
                'name' => $wing->wingName . ' - ' . $wing->departmentName,
            ];
        })->toArray();
    }

    public function getDesignations(): array
    {
        return Designation::all()->map(function ($designation) {
            return [
                'id' => $designation->id,
                'name' => $designation->designationName,
            ];
        })->toArray();
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Get role from multiple sources - prioritize selectedRole property
        $role = $this->selectedRole ?? $data['role'] ?? null;
        
        // If still not found, try form state
        if (!$role) {
            try {
                $formState = $this->form->getState();
                $role = $formState['role'] ?? null;
            } catch (\Exception $e) {
                // Form state might not be available
            }
        }
        
        // Final fallback
        if (!$role) {
            $role = 'convener';
        }
        
        // Store role in data for later use
        $data['_role'] = $role;
        $data['role'] = $role; // Also store in role key
        
        // Note: approve and otp_verified are NOT in login table
        // They only exist in tbl_institute_users (for institute users only)
        // For convenor/assessor/admin users, we don't set these
        $data['email_verified_at'] = now();
        
        // Don't hash password here - Laravel's User model has 'password' => 'hashed' cast
        // which will automatically hash it when saving
        
        return $data;
    }

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        DB::beginTransaction();
        try {
            // Get role from stored data (set in mutateFormDataBeforeCreate)
            // Try multiple sources to ensure we get the role
            $role = $data['_role'] ?? $data['role'] ?? null;

            // If role is still not found, try to get it from form state
            if (!$role) {
                try {
                    $formState = $this->form->getState();
                    $role = $formState['role'] ?? null;
                } catch (\Exception $e) {
                    // Form state might not be available
                }
            }

            // Validate role
            if (!in_array($role, ['convener', 'assessor', 'committee'])) {
                throw new \Exception('Invalid role specified: ' . ($role ?? 'null'));
            }

            // Create user in login table
            // Note: approve and otp_verified are NOT in login table - they're only in tbl_institute_users
            // For convenor/assessor/admin users, we don't create tbl_institute_users records
            $user = User::create([
                'Name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
                'emailVerifiedAt' => $data['email_verified_at'] ?? now(),
                'systemId' => 2, // INST_REG system
                'status' => 1, // Active
            ]);

            // Assign role using new role codes
            $roleCode = match ($role) {
                'convener' => 'INST_REG_CONVENOR',
                'assessor' => 'INST_REG_ASSESSOR',
                'committee' => 'INST_REG_COMMITTEE',
                default => 'INST_REG_CONVENOR',
            };
            $user->assignRole($roleCode);

            // Create convenor info if role is convener
            if ($role === 'convener') {
                $convenerPhone = $data['mobile'] ?? '';
                $convenerPhoneNormalized = preg_replace('/[\s\-]/', '', $convenerPhone);

                // Validate convener phone uniqueness (normalized comparison)
                $phoneExists = ConvenorInfo::whereRaw(
                    "REPLACE(REPLACE(convenerPhone, ' ', ''), '-', '') = ?",
                    [$convenerPhoneNormalized]
                )->exists();
                if ($phoneExists) {
                    throw ValidationException::withMessages([
                        'data.mobile' => ['This phone number is already registered for another convener.'],
                    ]);
                }

                // Store normalized phone so duplicate formats (e.g. 0322-1222222 vs 03221222222) are prevented
                ConvenorInfo::create([
                    'uid' => $user->loginId, // Use uid (FK to login.loginId), not user_id
                    'convenerName' => $data['name'], // Correct column name
                    'convenerPhone' => $convenerPhoneNormalized ?: $convenerPhone, // Normalized to avoid duplicate-key variants
                    'wingId' => $data['wing_id'] ?? null, // Correct column name
                    'designationId' => $data['designation_id'] ?? null, // Correct column name
                ]);
            } elseif ($role === 'assessor') {
                // Create assessor info if role is assessor
                // Note: Database uses mixed naming (some camelCase, some with underscores)
                AssessorInfo::create([
                    'uid' => $user->loginId, // Use uid (FK to login.loginId), not user_id
                    'Name' => $data['name'], // Database uses 'Name' (capital N)
                    'Mobile' => $data['assessor_mobile'] ?? '', // Database uses 'Mobile'
                    'CNIC' => $data['cnic'] ?? '', // Database uses 'CNIC'
                    'Permanent_Address' => $data['permanent_address'] ?? '', // Database uses 'Permanent_Address'
                    'DOB' => !empty($data['date_of_birth']) ? \Carbon\Carbon::parse($data['date_of_birth'])->format('Y-m-d') : null, // Database uses 'DOB'
                    'Email' => $data['email'] ?? '', // Database uses 'Email'
                    'active' => 1, // Ensure assessor is active when created
                ]);
            }
            // Committee role: no ConvenorInfo or AssessorInfo

            DB::commit();

            // Set session flash message for index page
            // (used by `x-alert` on the list page after redirect)
            session()->flash('alertType', 'success');
            session()->flash('alertMessage', 'User created successfully.');

            // Dispatch event for Alpine.js to reset submitting state
            $this->dispatch('user-created');
            
            return $user;
        } catch (ValidationException $e) {
            DB::rollBack();
            session()->flash('alertType', 'error');
            session()->flash('alertMessage', 'Validation failed. Please fix the errors and try again.');
            $this->dispatch('user-create-failed');
            throw $e;
        } catch (UniqueConstraintViolationException $e) {
            DB::rollBack();
            // Duplicate convener phone (or other unique key) - show user-friendly message
            if (str_contains($e->getMessage(), 'convenorPhone')) {
                throw ValidationException::withMessages([
                    'data.mobile' => ['This phone number is already registered for another convener.'],
                ]);
            }
            session()->flash('alertType', 'error');
            session()->flash('alertMessage', 'Failed to create user: ' . $e->getMessage());
            $this->dispatch('user-create-failed');
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();

            // Set session flash message for index page
            session()->flash('alertType', 'error');
            session()->flash('alertMessage', 'Failed to create user: ' . $e->getMessage());

            // Dispatch event for Alpine.js to reset submitting state
            $this->dispatch('user-create-failed');

            throw $e;
        }
    }
}

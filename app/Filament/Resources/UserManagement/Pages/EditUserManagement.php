<?php

namespace App\Filament\Resources\UserManagement\Pages;

use App\Filament\Resources\UserManagement\UserManagementResource;
use App\Models\AssessorInfo;
use App\Models\ConvenorInfo;
use App\Models\Designation;
use App\Models\User;
use App\Models\Wing;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class EditUserManagement extends EditRecord
{
    protected static string $resource = UserManagementResource::class;

    protected static ?string $title = 'Edit User';

    // Override the view to use your custom Blade template
    protected string $view = 'filament.resources.user-management.edit-user-management';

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

    // Username uniqueness validation (exclude current record)
    public function updatedDataUsername($value): void
    {
        if (empty($value)) {
            return;
        }
        
        $exists = User::where('username', $value)->where('id', '!=', $this->record->id)->exists();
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
        
        // Check uniqueness (exclude current record's assessor info)
        $currentAssessorInfo = $this->record->assessorInfo;
        $exists = AssessorInfo::where('CNIC', $formatted) // Database uses 'CNIC', not 'assessor_cnic'
            ->when($currentAssessorInfo, function($query) use ($currentAssessorInfo) {
                return $query->where('uid', '!=', $currentAssessorInfo->uid); // Database uses 'uid', not 'user_id'
            })
            ->exists();
            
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

        // Convener role: phone must be unique in tbl_conveners_info (exclude current user's record)
        if ($this->selectedRole === 'convener' && empty($this->getErrorBag()->get('data.mobile'))) {
            $currentUid = $this->record->loginId ?? null;
            $exists = ConvenorInfo::whereRaw(
                "REPLACE(REPLACE(convenerPhone, ' ', ''), '-', '') = ?",
                [$cleaned]
            )->when($currentUid !== null, function ($q) use ($currentUid) {
                return $q->where('uid', '!=', $currentUid);
            })->exists();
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

    public function mount(int | string $record): void
    {
        parent::mount($record);
        
        // Eager load relationships
        $this->record->load(['convenorInfo.wing', 'convenorInfo.designation', 'assessorInfo']);
        
        // Initialize selectedRole from record
        $this->selectedRole = $this->record->hasRole('INST_REG_CONVENOR') ? 'convener'
            : ($this->record->hasRole('INST_REG_ASSESSOR') ? 'assessor' : 'committee');
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $user = $this->record;

        // Ensure full name is available (login table uses 'Name'; form expects 'name')
        $data['name'] = $data['name'] ?? $data['Name'] ?? $user->name ?? '';
        
        // Determine role from user roles
        $data['role'] = $user->hasRole('INST_REG_CONVENOR') ? 'convener'
            : ($user->hasRole('INST_REG_ASSESSOR') ? 'assessor' : 'committee');
        
        // Load role-specific data
        if ($user->hasRole('INST_REG_CONVENOR') && $user->convenorInfo) {
            $data['mobile'] = $user->convenorInfo->convenerPhone ?? ''; // Database uses 'convenerPhone', not 'convenor_phone'
            $data['wing_id'] = $user->convenorInfo->wingId ?? null; // Database uses 'wingId', not 'wing_id'
            $data['designation_id'] = $user->convenorInfo->designationId ?? null; // Database uses 'designationId', not 'designation_id'
        } elseif ($user->hasRole('INST_REG_ASSESSOR') && $user->assessorInfo) {
            $data['assessor_mobile'] = $user->assessorInfo->Mobile ?? ''; // Database uses 'Mobile', not 'assessor_mobile'
            $data['cnic'] = $user->assessorInfo->CNIC ?? ''; // Database uses 'CNIC', not 'assessor_cnic'
            $data['permanent_address'] = $user->assessorInfo->Permanent_Address ?? ''; // Database uses 'Permanent_Address', not 'permanent_address'
            // Note: Bank details, account details, and qualification are not in the basic profile table
            // They may be in a separate table or not stored yet
            $data['qualification'] = $user->assessorInfo->qualification ?? ''; // Database uses 'qualification'
            
            // Handle date of birth - ensure proper format
            if ($user->assessorInfo->DOB) { // Database uses 'DOB', not 'assessor_dob'
                try {
                    $data['date_of_birth'] = \Carbon\Carbon::parse($user->assessorInfo->DOB)->format('Y-m-d');
                } catch (\Exception $e) {
                    $data['date_of_birth'] = null;
                }
            } else {
                $data['date_of_birth'] = null;
            }
        }
        
        // Ensure full name is set (for assessors, fallback to AssessorInfo->Name if login.Name is empty)
        if (empty($data['name']) && $user->hasRole('INST_REG_ASSESSOR') && $user->assessorInfo) {
            $data['name'] = $user->assessorInfo->Name ?? '';
        }
        // For convenors, fallback to ConvenorInfo->convenerName if login.Name is empty
        if (empty($data['name']) && $user->hasRole('INST_REG_CONVENOR') && $user->convenorInfo) {
            $data['name'] = $user->convenorInfo->convenerName ?? '';
        }
        
        // Don't include password in form data
        unset($data['password']);
        
        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Get role from form state
        $role = $this->form->getState()['role'] ?? ($this->record->hasRole('INST_REG_CONVENOR') ? 'convener'
            : ($this->record->hasRole('INST_REG_ASSESSOR') ? 'assessor' : 'committee'));
        
        // Store role for later assignment (don't set super)
        $data['_role'] = $role;
        
        // Don't hash password here - Laravel's User model has 'password' => 'hashed' cast
        // which will automatically hash it when saving
        // If password is empty, remove it so it doesn't get updated
        if (isset($data['password']) && empty($data['password'])) {
            unset($data['password']);
        }
        
        return $data;
    }

    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model
    {
        DB::beginTransaction();
        try {
            // Get role from form state
            $formState = $this->form->getState();
            $role = $formState['role'] ?? ($record->hasRole('INST_REG_CONVENOR') ? 'convener'
                : ($record->hasRole('INST_REG_ASSESSOR') ? 'assessor' : 'committee'));

            // Update user (login table uses 'Name' column, not 'name')
            $record->update([
                'Name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
            ]);

            // Assign role using new role codes
            $roleCode = match ($role) {
                'convener' => 'INST_REG_CONVENOR',
                'assessor' => 'INST_REG_ASSESSOR',
                'committee' => 'INST_REG_COMMITTEE',
                default => 'INST_REG_CONVENOR',
            };
            $record->syncRoles([$roleCode]);
            
            // Update password if provided
            if (isset($data['password']) && !empty($data['password'])) {
                $record->update(['password' => $data['password']]);
            }
            
            // Update or create convenor info if role is convener
            if ($role === 'convener') {
                $convenerPhone = $data['mobile'] ?? '';
                $convenerPhoneNormalized = preg_replace('/[\s\-]/', '', $convenerPhone);

                // Validate convener phone uniqueness (exclude this user's record)
                $phoneExists = ConvenorInfo::whereRaw(
                    "REPLACE(REPLACE(convenerPhone, ' ', ''), '-', '') = ?",
                    [$convenerPhoneNormalized]
                )->where('uid', '!=', $record->loginId)->exists();
                if ($phoneExists) {
                    throw ValidationException::withMessages([
                        'data.mobile' => ['This phone number is already registered for another convener.'],
                    ]);
                }

                ConvenorInfo::updateOrCreate(
                    ['uid' => $record->loginId], // Use uid (FK to login.loginId), not user_id
                    [
                        'convenerName' => $data['name'], // Correct column name
                        'convenerPhone' => $convenerPhoneNormalized ?: $convenerPhone, // Normalized to avoid duplicate-key variants
                        'wingId' => $data['wing_id'] ?? null, // Correct column name
                        'designationId' => $data['designation_id'] ?? null, // Correct column name
                    ]
                );
                
                // Delete assessor info if it exists
                AssessorInfo::where('uid', $record->loginId)->delete();
            } elseif ($role === 'assessor') {
                // Update or create assessor info if role is assessor
                // First, try to find existing record by uid
                $assessorInfo = AssessorInfo::where('uid', $record->loginId)->first();
                
                $assessorData = [
                    'Name' => $data['name'], // Database uses 'Name' (capital N)
                    'Mobile' => $data['assessor_mobile'] ?? '', // Database uses 'Mobile'
                    'CNIC' => $data['cnic'] ?? '', // Database uses 'CNIC'
                    'Permanent_Address' => $data['permanent_address'] ?? '', // Database uses 'Permanent_Address'
                    'Email' => $data['email'] ?? '', // Database uses 'Email'
                ];
                
                // Handle date of birth - ensure it's in correct format
                if (!empty($data['date_of_birth'])) {
                    try {
                        $assessorData['DOB'] = \Carbon\Carbon::parse($data['date_of_birth'])->format('Y-m-d'); // Database uses 'DOB'
                    } catch (\Exception $e) {
                        $assessorData['DOB'] = $data['date_of_birth'];
                    }
                } else {
                    $assessorData['DOB'] = null;
                }
                
                if ($assessorInfo) {
                    // Update existing record using uid
                    AssessorInfo::where('uid', $record->loginId)->update($assessorData);
                } else {
                    // Create new record
                    $assessorData['uid'] = $record->loginId; // Use uid (FK to login.loginId), not user_id
                    AssessorInfo::create($assessorData);
                }

                // Delete convenor info if it exists
                ConvenorInfo::where('uid', $record->loginId)->delete();
            } else {
                // Committee: remove convenor and assessor info
                ConvenorInfo::where('uid', $record->loginId)->delete();
                AssessorInfo::where('uid', $record->loginId)->delete();
            }

            DB::commit();
            
            // Set session flash message for index page
            session()->flash('alertType', 'success');
            session()->flash('alertMessage', 'User updated successfully.');
            
            // Dispatch event for Alpine.js to reset submitting state
            $this->dispatch('user-saved');
            
            return $record;
        } catch (ValidationException $e) {
            DB::rollBack();
            session()->flash('alertType', 'error');
            session()->flash('alertMessage', 'Validation failed. Please fix the errors and try again.');
            $this->dispatch('user-save-failed');
            throw $e;
        } catch (UniqueConstraintViolationException $e) {
            DB::rollBack();
            if (str_contains($e->getMessage(), 'convenorPhone')) {
                throw ValidationException::withMessages([
                    'data.mobile' => ['This phone number is already registered for another convener.'],
                ]);
            }
            session()->flash('alertType', 'error');
            session()->flash('alertMessage', 'Failed to update user: ' . $e->getMessage());
            $this->dispatch('user-save-failed');
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            
            // Set session flash message for index page
            session()->flash('alertType', 'error');
            session()->flash('alertMessage', 'Failed to update user: ' . $e->getMessage());
            
            // Dispatch event for Alpine.js to reset submitting state
            $this->dispatch('user-save-failed');
            
            throw $e;
        }
    }

    protected function getSavedNotification(): ?\Filament\Notifications\Notification
    {
        // Return null to prevent Filament's default notification from showing
        return null;
    }
}


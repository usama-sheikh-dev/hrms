<?php

declare(strict_types=1);

namespace App\Filament\Resources\Profiles\Pages;

use App\Filament\Resources\HrmsEmployees\Concerns\ManagesHrmsEmployeeServiceRecords;
use App\Models\HrmsEmployee;
use App\Models\InstituteUser;
use App\Models\User;
use App\Support\Hrms;
use App\Support\HrmsEmployeeViewData;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;

class Profile extends Page
{
    use ManagesHrmsEmployeeServiceRecords {
        addServiceRecord as protected traitAddServiceRecord;
    }
    use WithFileUploads;

    protected static ?string $title = 'Profile';

    protected static ?string $navigationLabel = 'Profile';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'profile';

    protected string $view = 'filament.resources.profiles.profile';

    public string $name = '';

    public string $email = '';

    public string $username = '';

    public ?string $existingProfilePicture = null;

    public $profilePicture = null;

    public string $alertMessage = '';

    public string $alertType = '';

    public string $roleLabels = '';

    public ?string $linkedEmployeeLabel = null;

    public ?string $linkedEmployeeUrl = null;

    public ?HrmsEmployee $hrmsEmployee = null;

    public string $hrmsRoleLabel = '—';

    /** @var list<array{label: string, name: string}> */
    public array $hrmsPlacementSteps = [];

    public bool $showHrmsEmployeeDetails = false;

    public int $profilePictureVersion = 0;

    public string $profileTab = 'account';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public static function canAccess(): bool
    {
        return Auth::check();
    }

    public static function recordsTabUrl(): string
    {
        return static::getUrl().'?tab=records';
    }

    public function mount(): void
    {
        $this->hydrateFromUser(Auth::user());
        $this->refreshHrmsEmployeeForProfile();

        $tab = request()->query('tab');
        if (in_array($tab, ['account', 'employee', 'records'], true)) {
            $this->profileTab = $tab;
        }

        $this->dispatch('hrms-flatpickr-refresh');
    }

    public function setProfileTab(string $tab): void
    {
        if (in_array($tab, ['account', 'employee', 'records'], true)) {
            $this->profileTab = $tab;
        }

        $this->refreshHrmsEmployeeForProfile();
        $this->dispatch('hrms-flatpickr-refresh');
    }

    /**
     * Employee record with the same relations used on View Employee (13 modules).
     */
    public function profileEmployee(): ?HrmsEmployee
    {
        if (! $this->hrmsEmployee instanceof HrmsEmployee) {
            return null;
        }

        $this->hrmsEmployee->loadMissing(HrmsEmployeeViewData::relations());

        return $this->hrmsEmployee;
    }

    protected function refreshHrmsEmployeeForProfile(): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $employee = HrmsEmployeeViewData::forLoginUser((int) $user->getAuthIdentifier());
        if (! $employee) {
            return;
        }

        $this->hrmsEmployee = $employee;
        $this->hrmsRoleLabel = HrmsEmployeeViewData::roleLabel($employee);
        $this->hrmsPlacementSteps = HrmsEmployeeViewData::placementSteps($employee);
        $this->showHrmsEmployeeDetails = true;
    }

    /**
     * Directors & Senior Officials (incl. Director General) are view-only on Profile → My records.
     */
    public function canEditMyServiceRecords(): bool
    {
        return ! Hrms::isDirectorViewOnly(Auth::user());
    }

    public function addServiceRecord(): void
    {
        if (! $this->canEditMyServiceRecords()) {
            return;
        }

        $this->traitAddServiceRecord();
        $this->profileTab = 'records';
    }

    public function removeServiceRecord(string $key): void
    {
        if (! $this->canEditMyServiceRecords()) {
            return;
        }

        unset($this->serviceRecordRows[$key]);
    }

    protected function hydrateFromUser($user): void
    {
        $this->name = (string) ($user->name ?? '');
        $this->email = (string) ($user->email ?? '');
        $this->username = (string) ($user->username ?? '');
        $this->existingProfilePicture = $user->profile_picture ?? null;

        $roles = method_exists($user, 'getRoles')
            ? $user->getRoles()->pluck('roleName')->filter()->unique()->values()
            : collect();

        $this->roleLabels = $roles->isNotEmpty()
            ? $roles->implode(', ')
            : 'User';

        $employee = HrmsEmployeeViewData::forLoginUser((int) $user->getAuthIdentifier());

        if ($employee) {
            $this->hrmsEmployee = $employee;
            $this->hrmsRoleLabel = HrmsEmployeeViewData::roleLabel($employee);
            $this->hrmsPlacementSteps = HrmsEmployeeViewData::placementSteps($employee);
            $this->showHrmsEmployeeDetails = true;
            $this->hydrateServiceRecordsFromEmployee($employee);
            $this->linkedEmployeeLabel = trim($employee->full_name ?: $employee->employeeCode ?: 'Employee #'.$employee->id);

            if (HrmsEmployeeViewData::canOpenAdminEmployeeView($user)) {
                $this->linkedEmployeeUrl = \App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource::getUrl('view', ['record' => $employee->id]);
            } else {
                $this->linkedEmployeeUrl = null;
            }

            if (filled($employee->full_name)) {
                $this->name = $employee->full_name;
            }
            if (filled($employee->email)) {
                $this->email = (string) $employee->email;
            }
            if (filled($employee->profilePhoto)) {
                $this->existingProfilePicture = $employee->profilePhoto;
            }
        } else {
            $this->hrmsEmployee = null;
            $this->hrmsRoleLabel = '—';
            $this->hrmsPlacementSteps = [];
            $this->showHrmsEmployeeDetails = false;
            $this->linkedEmployeeLabel = null;
            $this->linkedEmployeeUrl = null;
        }
    }

    public function saveProfilePicture(): ?string
    {
        $this->validate([
            'profilePicture' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = Auth::user();

        try {
            if ($this->existingProfilePicture && Storage::disk('public')->exists($this->existingProfilePicture)) {
                Storage::disk('public')->delete($this->existingProfilePicture);
            }

            $path = $this->profilePicture->store('profile-pictures/'.$user->getAuthIdentifier(), 'public');
            $this->persistProfilePicturePath($user, $path);

            $user = $user->fresh();
            Auth::setUser($user);

            $this->existingProfilePicture = $user->profile_picture;
            $this->profilePicture = null;
            $this->profilePictureVersion = time();

            $profilePictureUrl = $this->existingProfilePicture
                ? asset('storage/'.$this->existingProfilePicture).'?v='.$this->profilePictureVersion
                : null;

            $this->alertType = 'success';
            $this->alertMessage = __('Profile photo updated.');
            $this->dispatch('alert-timeout');
            $this->dispatch('profile-updated', profilePictureUrl: $profilePictureUrl);

            return $profilePictureUrl;
        } catch (\Throwable) {
            $this->profilePicture = null;
            $this->alertType = 'error';
            $this->alertMessage = __('Unable to upload profile photo.');
            $this->dispatch('alert-timeout');

            return null;
        }
    }

    protected function persistProfilePicturePath(User $user, string $path): void
    {
        if (Schema::hasTable('tbl_institute_users')) {
            $instituteUser = $user->instituteUser;
            if ($instituteUser instanceof InstituteUser) {
                $instituteUser->update(['profilePicture' => $path]);

                return;
            }
        }

        if (Schema::hasColumn('login', 'profilePicture')) {
            $user->forceFill(['profilePicture' => $path])->save();

            return;
        }

        $employee = HrmsEmployee::query()
            ->where('uid', (int) $user->getAuthIdentifier())
            ->first();

        if ($employee) {
            $employee->update(['profilePhoto' => $path]);
        }
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    public function hydrate(): void
    {
        if ($this->hrmsEmployee instanceof HrmsEmployee) {
            $this->hrmsEmployee->loadMissing(HrmsEmployeeViewData::relations());
        }
    }

    public function saveMyEmployeeRecords(): void
    {
        if (! $this->canEditMyServiceRecords() || ! $this->hrmsEmployee instanceof HrmsEmployee) {
            return;
        }

        $this->validateServiceRecords();

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $this->syncServiceRecordsForEmployee($this->hrmsEmployee);

        $this->hrmsEmployee->load(HrmsEmployeeViewData::relations());
        $this->hydrateServiceRecordsFromEmployee($this->hrmsEmployee);

        $this->profileTab = 'records';
        $this->alertType = 'success';
        $this->alertMessage = __('Your service records have been saved.');
        $this->dispatch('alert-timeout');
    }

    public function getAccountStatusBadgeLabelProperty(): string
    {
        $user = Auth::user();
        $approve = $user?->approve ?? null;

        if ($approve !== null) {
            return (int) $approve === 1 ? 'Approved' : 'Pending';
        }

        return (int) ($user?->status ?? 1) === 1 ? 'Active' : 'Inactive';
    }

    public function getAccountStatusBadgeClassProperty(): string
    {
        $user = Auth::user();
        $approve = $user?->approve ?? null;

        if ($approve !== null) {
            return (int) $approve === 1 ? 'bg-success' : 'bg-warning';
        }

        return (int) ($user?->status ?? 1) === 1 ? 'bg-success' : 'bg-secondary';
    }
}

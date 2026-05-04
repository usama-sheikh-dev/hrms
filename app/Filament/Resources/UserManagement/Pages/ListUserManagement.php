<?php

namespace App\Filament\Resources\UserManagement\Pages;

use App\Enums\RegistrationRoleCode;
use App\Filament\Resources\UserManagement\UserManagementResource;
use App\Models\InstituteUser;
use App\Models\User;
use App\Models\SysUserPermission;
use App\Models\SysUserRole;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ListUserManagement extends ListRecords
{
    protected static string $resource = UserManagementResource::class;

    protected static ?string $title = 'User Management';

    // Override the view to use your custom Blade template
    protected string $view = 'filament.resources.user-management.list-user-management';

    // Sorting properties (tableRecordsPerPage is from Filament table concerns)
    public ?string $sortColumn = null;
    public ?string $sortDirection = null;

    /** Search text for the custom list (not `tableSearch`: parent ListRecords uses #[Url] on that). */
    public string $listSearch = '';

    // Page tracking
    public int $page = 1;

    // Alert properties for x-alert component
    public string $alertType = '';
    public string $alertMessage = '';

    // Use custom layout
    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        parent::mount();

        // Do not persist list filters in the URL: reset Filament ListRecords #[Url] props (custom list UI).
        $this->tableSearch = '';
        $this->tableSort = null;
        $this->tableFilters = null;
        $this->tableGrouping = null;
        $this->activeTab = null;
        $this->isTableReordering = false;

        // Check for alert messages from session (from edit/create pages)
        if (session()->has('alertType') && session()->has('alertMessage')) {
            $this->alertType = session('alertType');
            $this->alertMessage = session('alertMessage');
            // Clear session flash to prevent duplicate alerts
            session()->forget(['alertType', 'alertMessage']);
        }

        // Also check for success/error session flash (from deleteUser)
        if (session()->has('success')) {
            $this->alertType = 'success';
            $this->alertMessage = session('success');
            session()->forget('success');
        }
        if (session()->has('error')) {
            $this->alertType = 'error';
            $this->alertMessage = session('error');
            session()->forget('error');
        }
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }

    public function getTableRecords(): LengthAwarePaginator
    {
        $query = User::whereHas('roles', function($q) {
                $q->whereHas('role', function($r) {
                    $r->whereIn('roleCode', [
                        RegistrationRoleCode::INST_REG_CONVENOR->value,
                        RegistrationRoleCode::INST_REG_ASSESSOR->value,
                        RegistrationRoleCode::INST_REG_COMMITTEE->value,
                    ]);
                });
            })
            ->with(['convenorInfo.wing', 'convenorInfo.designation', 'assessorInfo', 'roles']);

        // Search (listSearch — not parent tableSearch, to avoid #[Url] sync)
        if ($this->listSearch !== '') {
            $search = '%' . $this->listSearch . '%';
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', $search)
                    ->orWhere('email', 'LIKE', $search)
                    ->orWhere('username', 'LIKE', $search);
            });
        }

        // Sorting
        if ($this->sortColumn && in_array($this->sortColumn, ['name', 'email', 'roles.name', 'createdAt'])) {
            $query->orderBy($this->sortColumn, $this->sortDirection === 'desc' ? 'desc' : 'asc');
        } else {
            $query->orderBy('createdAt', 'desc');
        }

        return $query->paginate(
            $this->tableRecordsPerPage,
            ['*'],
            'page',
            $this->page
        );
    }

    public function sortTableColumn(string $column): void
    {
        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = 'asc';
        }
        $this->page = 1;
    }

    public function getSortDirection(string $column): ?string
    {
        if ($this->sortColumn === $column) {
            return $this->sortDirection;
        }
        return null;
    }

    public function canCreate(): bool
    {
        $user = auth()->user();
        return $user && $user->hasRole('INST_REG_ADMIN');
    }

    public function gotoPage($page, $pageName = 'page'): void
    {
        $this->page = $page;
    }

    public function nextPage($pageName = 'page'): void
    {
        $this->page++;
    }

    public function previousPage($pageName = 'page'): void
    {
        if ($this->page > 1) {
            $this->page--;
        }
    }

    public function updatedListSearch(): void
    {
        $this->page = 1;
    }

    public function updatedTableRecordsPerPage(): void
    {
        $this->page = 1;
    }

    public function resetFilters(): void
    {
        $this->listSearch = '';
        $this->tableSearch = '';
        $this->sortColumn = null;
        $this->sortDirection = null;
        $this->page = 1;
    }

    public function deleteUser($userId): void
    {
        $user = User::find($userId);
        
        if (!$user) {
            session()->flash('error', 'User not found.');
            return;
        }
        
        // Prevent deleting yourself
        if ($user->id === auth()->id()) {
            session()->flash('error', 'You cannot delete your own account.');
            return;
        }
        
        // Check permissions
        if (!UserManagementResource::canDelete($user)) {
            session()->flash('error', 'You do not have permission to delete this user.');
            return;
        }
        
        DB::beginTransaction();
        try {
            // Delete related records (order matters for FK consistency)
            if ($user->convenorInfo) {
                $user->convenorInfo->delete();
            }
            if ($user->assessorInfo) {
                $user->assessorInfo->delete();
            }

            SysUserRole::where('uid', $user->loginId)->delete();
            SysUserPermission::where('uid', $user->loginId)->delete();
            $user->instituteUser?->delete();

            $user->delete();

            DB::commit();
            session()->flash('success', 'User deleted successfully.');
            $this->dispatch('user-list-row-deleted');
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Failed to delete user: ' . $e->getMessage());
        }
    }
}

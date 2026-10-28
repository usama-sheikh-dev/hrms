<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeHouseRequisition;
use App\Support\Hrms;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsEmployeeModuleCatalog;
use App\Support\HrmsHouseRequisitionOptions;
use App\Support\HrmsLeaveAccess;
use App\Support\HrmsRouting;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class MyHrmsHouseRequisition extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'My house requisition';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = HrmsRouting::PAGE_MY_HOUSE_REQUISITION;

    protected static ?string $slug = HrmsRouting::PAGE_MY_HOUSE_REQUISITION;

    protected string $view = 'filament.pages.my-hrms-house-requisition';

    /** @var list<array<string, mixed>> */
    public array $records = [];

    public ?string $createUrl = null;

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (! $user || ! Hrms::isEssOnlyUser($user)) {
            return false;
        }

        if (! HrmsAdPortalAccess::canViewHouseRequisition($user)) {
            return false;
        }

        $empId = HrmsLeaveAccess::authEmployeeId($user);
        if ($empId === null) {
            return false;
        }

        $employee = HrmsEmployee::query()->with('employeeType')->find($empId);

        return $employee !== null
            && HrmsEmployeeModuleCatalog::isAvailable('house_requisition', $employee);
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $user = Auth::user();
        $empId = (int) HrmsLeaveAccess::authEmployeeId($user);
        $employee = HrmsEmployee::query()->findOrFail($empId);

        $this->records = HrmsEmployeeHouseRequisition::query()
            ->where('employeeId', $empId)
            ->orderByDesc('id')
            ->get()
            ->map(static function (HrmsEmployeeHouseRequisition $row): array {
                return [
                    'id' => (int) $row->id,
                    'type' => HrmsHouseRequisitionOptions::accommodationLabel($row->typeOfAccommodation) ?: '—',
                    'address' => filled($row->allottedAccommodationAddress)
                        ? (string) $row->allottedAccommodationAddress
                        : (filled($row->hiredHouseAddress) ? (string) $row->hiredHouseAddress : '—'),
                    'owner' => filled($row->nameOfOwner) ? (string) $row->nameOfOwner : '—',
                    'recordedAt' => $row->createdAt?->format('Y-m-d') ?? '—',
                ];
            })
            ->all();

        $this->createUrl = HrmsAdPortalAccess::canManageHouseRequisition($user)
            ? HrmsEmployeeResource::getUrl('module', [
                'record' => $employee,
                'module' => 'house_requisition',
            ])
            : null;
    }
}

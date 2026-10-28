<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeMedicalReimbursement;
use App\Support\Hrms;
use App\Support\HrmsAdPortalAccess;
use App\Support\HrmsEmployeeModuleCatalog;
use App\Support\HrmsLeaveAccess;
use App\Support\HrmsRouting;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class MyHrmsMedicalReimbursement extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'My medical reimbursement';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = HrmsRouting::PAGE_MY_MEDICAL_REIMBURSEMENT;

    protected static ?string $slug = HrmsRouting::PAGE_MY_MEDICAL_REIMBURSEMENT;

    protected string $view = 'filament.pages.my-hrms-medical-reimbursement';

    /** @var list<array<string, mixed>> */
    public array $records = [];

    public ?string $createUrl = null;

    public static function canAccess(): bool
    {
        $user = Auth::user();
        if (! $user || ! Hrms::isEssOnlyUser($user)) {
            return false;
        }

        if (! HrmsAdPortalAccess::canViewMedicalReimbursement($user)) {
            return false;
        }

        $empId = HrmsLeaveAccess::authEmployeeId($user);
        if ($empId === null) {
            return false;
        }

        $employee = HrmsEmployee::query()->with('employeeType')->find($empId);

        return $employee !== null
            && HrmsEmployeeModuleCatalog::isAvailable('medical_reimbursement', $employee);
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $user = Auth::user();
        $empId = (int) HrmsLeaveAccess::authEmployeeId($user);
        $employee = HrmsEmployee::query()->findOrFail($empId);

        $this->records = HrmsEmployeeMedicalReimbursement::query()
            ->where('employeeId', $empId)
            ->orderByDesc('dateOfLatter')
            ->orderByDesc('id')
            ->get()
            ->map(static function (HrmsEmployeeMedicalReimbursement $row): array {
                return [
                    'id' => (int) $row->id,
                    'amount' => $row->reimbursementAmount !== null
                        ? number_format((float) $row->reimbursementAmount, 2)
                        : '—',
                    'date' => $row->dateOfLatter?->format('Y-m-d') ?? '—',
                    'nature' => filled($row->natureOfTreatment) ? (string) $row->natureOfTreatment : '—',
                    'recordedAt' => $row->createdAt?->format('Y-m-d') ?? '—',
                ];
            })
            ->all();

        $this->createUrl = HrmsAdPortalAccess::canManageMedicalReimbursement($user)
            ? HrmsEmployeeResource::getUrl('module', [
                'record' => $employee,
                'module' => 'medical_reimbursement',
            ])
            : null;
    }
}

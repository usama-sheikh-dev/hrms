<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsLeaveRequests\HrmsLeaveRequestResource;
use App\Support\Hrms;
use App\Support\HrmsLeaveAccess;
use App\Support\HrmsRouting;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

/**
 * Legacy ESS leave URL — redirects to the shared Leave Management listing
 * (same UI as Admin, scoped to the signed-in employee).
 */
class MyHrmsLeave extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'My leave';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = HrmsRouting::PAGE_MY_LEAVE_REQUESTS;

    protected static ?string $slug = HrmsRouting::PAGE_MY_LEAVE_REQUESTS;

    protected string $view = 'filament.pages.my-hrms-leave';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null
            && Hrms::can($user, 'HRMS_LEAVE', 'read')
            && HrmsLeaveAccess::authEmployeeId($user) !== null;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->redirect(HrmsLeaveRequestResource::getUrl('index'), navigate: false);
    }
}

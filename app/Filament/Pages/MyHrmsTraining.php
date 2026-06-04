<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Services\Hrms\HrmsTrainingService;
use App\Support\HrmsEss;
use App\Support\HrmsLeaveAccess;
use App\Support\HrmsRouting;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class MyHrmsTraining extends Page
{
    use InteractsWithHrmsFilamentTheme;

    protected static ?string $title = 'My training';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $routePath = HrmsRouting::PAGE_MY_TRAININGS;

    protected static ?string $slug = HrmsRouting::PAGE_MY_TRAININGS;

    protected string $view = 'filament.pages.my-hrms-training';

    public string $flashMessage = '';

    /** @var list<array<string, mixed>> */
    public array $enrollments = [];

    /** @var list<array<string, mixed>> */
    public array $catalogue = [];

    public static function canAccess(): bool
    {
        return HrmsLeaveAccess::authEmployeeId(Auth::user()) !== null;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->loadData();
    }

    public function nominateTraining(int $trainingId): void
    {
        $empId = (int) HrmsLeaveAccess::authEmployeeId(auth()->user());

        try {
            app(HrmsTrainingService::class)->assignEnrollment($trainingId, $empId);
            $this->flashMessage = __('Nomination submitted. HR will review your request.');
            Notification::make()->success()->title(__('Nominated'))->send();
        } catch (InvalidArgumentException $e) {
            $this->flashMessage = $e->getMessage();
            Notification::make()->warning()->title($e->getMessage())->send();
        }

        $this->loadData();
    }

    public function cancelNomination(int $enrollmentId): void
    {
        $empId = (int) HrmsLeaveAccess::authEmployeeId(auth()->user());

        try {
            app(HrmsTrainingService::class)->updateEnrollmentStatus($enrollmentId, 'dropped', $empId);
            $this->flashMessage = __('Nomination cancelled.');
            Notification::make()->success()->title(__('Cancelled'))->send();
        } catch (InvalidArgumentException $e) {
            $this->flashMessage = $e->getMessage();
            Notification::make()->warning()->title($e->getMessage())->send();
        }

        $this->loadData();
    }

    protected function loadData(): void
    {
        $empId = (int) HrmsLeaveAccess::authEmployeeId(auth()->user());
        $this->enrollments = HrmsEss::trainingEnrollmentRows($empId);
        $this->catalogue = HrmsEss::trainingCatalogueRows($empId);
    }
}

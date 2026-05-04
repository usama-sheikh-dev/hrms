<?php

namespace App\Filament\Resources\Profiles\Pages;

use App\Models\RegFacilitiesCompliance;
use App\Models\InstituteApplication;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Helpers\RegistrationHelper;
use Illuminate\Http\Request;
use Filament\Panel;
use Illuminate\Database\Eloquent\Model;

class InstituteProfile extends Page
{
    protected static ?string $title = 'Institute Profile';

    protected static ?string $navigationLabel = null; // Hidden from navigation

    protected string $view = 'filament.resources.profiles.institute-profile';

    // Use slug property for route path with parameter
    protected static ?string $slug = 'institutes/profile/{id}';

    public $instituteId;
    public $institute;

    // Prevent this page from appearing in navigation
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    // Override getUrl to handle missing ID parameter gracefully
    public static function getUrl(
        array $parameters = [],
        bool $isAbsolute = true,
        ?string $panel = null,
        ?Model $tenant = null,
        bool $shouldGuessMissingParameters = false,
        ?string $configuration = null,
    ): string {
        // If no ID is provided, return dashboard URL instead of breaking
        if (!isset($parameters['id'])) {
            return \App\Filament\Resources\Dashboard\Pages\Dashboard::getUrl(
                [],
                $isAbsolute,
                $panel,
                $tenant,
                $shouldGuessMissingParameters,
                $configuration,
            );
        }

        return parent::getUrl(
            $parameters,
            $isAbsolute,
            $panel,
            $tenant,
            $shouldGuessMissingParameters,
            $configuration,
        );
    }

    public function mount(Request $request): void
    {
        // Get the id from the route parameter
        $this->instituteId = $request->route('id');
        
        if (!$this->instituteId) {
            abort(404, 'Institute ID not found');
        }
        
        $this->loadInstitute();
    }

    protected function loadInstitute(): void
    {
        $user = Auth::user();
        
        // Query using institutes table as the base, then join to reg_facilities_compliance
        // The route parameter is reg_facilities_compliance.id, so we join through to get institutes
        $query = DB::table('reg_facilities_compliance')
            ->leftJoin('tbl_institute_users as iu', 'reg_facilities_compliance.instituteUserId', '=', 'iu.instituteUserId')
            ->leftJoin('login as l', 'iu.uid', '=', 'l.loginId')
            ->leftJoin('tbl_institute as i', 'reg_facilities_compliance.instituteId', '=', 'i.instituteId')
            ->leftJoin('reg_institute_applications as ia', 'i.instituteId', '=', 'ia.instituteId')
            ->where('reg_facilities_compliance.facilitieComplianceId', $this->instituteId)
            ->select('reg_facilities_compliance.*', 'l.name as user_name', 'l.email as user_email', 'iu.approve', 'ia.*')
            ->orderByDesc('ia.applicationId')
            ->first();

        // If user is institute (user role), only show their own institute
        if ($user && $user->hasRole('INST_REG_INST_USER')) {
            $loginId = $user->loginId;
            $instituteUserId = RegistrationHelper::getInstituteUserIdByLoginId($loginId);
            if ($query && $query->instituteUserId != $instituteUserId) {
                abort(403, 'Unauthorized access');
            }
        }

        $this->institute = $query;
    }

    // Use custom layout like Dashboard
    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }
}


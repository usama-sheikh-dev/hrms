<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hrms;

use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Http\Controllers\Controller;
use App\Models\HrmsEmployee;
use App\Services\Hrms\HrmsHospitalRegistrationFormService;
use App\Support\HrmsAdPortalAccess;
use Symfony\Component\HttpFoundation\Response;

final class HrmsHospitalRegistrationFormDownloadController extends Controller
{
    public function download(HrmsEmployee $employee, HrmsHospitalRegistrationFormService $pdf): Response
    {
        if (! HrmsAdPortalAccess::canAccessHospitalRegistrationForm() || ! HrmsEmployeeResource::canView($employee)) {
            abort(403);
        }

        return $pdf->download($employee);
    }
}

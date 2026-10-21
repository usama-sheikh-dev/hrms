<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hrms;

use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
use App\Http\Controllers\Controller;
use App\Models\HrmsEmployee;
use App\Services\Hrms\HrmsHospitalRegistrationFormService;
use App\Support\Hrms;
use App\Support\HrmsEmployeeModuleCatalog;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class HrmsHospitalRegistrationFormDownloadController extends Controller
{
    public function download(HrmsEmployee $employee, HrmsHospitalRegistrationFormService $pdf): Response
    {
        $employee->loadMissing('employeeType');

        if (
            ! HrmsEmployeeModuleCatalog::isAvailable(HrmsEmployeeModuleCatalog::HOSPITAL_REGISTRATION, $employee)
            || ! HrmsEmployeeResource::canView($employee)
        ) {
            abort(403);
        }

        if (! Hrms::canDownloadStoredFiles(Auth::user())) {
            abort(403, 'Downloading files is not allowed for your role.');
        }

        return $pdf->download($employee);
    }
}

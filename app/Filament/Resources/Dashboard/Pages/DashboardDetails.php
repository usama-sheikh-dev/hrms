<?php

namespace App\Filament\Resources\Dashboard\Pages;

use App\Models\RegFacilitiesCompliance;
use App\Models\InstituteApplication;
use App\Models\DepositSlip;
use App\Models\Institute;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;

class DashboardDetails extends Page
{
    protected static ?string $title = 'Dashboard Details';

    protected static ?string $navigationLabel = 'Dashboard Details';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.resources.dashboard.dashboard-details';

    protected static string $routePath = 'dashboard/details';

    #[Url]
    public string $type = '';

    public ?string $searchInstitute = null;
    
    public function updatedSearchInstitute(): void
    {
        // Trigger re-render when search changes
    }
    
    #[Url]
    public ?string $fromDate = null;
    
    #[Url]
    public ?string $toDate = null;

    // Use custom layout
    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public static function canAccess(): bool
    {
        // Only admin can access
        return Auth::check() && Auth::user()->hasRole('INST_REG_ADMIN');
    }

    public function mount(): void
    {
        $this->type = request()->query('type', '');
        $this->fromDate = request()->query('from_date');
        $this->toDate = request()->query('to_date');
        
        if (empty($this->type)) {
            abort(404, 'Type parameter is required');
        }
    }

    #[Computed]
    public function getInstitutes(): \Illuminate\Support\Collection
    {
        // Set alias for all queries to use 'ibi'
        $query = RegFacilitiesCompliance::query()->from('reg_facilities_compliance as ibi');

        switch ($this->type) {
            case 'new-registration':
                $query->join('tbl_institute as i', 'ibi.instituteId', '=', 'i.instituteId')
                    ->join('reg_institute_applications as ia', 'i.instituteId', '=', 'ia.instituteId')
                    ->join('reg_deposit_slips as ds', function ($join) {
                        $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                            ->on('i.instituteId', '=', 'ds.instituteId');
                    })
                    ->where('ds.applicationType', 1)
                    ->where('ds.isFeeSubmitted', 1)
                    ->select('ibi.*', 'ia.instApplicationId as application_id', 'ds.applicationType as application_type', 'ds.amountPaid as amount_paid', 'ds.dateOfDeposit as date_of_deposit');
                break;

            case 'renewal':
                $query->join('tbl_institute as i', 'ibi.instituteId', '=', 'i.instituteId')
                    ->join('reg_institute_applications as ia', 'i.instituteId', '=', 'ia.instituteId')
                    ->join('reg_deposit_slips as ds', function ($join) {
                        $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                            ->on('i.instituteId', '=', 'ds.instituteId');
                    })
                    ->where('ds.applicationType', 2)
                    ->where('ds.isFeeSubmitted', 1)
                    ->select('ibi.*', 'ia.instApplicationId as application_id', 'ds.applicationType as application_type', 'ds.amountPaid as amount_paid', 'ds.dateOfDeposit as date_of_deposit');
                break;

            case 'hard-copies':
                $query->join('tbl_institute as i', 'ibi.instituteId', '=', 'i.instituteId')
                    ->join('reg_institute_applications as ia', 'i.instituteId', '=', 'ia.instituteId')
                    ->where('ia.status', 1) // status = 1 means fulfilled/initiated
                    ->select('ibi.*', 'ia.instApplicationId as application_id', DB::raw('NULL as application_type'));
                break;

            case 'ttc':
                $query->join('tbl_institute as i', 'ibi.instituteId', '=', 'i.instituteId')
                    ->join('reg_institute_applications as ia', 'i.instituteId', '=', 'ia.instituteId')
                    ->join('reg_deposit_slips as ds', function ($join) {
                        $join->on('i.instituteId', '=', 'ds.instituteId')
                            ->on('ia.instApplicationId', '=', 'ds.instApplicationId');
                    })
                    // ->where('ibi.instituteStream', 'TTC (BEOE)') // Removed - column doesn't exist
                    ->where('ds.isFeeSubmitted', 1)
                    ->whereIn('ds.applicationType', [1, 2])
                    ->select('ibi.*', 'ia.instApplicationId as application_id', 'ds.applicationType as application_type', 'ds.amountPaid as amount_paid', 'ds.dateOfDeposit as date_of_deposit');
                break;

            case 'tvet':
                $query->join('tbl_institute as i', 'ibi.instituteId', '=', 'i.instituteId')
                    ->join('reg_institute_applications as ia', 'i.instituteId', '=', 'ia.instituteId')
                    ->join('reg_deposit_slips as ds', function ($join) {
                        $join->on('i.instituteId', '=', 'ds.instituteId')
                            ->on('ia.instApplicationId', '=', 'ds.instApplicationId');
                    })
                    // ->where('ibi.instituteStream', 'TVET Training Institute') // Removed - column doesn't exist
                    ->where('ds.isFeeSubmitted', 1)
                    ->whereIn('ds.applicationType', [1, 2])
                    ->select('ibi.*', 'ia.instApplicationId as application_id', 'ds.applicationType as application_type', 'ds.amountPaid as amount_paid', 'ds.dateOfDeposit as date_of_deposit');
                break;

            case 'total-deposit-slip':
                $query->join('tbl_institute as i', 'ibi.instituteId', '=', 'i.instituteId')
                    ->join('reg_institute_applications as ia', 'i.instituteId', '=', 'ia.instituteId')
                    ->join('reg_deposit_slips as ds', function ($join) {
                        $join->on('i.instituteId', '=', 'ds.instituteId')
                            ->on('ia.instApplicationId', '=', 'ds.instApplicationId');
                    })
                    ->where('ds.isFeeSubmitted', 1)
                    ->whereIn('ds.applicationType', [1, 2])
                    ->select(
                        'ibi.*',
                        'ia.instApplicationId as application_id',
                        'ds.applicationType as application_type',
                        'ds.amountPaid as amount_paid',
                        'ds.dateOfDeposit as date_of_deposit',
                        'ds.bankName as bank_name',
                        'ds.bankBranch as bank_branch'
                    );
                break;

            case 'district-wise':
                // For district-wise, we return a different structure
                return $this->getDistrictWiseApplications();
            
            default:
                return collect();
        }

        return $query->when($this->searchInstitute, function ($query, $instituteName) {
            return $query->where('ibi.institute_name', 'like', "%{$instituteName}%");
        })->orderBy('ibi.institute_name')->get();
    }
    
    /**
     * Get applications grouped by District, Province (Region), and Tehsil
     */
    #[Computed]
    public function getDistrictWiseApplications(): \Illuminate\Support\Collection
    {
        $fromDate = $this->fromDate;
        $toDate = $this->toDate;

        // Query to get new registrations grouped by District, Province, and Tehsil
        // Note: Use Province for geographic location (WHERE things are)
        $newRegistrationsQuery = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
            ->join('reg_deposit_slips as ds', function ($join) {
                $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                    ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
            })
            ->leftJoin('tbl_ref_district as d', 'tbl_institute.districtId', '=', 'd.districtId')
            ->leftJoin('tbl_ref_province as p', 'd.provinceId', '=', 'p.provinceId')
            ->leftJoin('tbl_ref_tehsiles as t', 'tbl_institute.townId', '=', 't.tehsilId')
            ->where('ds.applicationType', 1)
            ->where('ds.isFeeSubmitted', 1);

        if ($fromDate && $toDate) {
            $newRegistrationsQuery->whereBetween('ds.dateOFDeposit', [
                $fromDate . ' 00:00:00',
                $toDate . ' 23:59:59'
            ]);
        }

        $newRegistrations = $newRegistrationsQuery
            ->select(
                'd.districtName as district_name',
                'p.provinceName as province_name',
                't.tehsilName as tehsil_name',
                DB::raw('COUNT(DISTINCT CONCAT(tbl_institute.instituteId, "-", ia.id)) as count')
            )
            ->groupBy('d.districtName', 'p.provinceName', 't.tehsilName')
            ->get()
            ->mapWithKeys(function ($item) {
                $key = ($item->district_name ?? 'N/A') . '|' . ($item->province_name ?? 'N/A') . '|' . ($item->tehsil_name ?? 'N/A');
                return [$key => $item->count];
            })
            ->toArray();

        // Query to get renewals grouped by District, Province, and Tehsil
        // Note: Use Province for geographic location (WHERE things are)
        $renewalsQuery = Institute::join('reg_institute_applications as ia', 'tbl_institute.instituteId', '=', 'ia.instituteId')
            ->join('reg_deposit_slips as ds', function ($join) {
                $join->on('ia.instApplicationId', '=', 'ds.instApplicationId')
                    ->on('tbl_institute.instituteId', '=', 'ds.instituteId');
            })
            ->leftJoin('tbl_ref_district as d', 'tbl_institute.districtId', '=', 'd.districtId')
            ->leftJoin('tbl_ref_province as p', 'd.provinceId', '=', 'p.provinceId')
            ->leftJoin('tbl_ref_tehsiles as t', 'tbl_institute.townId', '=', 't.tehsilId')
            ->where('ds.applicationType', 2)
            ->where('ds.isFeeSubmitted', 1);

        if ($fromDate && $toDate) {
            $renewalsQuery->whereBetween('ds.dateOFDeposit', [
                $fromDate . ' 00:00:00',
                $toDate . ' 23:59:59'
            ]);
        }

        $renewals = $renewalsQuery
            ->select(
                'd.districtName as district_name',
                'p.provinceName as province_name',
                't.tehsilName as tehsil_name',
                DB::raw('COUNT(DISTINCT CONCAT(tbl_institute.instituteId, "-", ia.id)) as count')
            )
            ->groupBy('d.districtName', 'p.provinceName', 't.tehsilName')
            ->get()
            ->mapWithKeys(function ($item) {
                $key = ($item->district_name ?? 'N/A') . '|' . ($item->province_name ?? 'N/A') . '|' . ($item->tehsil_name ?? 'N/A');
                return [$key => $item->count];
            })
            ->toArray();

        // Combine all unique combinations
        $allKeys = array_unique(array_merge(array_keys($newRegistrations), array_keys($renewals)));
        
        $result = collect($allKeys)->map(function ($key) use ($newRegistrations, $renewals) {
            [$district, $province, $tehsil] = explode('|', $key);
            return (object) [
                'district_name' => $district,
                'province_name' => $province,
                'tehsil_name' => $tehsil,
                'new_registration' => $newRegistrations[$key] ?? 0,
                'renewal' => $renewals[$key] ?? 0,
                'total' => ($newRegistrations[$key] ?? 0) + ($renewals[$key] ?? 0),
            ];
        });

        // Apply search filter if provided
        if ($this->searchInstitute) {
            $search = strtolower($this->searchInstitute);
            $result = $result->filter(function ($item) use ($search) {
                return str_contains(strtolower($item->district_name), $search) ||
                       str_contains(strtolower($item->province_name), $search) ||
                       str_contains(strtolower($item->tehsil_name), $search);
            });
        }

        // Sort by total descending, then by district name ascending
        return $result->sort(function ($a, $b) {
            if ($b->total !== $a->total) {
                return $b->total <=> $a->total; // Sort by total descending
            }
            return strcmp($a->district_name, $b->district_name); // Then by district name ascending
        })->values();
    }

    public function getPageTitle(): string
    {
        $titles = [
            'new-registration' => 'New Registration Institute Applications',
            'renewal' => 'Renewal Registration Institute Applications',
            'hard-copies' => 'Hard Copies Received',
            'ttc' => 'TTC (BEOE) Institute Applications',
            'tvet' => 'TVET Training Institute Applications',
            'total-deposit-slip' => 'Total Institute Applications with Deposit Slip',
            'district-wise' => 'Applications By District, Province & Tehsil',
        ];

        return $titles[$this->type] ?? 'Dashboard Details';
    }

    #[Computed]
    public function getChartData(): array
    {
        $institutes = $this->getInstitutes;
        
        // Institute Distribution Chart Data (Bar Chart)
        $instituteNames = $institutes->pluck('institute_name')->toArray();
        $instituteData = array_fill(0, count($instituteNames), 1); // Each institute counts as 1
        
        // Application Type Distribution Chart Data (Doughnut Chart)
        $applicationTypes = $institutes->pluck('application_type')->toArray();
        $newRegCount = count(array_filter($applicationTypes, fn($type) => $type == 1));
        $renewalCount = count(array_filter($applicationTypes, fn($type) => $type == 2));
        $naCount = count(array_filter($applicationTypes, fn($type) => $type != 1 && $type != 2));
        
        return [
            'institute_distribution' => [
                'labels' => $instituteNames,
                'data' => $instituteData,
            ],
            'application_type_distribution' => [
                'labels' => ['New Registration', 'Renewal', 'N/A'],
                'data' => [$newRegCount, $renewalCount, $naCount],
            ],
        ];
    }
}


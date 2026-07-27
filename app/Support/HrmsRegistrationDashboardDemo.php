<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Dummy payload for the registration_sys admin dashboard replica (HRMS dashboard v2).
 * Used where live registration tables/metrics are not available in HRMS.
 */
final class HrmsRegistrationDashboardDemo
{
    /**
     * @return array<string, mixed>
     */
    public static function keyMetrics(): array
    {
        $labels = ['May 2025', 'Jun 2025', 'Jul 2025', 'Aug 2025', 'Sep 2025', 'Oct 2025', 'Nov 2025', 'Dec 2025', 'Jan 2026', 'Feb 2026', 'Mar 2026', 'Apr 2026'];
        $trend = [180, 210, 195, 220, 240, 265, 250, 278, 290, 305, 312, 328];
        $feeReg = [1.2, 1.4, 1.3, 1.5, 1.6, 1.7, 1.65, 1.8, 1.9, 2.0, 2.05, 2.1];
        $feeAff = [0.4, 0.45, 0.42, 0.5, 0.52, 0.55, 0.53, 0.58, 0.6, 0.62, 0.64, 0.66];
        $feeTotal = [];
        foreach ($feeReg as $i => $v) {
            $feeTotal[] = round($v + $feeAff[$i], 2);
        }

        $provinces = [
            ['province' => 'AJK', 'count' => 38],
            ['province' => 'Baluchistan', 'count' => 298],
            ['province' => 'FATA', 'count' => 125],
            ['province' => 'GB', 'count' => 65],
            ['province' => 'ICT', 'count' => 34],
            ['province' => 'KP', 'count' => 116],
            ['province' => 'Punjab', 'count' => 995],
            ['province' => 'Sindh', 'count' => 240],
        ];

        $assessorsByProvince = [
            ['province' => 'AJK', 'count' => 146],
            ['province' => 'Baluchistan', 'count' => 193],
            ['province' => 'FATA', 'count' => 214],
            ['province' => 'GB', 'count' => 67],
            ['province' => 'ICT', 'count' => 58],
            ['province' => 'KP', 'count' => 770],
            ['province' => 'Punjab', 'count' => 1636],
            ['province' => 'Sindh', 'count' => 329],
        ];

        $convenorsByProvince = [
            ['province' => 'AJK', 'count' => 18],
            ['province' => 'Baluchistan', 'count' => 42],
            ['province' => 'FATA', 'count' => 28],
            ['province' => 'GB', 'count' => 12],
            ['province' => 'ICT', 'count' => 22],
            ['province' => 'KP', 'count' => 86],
            ['province' => 'Punjab', 'count' => 168],
            ['province' => 'Sindh', 'count' => 52],
        ];

        $recent = [
            ['id' => 10001, 'institute_name' => 'NVQS Demo Technical Institute', 'application_type' => 1, 'status' => 1, 'created_at' => now()->subDays(1)->toIso8601String(), 'user_name' => 'Demo User A'],
            ['id' => 10002, 'institute_name' => 'Skills Development Center Lahore', 'application_type' => 2, 'status' => 1, 'created_at' => now()->subDays(2)->toIso8601String(), 'user_name' => 'Demo User B'],
            ['id' => 10003, 'institute_name' => 'Karachi Vocational Academy', 'application_type' => 1, 'status' => 0, 'created_at' => now()->subDays(3)->toIso8601String(), 'user_name' => 'Demo User C'],
            ['id' => 10004, 'institute_name' => 'Peshawar Institute of Technology', 'application_type' => 1, 'status' => 1, 'created_at' => now()->subDays(4)->toIso8601String(), 'user_name' => 'Demo User D'],
            ['id' => 10005, 'institute_name' => 'Quetta Skills Hub', 'application_type' => 2, 'status' => 1, 'created_at' => now()->subDays(5)->toIso8601String(), 'user_name' => 'Demo User E'],
        ];

        $usersWaiting = [
            [
                'id' => 501,
                'institute_name' => 'Lahore Tech Institute',
                'application_type_label' => 'New Registration',
                'status_label' => 'Pending',
                'name' => 'Ali Raza',
                'email' => 'ali.raza@demo.local',
                'created_at' => now()->subHours(6)->toIso8601String(),
            ],
            [
                'id' => 502,
                'institute_name' => 'Islamabad Skills Hub',
                'application_type_label' => 'Renewal',
                'status_label' => 'Pending',
                'name' => 'Sana Khan',
                'email' => 'sana.khan@demo.local',
                'created_at' => now()->subHours(18)->toIso8601String(),
            ],
            [
                'id' => 503,
                'institute_name' => 'Karachi TVET Center',
                'application_type_label' => 'New Registration',
                'status_label' => 'Pending',
                'name' => 'Bilal Ahmed',
                'email' => 'bilal.ahmed@demo.local',
                'created_at' => now()->subDay()->toIso8601String(),
            ],
        ];

        $appsWaiting = [
            ['id' => 10003, 'institute_name' => 'Karachi Vocational Academy', 'application_type' => 1, 'application_type_label' => 'New Registration', 'status' => 0, 'status_label' => 'Pending', 'created_at' => now()->subDays(3)->toIso8601String()],
            ['id' => 10006, 'institute_name' => 'Multan Training Institute', 'application_type' => 1, 'application_type_label' => 'New Registration', 'status' => 0, 'status_label' => 'Pending', 'created_at' => now()->subDays(6)->toIso8601String()],
            ['id' => 10007, 'institute_name' => 'Hyderabad Polytechnic', 'application_type' => 2, 'application_type_label' => 'Renewal', 'status' => 0, 'status_label' => 'Pending', 'created_at' => now()->subDays(7)->toIso8601String()],
        ];

        $gradeDistribution = [];
        $gradeCounts = ['A' => 86, 'B' => 142, 'C' => 98, 'D' => 44, 'E' => 18, 'F' => 9];
        $gradeTotal = array_sum($gradeCounts);
        foreach ($gradeCounts as $grade => $count) {
            $gradeDistribution[] = [
                'grade' => $grade,
                'count' => $count,
                'percent' => $gradeTotal > 0 ? round(($count / $gradeTotal) * 100, 1) : 0.0,
            ];
        }

        return [
            'qabs' => 11,
            'institutes' => 2156,
            'enrollment' => 485234,
            'assessors' => 2856,
            'convenors' => 428,
            'qualifications' => 842,
            'competencies' => 3120,
            'instituteTypePrivate' => 1204,
            'instituteTypeGovernment' => 952,
            'institutesAssessorsConvenorsByProvince' => [
                'instituteProvinceWise' => [
                    'total' => 2156,
                    'breakdown' => $provinces,
                ],
                'assessors' => [
                    'total' => 2856,
                    'byProvince' => $assessorsByProvince,
                ],
                'convenors' => [
                    'total' => 428,
                    'byProvince' => $convenorsByProvince,
                ],
                'assessorsByProvince' => $assessorsByProvince,
                'convenorsByProvince' => $convenorsByProvince,
            ],
            'instituteDistrictWiseFromDb' => [
                'instituteDistrictWise' => [
                    'Lahore' => 420,
                    'Karachi' => 380,
                    'Faisalabad' => 210,
                    'Rawalpindi' => 195,
                    'Multan' => 168,
                    'Peshawar' => 142,
                    'Quetta' => 118,
                ],
                'instituteDivisionWise' => [
                    'Lahore Division' => 620,
                    'Karachi Division' => 510,
                    'Peshawar Division' => 240,
                ],
            ],
            'regDashboardUserRole' => 'INST_REG_ADMIN',
            'regDashboardIsAdmin' => true,
            'isInstituteUser' => false,
            'instituteKeyMetrics' => [],
            'coreMetrics' => [
                'total_applications' => 14,
                'new_registrations' => 14,
                'renewals' => 0,
                'total_registrations' => 14,
                'total_users' => 12,
                'total_revenue' => 125000,
                'completed_applications' => 10,
                'pending_applications' => 4,
                'approved_for_visit' => 7,
            ],
            'visitStatus' => [
                'Recommended' => 7,
                'Not Recommended' => 0,
                'Pending' => 0,
                'In Progress' => 3,
                'Visited' => 7,
                'Awaiting Approval' => 4,
            ],
            'gradeDistribution' => $gradeDistribution,
            'nvqfLevelWise' => [
                ['level' => 'Level 1', 'count' => 420],
                ['level' => 'Level 2', 'count' => 680],
                ['level' => 'Level 3', 'count' => 540],
                ['level' => 'Level 4', 'count' => 310],
                ['level' => 'Level 5', 'count' => 180],
            ],
            'topTradesByInstituteCount' => [
                ['id' => 1, 'title' => 'Electrician', 'code' => 'ELC-01', 'institute_count' => 312, 'percent' => 14.5],
                ['id' => 2, 'title' => 'Plumbing', 'code' => 'PLB-01', 'institute_count' => 286, 'percent' => 13.3],
                ['id' => 3, 'title' => 'Auto Mechanics', 'code' => 'ATM-01', 'institute_count' => 254, 'percent' => 11.8],
                ['id' => 4, 'title' => 'Information Technology', 'code' => 'IT-01', 'institute_count' => 241, 'percent' => 11.2],
                ['id' => 5, 'title' => 'Civil Drafting', 'code' => 'CVD-01', 'institute_count' => 198, 'percent' => 9.2],
                ['id' => 6, 'title' => 'Welding', 'code' => 'WLD-01', 'institute_count' => 176, 'percent' => 8.2],
                ['id' => 7, 'title' => 'Fashion Designing', 'code' => 'FD-01', 'institute_count' => 154, 'percent' => 7.1],
                ['id' => 8, 'title' => 'HVAC', 'code' => 'HVAC-01', 'institute_count' => 132, 'percent' => 6.1],
                ['id' => 9, 'title' => 'Carpentry', 'code' => 'CRP-01', 'institute_count' => 118, 'percent' => 5.5],
                ['id' => 10, 'title' => 'Beauty Therapy', 'code' => 'BT-01', 'institute_count' => 104, 'percent' => 4.8],
            ],
            'appTypeDistribution' => [
                'New Registration' => 14,
                'Renewal' => 0,
            ],
            'registrationTrends' => [
                'labels' => $labels,
                'data' => $trend,
            ],
            'feeCollectionTrends' => [
                'labels' => $labels,
                'series' => [
                    'registration' => $feeReg,
                    'affiliation' => $feeAff,
                    'total' => $feeTotal,
                ],
                'summary' => [
                    'totalCollected' => 45250000,
                    'highestMonth' => ['label' => 'Apr 2026', 'amount' => 4150000],
                    'averageMonthly' => 3770833,
                ],
            ],
            'qabPerformanceOverview' => [
                'labels' => ['QAB A', 'QAB B', 'QAB C', 'QAB D', 'QAB E'],
                'series' => [
                    'institutes' => [420, 380, 310, 290, 250],
                    'applications' => [860, 720, 640, 580, 520],
                    'recommended' => [310, 265, 220, 198, 170],
                ],
            ],
            'regionalDistribution' => [
                'Punjab' => 1520,
                'Sindh' => 680,
                'KP' => 420,
                'Baluchistan' => 310,
                'ICT' => 245,
                'AJK' => 198,
                'GB' => 156,
                'FATA' => 112,
            ],
            'recentApplications' => $recent,
            'usersWaitingForApproval' => $usersWaiting,
            'applicationsWaitingForVerification' => $appsWaiting,
            'qabFeeSubmittedMetrics' => ['pending' => 86, 'paid' => 412],
            'qabInstituteStatusMetrics' => ['recommended' => 142, 'not_recommended' => 28],
            'qabFeeSubmittedChange' => 8.4,
            'qabInstituteStatusChange' => 5.2,
            'districtWiseApplications' => [
                ['district_name' => 'Lahore', 'new_registration' => 420, 'renewal' => 180, 'total' => 600],
                ['district_name' => 'Karachi', 'new_registration' => 380, 'renewal' => 165, 'total' => 545],
                ['district_name' => 'Faisalabad', 'new_registration' => 210, 'renewal' => 92, 'total' => 302],
                ['district_name' => 'Rawalpindi', 'new_registration' => 195, 'renewal' => 88, 'total' => 283],
                ['district_name' => 'Multan', 'new_registration' => 168, 'renewal' => 74, 'total' => 242],
                ['district_name' => 'Peshawar', 'new_registration' => 142, 'renewal' => 61, 'total' => 203],
                ['district_name' => 'Quetta', 'new_registration' => 118, 'renewal' => 52, 'total' => 170],
            ],
            'prevPeriodStart' => now()->subMonths(2)->startOfMonth(),
            'prevPeriodEnd' => now()->subMonths(2)->endOfMonth(),
            'prevNewRegistrations' => 2200,
            'prevRenewals' => 1180,
            'prevTotalApplications' => 3380,
            'prevTotalRevenue' => 40120000,
            'prevCompletedApps' => 2650,
            'totalAppChange' => 13.67,
            'revenueChange' => 12.78,
            'completedChange' => 12.45,
            'carouselMomTrendPct' => [
                'applications' => 6.4,
                'visit_pending' => -2.1,
                'visit_visited' => 4.8,
                'visit_recommended' => 5.5,
                'visit_not_recommended' => -1.2,
                'qabs' => 1.5,
                'institutes' => 3.2,
                'enrollment' => 4.1,
                'assessors' => 2.8,
                'convenors' => 1.9,
                'qualifications' => 2.2,
                'competencies' => 3.0,
                'government' => 1.1,
                'private' => 2.6,
            ],
            'registrationAdminKeyMetrics' => [
                'applications' => 14,
                'visit_pending' => 4,
                'visit_visited' => 7,
                'visit_recommended' => 7,
                'visit_not_recommended' => 0,
            ],
            'registrationAdminApplicationData' => [
                'total_institutes' => 7,
                'govt_institutes' => 2,
                'private_institutes' => 5,
                'institutes_change' => 0.0,
                'total_certificates' => 7,
                'registration_certificates' => 1,
                'affiliation_certificates' => 1,
                'registration_pending' => 5,
                'affiliation_pending' => 0,
                'total_fees' => 13,
                'fee_paid' => 11,
                'fee_pending' => 2,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function registrationGeoData(): array
    {
        return [
            'exportedAt' => now()->toIso8601String(),
            'districts' => [
                ['id' => 1, 'name' => 'Lahore', 'province' => 'Punjab', 'lat' => 31.5204, 'lng' => 74.3587, 'instituteCount' => 420],
                ['id' => 2, 'name' => 'Karachi', 'province' => 'Sindh', 'lat' => 24.8607, 'lng' => 67.0011, 'instituteCount' => 380],
                ['id' => 3, 'name' => 'Peshawar', 'province' => 'KP', 'lat' => 34.0151, 'lng' => 71.5249, 'instituteCount' => 142],
                ['id' => 4, 'name' => 'Quetta', 'province' => 'Baluchistan', 'lat' => 30.1798, 'lng' => 66.9750, 'instituteCount' => 118],
                ['id' => 5, 'name' => 'Islamabad', 'province' => 'ICT', 'lat' => 33.6844, 'lng' => 73.0479, 'instituteCount' => 34],
            ],
            'institutes' => [
                ['id' => 101, 'name' => 'NVQS Demo Technical Institute', 'district' => 'Lahore', 'lat' => 31.53, 'lng' => 74.35, 'type' => 'Private'],
                ['id' => 102, 'name' => 'Karachi Vocational Academy', 'district' => 'Karachi', 'lat' => 24.87, 'lng' => 67.03, 'type' => 'Private'],
                ['id' => 103, 'name' => 'Peshawar Institute of Technology', 'district' => 'Peshawar', 'lat' => 34.02, 'lng' => 71.53, 'type' => 'Government'],
            ],
            'tradeWise' => [
                ['trade' => 'Electrician', 'count' => 312],
                ['trade' => 'Plumbing', 'count' => 286],
                ['trade' => 'Auto Mechanics', 'count' => 254],
            ],
            'summary' => [
                'districtCount' => 5,
                'instituteCount' => 3,
                'tradeCount' => 3,
            ],
        ];
    }

    /**
     * @return \Illuminate\Support\Collection<int, object>
     */
    public static function liveActivities(int $limit = 25)
    {
        $items = [
            (object) [
                'activity_type' => DashboardActivityType::NEW_INSTITUTE_REGISTERED,
                'summary' => 'New institute registered · NVQS Demo Technical Institute',
                'created_at' => now()->subMinutes(12),
            ],
            (object) [
                'activity_type' => DashboardActivityType::VISIT_RECOMMENDATIONS_SUBMITTED,
                'summary' => 'Visit recommended · Skills Development Center Lahore',
                'created_at' => now()->subMinutes(45),
            ],
            (object) [
                'activity_type' => DashboardActivityType::FEE_CLASS_A_FULLY_PAID,
                'summary' => 'Fee challan paid · PKR 25,000 · Karachi Vocational Academy',
                'created_at' => now()->subHours(2),
            ],
            (object) [
                'activity_type' => DashboardActivityType::REGISTRATION_FORM_COMPLETE,
                'summary' => 'Registration form completed · Peshawar Institute of Technology',
                'created_at' => now()->subHours(5),
            ],
            (object) [
                'activity_type' => DashboardActivityType::APPLICATION_VERIFIED_BY_QAB,
                'summary' => 'Application verified by QAB · Quetta Skills Hub',
                'created_at' => now()->subHours(8),
            ],
            (object) [
                'activity_type' => DashboardActivityType::FEE_CLASS_B_FULLY_PAID,
                'summary' => 'Affiliation fee paid · Multan Training Institute',
                'created_at' => now()->subDay(),
            ],
        ];

        return collect(array_slice($items, 0, max(1, $limit)));
    }

    /**
     * @return array<string, mixed>
     */
    public static function nvqfDashboardData(): array
    {
        $path = public_path('data/nvqf-dashboard-data.json');
        if (! is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }
}

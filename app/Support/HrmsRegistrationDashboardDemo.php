<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Dummy payload for the registration_sys admin dashboard replica (HRMS dashboard v2).
 * Used where live registration tables/metrics are not available in HRMS.
 */
final class HrmsRegistrationDashboardDemo
{
    private const REGISTRATION_DASHBOARD_JSON = 'data/hrms-registration-dashboard-demo.json';
    private const PM_DASHBOARD_GEO_JSON = 'data/pm-dashboard-data.json';
    private const NVQF_DASHBOARD_JSON = 'data/nvqf-dashboard-data.json';

    /**
     * @return array<string, mixed>
     */
    private static function payload(): array
    {
        return self::loadJsonFromPublicPath(self::REGISTRATION_DASHBOARD_JSON);
    }

    /**
     * @return array<string, mixed>
     */
    private static function loadJsonFromPublicPath(string $relativePath): array
    {
        $path = public_path($relativePath);
        if (! is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<string, mixed>
     */
    public static function keyMetrics(): array
    {
        $keyMetrics = self::payload()['keyMetrics'] ?? [];

        return is_array($keyMetrics) ? $keyMetrics : [];
    }

    /**
     * Full Leaflet map contract (districts.institutes, region, application metrics, institute pins).
     *
     * @return array<string, mixed>
     */
    public static function registrationGeoData(): array
    {
        $fromPm = self::loadJsonFromPublicPath(self::PM_DASHBOARD_GEO_JSON);
        if (isset($fromPm['districts']) && is_array($fromPm['districts']) && $fromPm['districts'] !== []) {
            return $fromPm;
        }

        $geo = self::payload()['registrationGeoData'] ?? [];
        if (! is_array($geo)) {
            return [];
        }

        return self::normalizeRegistrationGeoData($geo);
    }

    /**
     * Map demo payloads that used instituteCount → institutes (Leaflet expects institutes).
     *
     * @param  array<string, mixed>  $geo
     * @return array<string, mixed>
     */
    private static function normalizeRegistrationGeoData(array $geo): array
    {
        $districts = $geo['districts'] ?? [];
        if (! is_array($districts)) {
            return $geo;
        }

        $geo['districts'] = array_map(static function ($row) {
            if (! is_array($row)) {
                return $row;
            }

            $institutes = (int) ($row['institutes'] ?? $row['instituteCount'] ?? 0);
            $row['institutes'] = $institutes;
            unset($row['instituteCount']);

            if (! isset($row['region']) || $row['region'] === '') {
                $row['region'] = (string) ($row['province'] ?? 'Unassigned');
            }

            foreach ([
                'newRegistration', 'renewal', 'affiliation', 'rplAssessment',
                'completed', 'pending', 'inProcess', 'recommended', 'notRecommended',
                'visited', 'visitPending', 'printed', 'certificatesPrinted', 'totalApplications',
                'population',
            ] as $metric) {
                if (! isset($row[$metric])) {
                    $row[$metric] = 0;
                }
            }

            if ((int) $row['totalApplications'] === 0) {
                $row['totalApplications'] = max(
                    $institutes,
                    (int) $row['newRegistration'] + (int) $row['renewal'] + (int) $row['affiliation']
                );
            }

            return $row;
        }, $districts);

        $institutes = $geo['institutes'] ?? [];
        if (is_array($institutes)) {
            $geo['institutes'] = array_map(static function ($row) {
                if (! is_array($row)) {
                    return $row;
                }

                $row['districtId'] = (int) ($row['districtId'] ?? 0);
                $row['province'] = (string) ($row['province'] ?? '');
                $row['type'] = (string) ($row['type'] ?? '—');
                $row['qab'] = (string) ($row['qab'] ?? '—');
                $row['appType'] = (string) ($row['appType'] ?? '—');
                $row['appStatus'] = (string) ($row['appStatus'] ?? 'Pending');
                $row['visitStatus'] = (string) ($row['visitStatus'] ?? '—');

                return $row;
            }, $institutes);
        }

        return $geo;
    }

    /**
     * @return \Illuminate\Support\Collection<int, object>
     */
    public static function liveActivities(int $limit = 25)
    {
        $items = self::payload()['liveActivities'] ?? [];
        if (! is_array($items)) {
            return collect();
        }

        return collect(array_slice($items, 0, max(1, $limit)))
            ->map(function ($activity) {
                $row = is_array($activity) ? $activity : [];

                return (object) [
                    'activity_type' => (string) ($row['activity_type'] ?? DashboardActivityType::REGISTRATION_FORM_COMPLETE),
                    'summary' => (string) ($row['summary'] ?? ''),
                    'created_at' => isset($row['created_at']) ? CarbonImmutable::parse((string) $row['created_at']) : now(),
                ];
            });
    }

    /**
     * @return array{active_visits:int,completed_visits:int}
     */
    public static function visitStats(): array
    {
        $stats = self::payload()['visitStats'] ?? [];
        if (! is_array($stats)) {
            return ['active_visits' => 0, 'completed_visits' => 0];
        }

        return [
            'active_visits' => (int) ($stats['active_visits'] ?? 0),
            'completed_visits' => (int) ($stats['completed_visits'] ?? 0),
        ];
    }

    /**
     * @return array{active_visits:int,completed_visits:int}
     */
    public static function assessorVisitStats(): array
    {
        $stats = self::payload()['assessorVisitStats'] ?? [];
        if (! is_array($stats)) {
            return ['active_visits' => 0, 'completed_visits' => 0];
        }

        return [
            'active_visits' => (int) ($stats['active_visits'] ?? 0),
            'completed_visits' => (int) ($stats['completed_visits'] ?? 0),
        ];
    }

    public static function convenorVisitCarouselMonthOverMonthTrendPct(): float
    {
        return (float) (self::payload()['convenorVisitCarouselMonthOverMonthTrendPct'] ?? 0.0);
    }

    public static function assessorVisitCarouselMonthOverMonthTrendPct(): float
    {
        return (float) (self::payload()['assessorVisitCarouselMonthOverMonthTrendPct'] ?? 0.0);
    }

    /**
     * @return array<string, mixed>
     */
    public static function nvqfDashboardData(): array
    {
        return self::loadJsonFromPublicPath(self::NVQF_DASHBOARD_JSON);
    }
}

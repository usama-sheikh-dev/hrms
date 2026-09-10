<?php



use App\Filament\Pages\Reports\HrmsReportAttendance;
use App\Support\HrmsOrganogram;
use App\Support\HrmsReportCatalog;
use App\Support\HrmsRouting;

use Illuminate\Support\Facades\Route;



/*

| Legacy HRMS URLs → canonical /admin/* paths (HrmsRouting + organogram standards).

*/

$legacyResourceRedirects = [

    'hrms-attendances' => HrmsRouting::RESOURCE_ATTENDANCES,

    'hrms-employees' => HrmsRouting::RESOURCE_EMPLOYEES,

    'hrms-designations' => HrmsRouting::RESOURCE_DESIGNATIONS,

    'hrms-departments' => HrmsRouting::RESOURCE_WINGS,
    'departments' => HrmsRouting::RESOURCE_WINGS,

    'hrms-jobs' => HrmsRouting::RESOURCE_JOBS,

    'hrms-leave-requests' => HrmsRouting::RESOURCE_LEAVE_REQUESTS,

];



foreach ($legacyResourceRedirects as $from => $to) {

    Route::permanentRedirect('/admin/'.$from.'/{path?}', '/admin/'.$to.'/{path?}')

        ->where('path', '.*');

}



Route::get('/admin/hrms-org-units', function () {

    $level = request()->query('level');

    $resolved = is_string($level) && $level !== ''

        ? (HrmsOrganogram::levelFromUrlSlug($level) ?? (array_key_exists($level, HrmsOrganogram::LEVEL_LABELS) ? $level : null))

        : null;

    $canonicalLevel = $resolved ?? HrmsOrganogram::LEVEL_WING;



    return redirect()->to(HrmsOrganogram::sidebarUrlForLevel($canonicalLevel), 301);

});



$redirectLegacyOrganogramPath = function (string $path) {

    $segments = explode('/', $path, 2);

    $levelSlug = $segments[0];

    $rest = $segments[1] ?? null;

    $resolved = HrmsOrganogram::levelFromUrlSlug($levelSlug);



    if ($resolved === null) {

        abort(404);

    }



    if (HrmsOrganogram::isNestedLevel($resolved)) {

        return redirect()->to(HrmsOrganogram::sidebarUrlForLevel($resolved), 301);

    }



    $target = '/admin/'.HrmsOrganogram::urlSlugForLevel($resolved);

    if ($rest !== null && $rest !== '') {

        $target .= '/'.$rest;

    }



    $query = request()->query();

    if ($query !== []) {

        $target .= '?'.http_build_query($query);

    }



    return redirect()->to($target, 301);

};



Route::get('/admin/hrms-org-units/{path}', $redirectLegacyOrganogramPath)->where('path', '.*');



Route::permanentRedirect('/admin/org-units', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_WING));



Route::get('/admin/org-units/{path}', $redirectLegacyOrganogramPath)->where('path', '.*');



Route::permanentRedirect('/admin/employees', '/admin/'.HrmsRouting::RESOURCE_EMPLOYEES);

Route::permanentRedirect('/admin/employees/{path}', '/admin/'.HrmsRouting::RESOURCE_EMPLOYEES.'/{path}')->where('path', '.*');

Route::permanentRedirect('/admin/heads', '/admin/head');

Route::permanentRedirect('/admin/heads/{path}', '/admin/head/{path}')->where('path', '.*');



Route::permanentRedirect('/admin/head/details/{record}', '/admin/head/{record}')->where('record', '[0-9]+');

Route::permanentRedirect('/admin/head/details/{record}/edit', '/admin/head/{record}/edit')->where('record', '[0-9]+');



foreach (['wing', 'section'] as $singular) {

    Route::permanentRedirect('/admin/'.$singular, '/admin/'.HrmsOrganogram::urlSlugForLevel(

        HrmsOrganogram::levelFromUrlSlug($singular) ?? HrmsOrganogram::LEVEL_WING

    ));

    Route::permanentRedirect('/admin/'.$singular.'/{path}', '/admin/'.HrmsOrganogram::urlSlugForLevel(

        HrmsOrganogram::levelFromUrlSlug($singular) ?? HrmsOrganogram::LEVEL_WING

    ).'/{path}')->where('path', '.*');

}



Route::permanentRedirect('/admin/sub-section-1', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1));

Route::permanentRedirect('/admin/sub-section-1/{path}', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1).'/{path}')->where('path', '.*');

Route::permanentRedirect('/admin/sub-section-2', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2));

Route::permanentRedirect('/admin/sub-section-2/{path}', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2).'/{path}')->where('path', '.*');

Route::permanentRedirect(
    '/admin/sections/'.HrmsOrganogram::URL_SEGMENT_SUB_SECTION_1,
    '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1)
);

Route::permanentRedirect(
    '/admin/sections/'.HrmsOrganogram::URL_SEGMENT_SUB_SECTION_1.'/{path}',
    '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1).'/{path}'
)->where('path', '.*');

Route::permanentRedirect(
    '/admin/sections/'.HrmsOrganogram::URL_SEGMENT_SUB_SECTION_2,
    '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2)
);

Route::permanentRedirect(
    '/admin/sections/'.HrmsOrganogram::URL_SEGMENT_SUB_SECTION_2.'/{path}',
    '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2).'/{path}'
)->where('path', '.*');

Route::permanentRedirect(
    '/admin/'.HrmsOrganogram::URL_SEGMENT_SUB_SECTION_1,
    '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1)
);

Route::permanentRedirect(
    '/admin/'.HrmsOrganogram::URL_SEGMENT_SUB_SECTION_1.'/{path}',
    '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1).'/{path}'
)->where('path', '.*');

Route::permanentRedirect(
    '/admin/'.HrmsOrganogram::URL_SEGMENT_SUB_SECTION_2,
    '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2)
);

Route::permanentRedirect(
    '/admin/'.HrmsOrganogram::URL_SEGMENT_SUB_SECTION_2.'/{path}',
    '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2).'/{path}'
)->where('path', '.*');

$canonicalRecordSuffix = function (string $level, string $pathAfterDetails): string {
    if ($pathAfterDetails === '') {
        return '';
    }

    $segments = explode('/', $pathAfterDetails, 2);
    $recordKey = $segments[0];
    $suffix = $segments[1] ?? null;

    if (preg_match('/^org-/', $recordKey) === 1) {
        $unit = HrmsOrganogram::resolveOrgUnitFromRouteKey($recordKey, $level);
        if ($unit) {
            $recordKey = (string) $unit->id;
        }
    }

    return $recordKey.($suffix !== null && $suffix !== '' ? '/'.$suffix : '');
};

$redirectLegacyNestedOrganogram = function (?string $path = null) use ($canonicalRecordSuffix) {
    $ss1 = HrmsOrganogram::URL_SEGMENT_SUB_SECTION_1;
    $ss2 = HrmsOrganogram::URL_SEGMENT_SUB_SECTION_2;
    $baseSs1 = '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1);
    $baseSs2 = '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2);

    if ($path === null || $path === '') {
        $target = $baseSs1;
    } else {
        $segments = explode('/', $path, 2);
        $first = $segments[0];
        $rest = $segments[1] ?? null;

        if ($first === $ss2) {
            $target = $baseSs2.($rest !== null && $rest !== '' ? '/'.$rest : '');
        } elseif ($first === 'details') {
            $suffix = $canonicalRecordSuffix(
                HrmsOrganogram::LEVEL_SUB_SECTION_1,
                $rest ?? ''
            );
            $target = $baseSs1.($suffix !== '' ? '/'.$suffix : '');
        } elseif (HrmsOrganogram::resolveOrgUnitFromRouteKey($first, HrmsOrganogram::LEVEL_SUB_SECTION_2) !== null) {
            if ($rest !== null && str_starts_with($rest, 'details/')) {
                $suffix = $canonicalRecordSuffix(
                    HrmsOrganogram::LEVEL_SUB_SECTION_2,
                    substr($rest, strlen('details/'))
                );
                $target = $baseSs2.($suffix !== '' ? '/'.$suffix : '');
            } else {
                $suffix = $canonicalRecordSuffix(
                    HrmsOrganogram::LEVEL_SUB_SECTION_2,
                    $first.($rest !== null && $rest !== '' ? '/'.$rest : '')
                );
                $target = $baseSs2.($suffix !== '' ? '/'.$suffix : '');
            }
        } elseif (HrmsOrganogram::resolveOrgUnitFromRouteKey($first, HrmsOrganogram::LEVEL_SUB_SECTION_1) !== null) {
            if ($rest !== null && str_starts_with($rest, 'details/')) {
                $suffix = $canonicalRecordSuffix(
                    HrmsOrganogram::LEVEL_SUB_SECTION_2,
                    substr($rest, strlen('details/'))
                );
                $target = $baseSs2.($suffix !== '' ? '/'.$suffix : '');
            } else {
                $target = $baseSs2;
            }
        } else {
            $target = $baseSs1.'/'.$path;
        }
    }

    $query = request()->query();
    if ($query !== []) {
        $target .= '?'.http_build_query($query);
    }

    return redirect()->to($target, 301);
};

Route::get('/admin/sections/{section}/sub-sections/{path?}', function (string $section, ?string $path = null) use ($redirectLegacyNestedOrganogram) {
    return $redirectLegacyNestedOrganogram($path);
})->where('path', '.*');

Route::get('/admin/sections/{section}/'.HrmsOrganogram::URL_SEGMENT_SUB_SECTION_1.'/{path?}', function (string $section, ?string $path = null) use ($redirectLegacyNestedOrganogram) {
    return $redirectLegacyNestedOrganogram($path);
})->where('path', '.*');

Route::get('/admin/sections/{section}/sub-sections/{sub_section}/sub-sections/{path?}', function (string $section, string $sub_section, ?string $path = null) use ($redirectLegacyNestedOrganogram) {
    $suffix = $sub_section;
    if ($path !== null && $path !== '') {
        $suffix .= '/'.$path;
    }

    return $redirectLegacyNestedOrganogram($suffix);
})->where('path', '.*');

Route::get('/admin/sections/{section}/'.HrmsOrganogram::URL_SEGMENT_SUB_SECTION_1.'/{sub_section}/'.HrmsOrganogram::URL_SEGMENT_SUB_SECTION_2.'/{path?}', function (string $section, string $sub_section, ?string $path = null) use ($redirectLegacyNestedOrganogram) {
    $suffix = $sub_section;
    if ($path !== null && $path !== '') {
        $suffix .= '/'.$path;
    }

    return $redirectLegacyNestedOrganogram($suffix);
})->where('path', '.*');

$redirectOrgUnitDetailsExternalId = function (string $targetPrefix, string $level, string $externalId, ?string $suffix = null) {
    $unit = HrmsOrganogram::resolveOrgUnitFromRouteKey($externalId, $level);

    if (! $unit) {
        abort(404);
    }

    $target = rtrim($targetPrefix, '/').'/'.$unit->id;
    if ($suffix !== null && $suffix !== '') {
        $target .= '/'.$suffix;
    }

    $query = request()->query();
    if ($query !== []) {
        $target .= '?'.http_build_query($query);
    }

    return redirect()->to($target, 301);
};

$ss1 = HrmsOrganogram::URL_SEGMENT_SUB_SECTION_1;
$ss2 = HrmsOrganogram::URL_SEGMENT_SUB_SECTION_2;
$orgExternalId = 'org-[a-z0-9\-]+';

Route::get('/admin/sections/'.$ss1.'/details/{externalId}', function (string $externalId) use ($redirectOrgUnitDetailsExternalId) {
    return $redirectOrgUnitDetailsExternalId(
        '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1),
        HrmsOrganogram::LEVEL_SUB_SECTION_1,
        $externalId
    );
})->where('externalId', $orgExternalId);

Route::get('/admin/sections/'.$ss1.'/details/{externalId}/edit', function (string $externalId) use ($redirectOrgUnitDetailsExternalId) {
    return $redirectOrgUnitDetailsExternalId(
        '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1),
        HrmsOrganogram::LEVEL_SUB_SECTION_1,
        $externalId,
        'edit'
    );
})->where('externalId', $orgExternalId);

Route::get('/admin/sections/'.$ss1.'/'.$ss2.'/{path?}', function (?string $path = null) {
    $target = '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2);
    if ($path !== null && $path !== '') {
        $target .= '/'.$path;
    }

    $query = request()->query();
    if ($query !== []) {
        $target .= '?'.http_build_query($query);
    }

    return redirect()->to($target, 301);
})->where('path', '.*');

Route::get('/admin/sections/'.$ss2.'/details/{externalId}', function (string $externalId) use ($redirectOrgUnitDetailsExternalId) {
    return $redirectOrgUnitDetailsExternalId(
        '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2),
        HrmsOrganogram::LEVEL_SUB_SECTION_2,
        $externalId
    );
})->where('externalId', $orgExternalId);

Route::get('/admin/sections/'.$ss2.'/details/{externalId}/edit', function (string $externalId) use ($redirectOrgUnitDetailsExternalId) {
    return $redirectOrgUnitDetailsExternalId(
        '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2),
        HrmsOrganogram::LEVEL_SUB_SECTION_2,
        $externalId,
        'edit'
    );
})->where('externalId', $orgExternalId);

Route::get('/admin/sections/details/{externalId}', function (string $externalId) use ($redirectOrgUnitDetailsExternalId) {
    return $redirectOrgUnitDetailsExternalId(
        '/admin/sections',
        HrmsOrganogram::LEVEL_SECTION,
        $externalId
    );
})->where('externalId', $orgExternalId);

Route::get('/admin/sections/details/{externalId}/edit', function (string $externalId) use ($redirectOrgUnitDetailsExternalId) {
    return $redirectOrgUnitDetailsExternalId(
        '/admin/sections',
        HrmsOrganogram::LEVEL_SECTION,
        $externalId,
        'edit'
    );
})->where('externalId', $orgExternalId);

Route::permanentRedirect('/admin/sections/details/{record}', '/admin/sections/{record}')->where('record', '[0-9]+');

Route::permanentRedirect('/admin/sections/details/{record}/edit', '/admin/sections/{record}/edit')->where('record', '[0-9]+');

Route::permanentRedirect('/admin/sections/'.$ss1.'/details/{record}', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1).'/{record}')->where('record', '[0-9]+');

Route::permanentRedirect('/admin/sections/'.$ss1.'/details/{record}/edit', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1).'/{record}/edit')->where('record', '[0-9]+');

Route::permanentRedirect('/admin/sections/'.$ss2.'/details/{record}', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2).'/{record}')->where('record', '[0-9]+');

Route::permanentRedirect('/admin/sections/'.$ss2.'/details/{record}/edit', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2).'/{record}/edit')->where('record', '[0-9]+');

Route::permanentRedirect('/admin/'.$ss1.'/details/{record}', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1).'/{record}')->where('record', '[0-9]+');

Route::permanentRedirect('/admin/'.$ss1.'/details/{record}/edit', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1).'/{record}/edit')->where('record', '[0-9]+');

Route::permanentRedirect('/admin/'.$ss2.'/details/{record}', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2).'/{record}')->where('record', '[0-9]+');

Route::permanentRedirect('/admin/'.$ss2.'/details/{record}/edit', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2).'/{record}/edit')->where('record', '[0-9]+');

Route::permanentRedirect('/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1).'/details/{record}', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1).'/{record}')->where('record', '[0-9]+');

Route::permanentRedirect('/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1).'/details/{record}/edit', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_1).'/{record}/edit')->where('record', '[0-9]+');

Route::permanentRedirect('/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2).'/details/{record}', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2).'/{record}')->where('record', '[0-9]+');

Route::permanentRedirect('/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2).'/details/{record}/edit', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SUB_SECTION_2).'/{record}/edit')->where('record', '[0-9]+');



// HR leave management moved; ESS leave portal keeps /admin/leave-requests.
Route::permanentRedirect('/admin/leave-requests/{path}', '/admin/'.HrmsRouting::RESOURCE_LEAVE_REQUESTS.'/{path}')
    ->where('path', '.+');

// Removed training module — legacy URLs redirect to dashboard.
Route::permanentRedirect('/admin/training', '/admin/dashboard');
Route::permanentRedirect('/admin/trainings', '/admin/dashboard');
Route::permanentRedirect('/admin/training-programs', '/admin/dashboard');

Route::permanentRedirect('/admin/appointment-types', '/admin/dashboard');
Route::permanentRedirect('/admin/appointment-types/{path}', '/admin/dashboard')->where('path', '.*');
Route::permanentRedirect('/admin/hrms-appointment-types', '/admin/dashboard');
Route::permanentRedirect('/admin/hrms-appointment-types/{path}', '/admin/dashboard')->where('path', '.*');
Route::permanentRedirect('/admin/employee-types', '/admin/dashboard');
Route::permanentRedirect('/admin/employee-types/{path}', '/admin/dashboard')->where('path', '.*');

foreach (HrmsRouting::legacyAdminPathRedirects() as $from => $to) {
    if ($from === $to) {
        continue;
    }

    Route::permanentRedirect('/admin/'.$from, '/admin/'.$to);

    Route::permanentRedirect('/admin/'.$from.'/{path}', '/admin/'.$to.'/{path}')

        ->where('path', '.*');

}



Route::permanentRedirect('/admin/recruitments/applications/{application}/employee-conversions', '/admin/'.HrmsRouting::RESOURCE_JOBS);

Route::get('/admin/recruitment/convert-application', function () {
    return redirect()->to(HrmsRouting::adminPath(HrmsRouting::RESOURCE_JOBS), 301);
});



Route::permanentRedirect('/admin/hrms', '/admin/dashboard');

$legacyAttendanceReportTabs = [
    'reports/daily-attendance' => HrmsReportAttendance::TAB_DAILY,
    'reports/late-arrivals' => HrmsReportAttendance::TAB_DAILY,
    'reports/absentees' => HrmsReportAttendance::TAB_DAILY,
    'reports/missing-checkout' => HrmsReportAttendance::TAB_DAILY,
];

foreach ($legacyAttendanceReportTabs as $path => $tab) {
    Route::get('/admin/'.$path, function () use ($tab) {
        return redirect()->to(HrmsReportAttendance::getUrl().'?tab='.$tab, 301);
    });
}

Route::permanentRedirect('/admin/reports/workforce-analytics', '/admin/'.HrmsReportCatalog::SLUG_EMPLOYEE_ANALYTICS);
Route::permanentRedirect('/admin/reports/workforce-analytics/{path}', '/admin/'.HrmsReportCatalog::SLUG_EMPLOYEE_ANALYTICS.'/{path}')
    ->where('path', '.*');


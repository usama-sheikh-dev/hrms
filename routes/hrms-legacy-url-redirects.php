<?php



use App\Support\HrmsOrganogram;

use App\Support\HrmsRouting;

use Illuminate\Support\Facades\Route;



/*

| Legacy HRMS URLs → canonical /admin/* paths (HrmsRouting + organogram standards).

*/

$legacyResourceRedirects = [

    'hrms-attendances' => HrmsRouting::RESOURCE_ATTENDANCES,

    'hrms-employees' => HrmsRouting::RESOURCE_EMPLOYEES,

    'hrms-designations' => HrmsRouting::RESOURCE_DESIGNATIONS,

    'hrms-departments' => HrmsRouting::RESOURCE_DEPARTMENTS,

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



foreach (['head', 'wing', 'section'] as $singular) {

    Route::permanentRedirect('/admin/'.$singular, '/admin/'.HrmsOrganogram::urlSlugForLevel(

        HrmsOrganogram::levelFromUrlSlug($singular) ?? HrmsOrganogram::LEVEL_WING

    ));

    Route::permanentRedirect('/admin/'.$singular.'/{path}', '/admin/'.HrmsOrganogram::urlSlugForLevel(

        HrmsOrganogram::levelFromUrlSlug($singular) ?? HrmsOrganogram::LEVEL_WING

    ).'/{path}')->where('path', '.*');

}



Route::permanentRedirect('/admin/sub-section-1', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SECTION));

Route::permanentRedirect('/admin/sub-section-1/{path}', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SECTION));

Route::permanentRedirect('/admin/sub-section-2', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SECTION));

Route::permanentRedirect('/admin/sub-section-2/{path}', '/admin/'.HrmsOrganogram::urlSlugForLevel(HrmsOrganogram::LEVEL_SECTION));

Route::get('/admin/sections/{section}/sub-sections/{sub_section}/sub-sections/{path?}', function (string $section, string $sub_section, ?string $path = null) {
    $target = '/admin/sections/'.$section.'/sub-sections/'.$sub_section;
    if ($path !== null && $path !== '') {
        $target .= '/'.$path;
    }

    $query = request()->query();
    if ($query !== []) {
        $target .= '?'.http_build_query($query);
    }

    return redirect()->to($target, 301);
})->where('path', '.*');



foreach (HrmsRouting::legacyAdminPathRedirects() as $from => $to) {

    Route::permanentRedirect('/admin/'.$from, '/admin/'.$to);

    Route::permanentRedirect('/admin/'.$from.'/{path}', '/admin/'.$to.'/{path}')

        ->where('path', '.*');

}



Route::get('/admin/recruitment/convert-application', function () {

    $application = request()->query('application');



    if ($application === null || $application === '') {

        return redirect()->to(HrmsRouting::adminPath(HrmsRouting::PAGE_RECRUITMENTS_PIPELINES), 301);

    }



    return redirect()->to(

        '/admin/'.str_replace(

            '{application}',

            (string) $application,

            HrmsRouting::PAGE_RECRUITMENTS_APPLICATION_EMPLOYEE_CONVERSIONS

        ),

        301

    );

});



Route::permanentRedirect('/admin/hrms', '/admin/dashboard');



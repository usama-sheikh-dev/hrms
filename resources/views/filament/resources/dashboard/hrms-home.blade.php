<div class="fi-hrms-shell hrms-ui-ref">
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <div class="box border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-hidden max-w-3xl">
                <div class="box-header border-b border-slate-100 bg-white px-4 py-4 md:px-6">
                    <h1 class="box-title mb-1 text-slate-800 font-semibold text-lg">{{ __('Human Resources') }}</h1>
                    <p class="text-sm text-slate-600 mb-0">{{ __('Choose a section to manage HR records, attendance, and leave.') }}</p>
                </div>
                <div class="box-body px-4 py-5 md:px-6 md:py-6">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-3">
                            <a href="{{ \App\Filament\Resources\HrmsDepartments\HrmsDepartmentResource::getUrl('index') }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3 text-slate-800 hover:bg-slate-50 transition-colors">
                                <span class="font-medium">{{ __('Departments') }}</span>
                                <span class="text-slate-400 text-sm" aria-hidden="true">→</span>
                            </a>
                        </li>
                        <li class="mb-3">
                            <a href="{{ \App\Filament\Resources\HrmsDesignations\HrmsDesignationResource::getUrl('index') }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3 text-slate-800 hover:bg-slate-50 transition-colors">
                                <span class="font-medium">{{ __('Designations') }}</span>
                                <span class="text-slate-400 text-sm" aria-hidden="true">→</span>
                            </a>
                        </li>
                        <li class="mb-3">
                            <a href="{{ \App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource::getUrl('index') }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3 text-slate-800 hover:bg-slate-50 transition-colors">
                                <span class="font-medium">{{ __('Employees') }}</span>
                                <span class="text-slate-400 text-sm" aria-hidden="true">→</span>
                            </a>
                        </li>
                        @if(\App\Support\Hrms::can(auth()->user(), 'HRMS_ATTENDANCE', 'read'))
                        <li class="mb-3">
                            <a href="{{ \App\Filament\Resources\HrmsAttendances\HrmsAttendanceResource::getUrl('index') }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3 text-slate-800 hover:bg-slate-50 transition-colors">
                                <span class="font-medium">{{ __('Attendance') }}</span>
                                <span class="text-slate-400 text-sm" aria-hidden="true">→</span>
                            </a>
                        </li>
                        @endif
                        @if(\App\Support\Hrms::can(auth()->user(), 'HRMS_LEAVE', 'read'))
                        <li class="mb-3">
                            <a href="{{ \App\Filament\Resources\HrmsLeaveRequests\HrmsLeaveRequestResource::getUrl('index') }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3 text-slate-800 hover:bg-slate-50 transition-colors">
                                <span class="font-medium">{{ __('Leave') }}</span>
                                <span class="text-slate-400 text-sm" aria-hidden="true">→</span>
                            </a>
                        </li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

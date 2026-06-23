@php
    use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
    use App\Support\HrmsEmployeeReportFilterCatalog;

    $employee = $this->getDetailEmployee();
@endphp

@if($this->detailEmployeeId && $employee)
    <div
        class="fixed inset-0 z-[200] flex items-center justify-center bg-black/50 p-4"
        wire:keydown.escape.window="$wire.closeEmployeeDetail()"
        wire:click="closeEmployeeDetail"
    >
        <div
            class="w-full max-w-2xl rounded-xl border border-slate-200 bg-white shadow-xl overflow-hidden"
            wire:click.stop
        >
            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4">
                <div class="min-w-0">
                    <h3 class="text-lg font-semibold text-slate-900 mb-1">{{ __('Employee details') }}</h3>
                    <p class="text-sm text-slate-600 mb-0">
                        {{ trim($employee->firstName.' '.$employee->lastName) }}
                        <span class="text-textmuted">({{ $employee->employeeCode }})</span>
                    </p>
                </div>
                <button
                    type="button"
                    class="ti-btn ti-btn-sm ti-btn-secondary btn-wave shrink-0"
                    wire:click="closeEmployeeDetail"
                    aria-label="{{ __('Close') }}"
                >
                    <i class="ri-close-line"></i>
                </button>
            </div>

            <div class="px-5 py-4">
                <dl class="hrms-detail-dl grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-5">
                    <x-hrms.detail-field :label="__('Centre')" :value="HrmsEmployeeReportFilterCatalog::centreLabel($employee)" />
                    <x-hrms.detail-field :label="__('Designation')" :value="$employee->designation?->name" />
                    <x-hrms.detail-field :label="__('BPS')" :value="HrmsEmployeeReportFilterCatalog::bpsLabel($employee)" />
                    <x-hrms.detail-field :label="__('Mode of appointment')" :value="HrmsEmployeeReportFilterCatalog::appointmentModeLabel($employee)" />
                    <x-hrms.detail-field :label="__('Employment type')" :value="$employee->employeeType?->name ?? __('Unassigned')" />
                    <x-hrms.detail-field :label="__('Status')">
                        @include('filament.pages.hrms-reports.partials.status-badge', ['status' => $employee->status])
                    </x-hrms.detail-field>
                    <x-hrms.detail-field :label="__('Reporting manager')" :colSpan="2">
                        @if($employee->manager)
                            {{ trim($employee->manager->firstName.' '.$employee->manager->lastName) }}
                            <span class="text-textmuted text-sm">({{ $employee->manager->employeeCode }})</span>
                        @else
                            —
                        @endif
                    </x-hrms.detail-field>
                    <x-hrms.detail-field :label="__('Email')" :colSpan="2">
                        @if(filled($employee->email))
                            <a href="mailto:{{ $employee->email }}" class="text-primary hover:underline break-all">{{ $employee->email }}</a>
                        @else
                            —
                        @endif
                    </x-hrms.detail-field>
                </dl>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 px-5 py-4">
                <a
                    href="{{ HrmsEmployeeResource::getUrl('view', ['record' => $employee]) }}"
                    class="ti-btn ti-btn-sm ti-btn-primary btn-wave"
                >
                    <i class="ri-external-link-line me-1"></i>{{ __('Open full profile') }}
                </a>
                <button type="button" class="ti-btn ti-btn-sm ti-btn-secondary btn-wave" wire:click="closeEmployeeDetail">
                    {{ __('Close') }}
                </button>
            </div>
        </div>
    </div>
@endif

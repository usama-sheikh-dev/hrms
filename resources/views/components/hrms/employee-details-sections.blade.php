@props([
    'employee',
    'roleLabel' => '—',
    'placementSteps' => [],
])

@php
    /** @var \App\Models\HrmsEmployee $employee */
    $isActive = $employee->isActive && $employee->status === 'active';
    $statusClasses = $isActive
        ? 'badge bg-success/10 text-success'
        : 'badge bg-secondary/10 text-secondary';
    $statusLabel = $isActive ? __('Active') : __('Inactive');
    $profileUrl = filled($employee->profilePhoto)
        ? asset('storage/'.$employee->profilePhoto)
        : null;
    $placementPath = \App\Support\HrmsEmployeeOrgPlacement::formatPlacementPath(
        $employee->orgHeadId,
        $employee->orgWingId,
        $employee->orgSectionId,
        $employee->orgSubSection1Id,
        $employee->orgSubSection2Id,
    );
    $hasServiceSection = filled($employee->empNumber)
        || filled($employee->specialization)
        || $employee->dateOfRetirement
        || $employee->domicileProvince
        || $employee->hrQualification;
@endphp

<div class="grid grid-cols-12 gap-5 hrms-employee-view-sections">
    {{-- Profile summary --}}
    <div class="col-span-12">
        <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-hidden hrms-employee-view-summary">
            <div class="box-body px-4 py-4 md:px-5 md:py-5">
                <div class="flex flex-col md:flex-row gap-5 md:gap-6">
                    @if($profileUrl)
                        <img src="{{ $profileUrl }}" alt="" class="hrms-employee-view-summary__photo shrink-0" />
                    @else
                        <div class="hrms-employee-view-summary__photo hrms-employee-view-summary__photo--placeholder shrink-0">
                            <i class="ri-user-line" aria-hidden="true"></i>
                        </div>
                    @endif
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
                            <div class="min-w-0">
                                <h1 class="hrms-employee-view-summary__name">{{ $employee->full_name ?: '—' }}</h1>
                                @if(filled($employee->employeeCode))
                                    <p class="hrms-employee-view-summary__code mb-0">
                                        <code>{{ $employee->employeeCode }}</code>
                                    </p>
                                @endif
                            </div>
                            <span class="{{ $statusClasses }}">{{ $statusLabel }}</span>
                        </div>
                        <dl class="hrms-detail-dl grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-x-4 gap-y-4">
                            <x-hrms.detail-field :label="__('NAVTTC role')" :value="$roleLabel" />
                            <x-hrms.detail-field :label="__('Designation')" :value="$employee->designation?->name" />
                            <x-hrms.detail-field :label="__('Job type')" :value="$employee->employeeType?->name" />
                            <x-hrms.detail-field :label="__('Reporting manager')" :value="$employee->manager?->full_name" />
                            <x-hrms.detail-field :label="__('Joining date')">
                                {{ $employee->joiningDate?->format('M j, Y') ?? '—' }}
                            </x-hrms.detail-field>
                            <x-hrms.detail-field :label="__('Email')">
                                @if(filled($employee->email))
                                    <a href="mailto:{{ $employee->email }}" class="text-primary hover:underline break-all">{{ $employee->email }}</a>
                                @else
                                    —
                                @endif
                            </x-hrms.detail-field>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-span-12 lg:col-span-6">
        <x-hrms.detail-panel :title="__('Personal information')">
            <dl class="hrms-detail-dl grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-5">
                <x-hrms.detail-field :label="__('Phone')" :value="$employee->phone" />
                <x-hrms.detail-field :label="__('CNIC')" :value="$employee->cnic" />
                <x-hrms.detail-field :label="__('Date of birth')">
                    {{ $employee->dateOfBirth?->format('M j, Y') ?? '—' }}
                </x-hrms.detail-field>
                <x-hrms.detail-field :label="__('Gender')">
                    {{ $employee->gender ? ucfirst($employee->gender) : '—' }}
                </x-hrms.detail-field>
                <x-hrms.detail-field :label="__('Duration')" :value="$employee->duration" />
                <x-hrms.detail-field :label="__('Address')" col-span="2">{{ $employee->address ?: '—' }}</x-hrms.detail-field>
            </dl>
        </x-hrms.detail-panel>
    </div>

    <div class="col-span-12 lg:col-span-6">
        <x-hrms.detail-panel :title="__('Job information')">
            <dl class="hrms-detail-dl grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-5">
                <x-hrms.detail-field :label="__('Employee code')" :value="$employee->employeeCode" />
                <x-hrms.detail-field :label="__('Job type')" :value="$employee->employeeType?->name" />
                <x-hrms.detail-field :label="__('Joining date')">
                    {{ $employee->joiningDate?->format('M j, Y') ?? '—' }}
                </x-hrms.detail-field>
                <x-hrms.detail-field :label="__('Reporting manager')" :value="$employee->manager?->full_name" />
                @if(filled($employee->empNumber))
                    <x-hrms.detail-field :label="__('Official employee number')" :value="$employee->empNumber" />
                @endif
            </dl>
        </x-hrms.detail-panel>
    </div>

    <div class="col-span-12 lg:col-span-6">
        <x-hrms.detail-panel :title="__('NAVTTC Role & HQ Organogram')">
            <dl class="hrms-detail-dl grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-5 mb-4">
                <x-hrms.detail-field :label="__('NAVTTC role')" :value="$roleLabel" />
                <x-hrms.detail-field :label="__('Designation / post')" :value="$employee->designation?->name" />
            </dl>
            @if(filled($placementPath))
                <p class="text-xs font-semibold text-slate-500 mb-2">{{ __('Organogram path') }}</p>
                <p class="text-sm font-medium text-slate-800 mb-4">{{ $placementPath }}</p>
            @endif
            @if(count($placementSteps) > 0)
                <ol class="hrms-employee-org-steps list-none ps-0 mb-0">
                    @foreach($placementSteps as $step)
                        <li class="hrms-employee-org-steps__item">
                            <span class="hrms-employee-org-steps__label">{{ $step['label'] }}</span>
                            <span class="hrms-employee-org-steps__value">{{ $step['name'] }}</span>
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="text-sm text-slate-500 mb-0">{{ __('No organogram placement recorded.') }}</p>
            @endif
        </x-hrms.detail-panel>
    </div>

    <div class="col-span-12 lg:col-span-6">
        <x-hrms.detail-panel :title="__('Official service and qualifications')">
            @if($hasServiceSection)
                <dl class="hrms-detail-dl grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-5">
                    <x-hrms.detail-field :label="__('Official employee number')" :value="$employee->empNumber" />
                    <x-hrms.detail-field :label="__('Specialization')" :value="$employee->specialization" />
                    <x-hrms.detail-field :label="__('Date of retirement')">
                        {{ $employee->dateOfRetirement?->format('M j, Y') ?? '—' }}
                    </x-hrms.detail-field>
                    <x-hrms.detail-field :label="__('Domicile (province)')" :value="$employee->domicileProvince?->provinceName" />
                    <x-hrms.detail-field :label="__('Qualification')" :value="$employee->hrQualification?->name" col-span="2" />
                </dl>
            @else
                <p class="text-sm text-slate-500 mb-0">{{ __('No official service or qualification details recorded.') }}</p>
            @endif
        </x-hrms.detail-panel>
    </div>

    <div class="col-span-12">
        <x-hrms.detail-panel :title="__('Supporting documents')">
            @if($employee->documents->isNotEmpty())
                <div class="data-table-wrapper table-bordered overflow-auto relative min-h-0">
                    <table class="ti-custom-table ti-striped-table ti-custom-table-hover w-full">
                        <thead class="bg-light border-b border-defaultborder">
                            <tr>
                                <th class="text-start text-defaulttextcolor">{{ __('Document type') }}</th>
                                <th class="text-start text-defaulttextcolor">{{ __('File name') }}</th>
                                <th class="text-start text-defaulttextcolor">{{ __('Uploaded') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($employee->documents as $doc)
                                <tr>
                                    <td class="text-start font-medium text-slate-800">{{ $doc->documentType }}</td>
                                    <td class="text-start text-slate-600">{{ $doc->fileName }}</td>
                                    <td class="text-start text-slate-600">{{ $doc->createdAt?->format('M j, Y') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-sm text-slate-500 mb-0">{{ __('No documents uploaded.') }}</p>
            @endif
        </x-hrms.detail-panel>
    </div>
</div>

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="$breadcrumbLabel" class="mb-4 pt-1" />

            <x-alert type="{{ $this->alertType }}" message="{{ $this->alertMessage }}" :dismissible="true" :autoDismiss="true" />

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        <div class="box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5 flex flex-wrap items-center justify-between gap-3">
                            <h5 class="box-title mb-0 text-slate-800 font-semibold text-base">{{ $boxTitle }}</h5>
                            <div class="flex items-center gap-2 shrink-0">
                                <label class="text-sm text-slate-600 me-1" for="onb-emp-select">Employee</label>
                                <select id="onb-emp-select" wire:model.live="employee" class="ti-form-select text-sm min-w-[16rem]">
                                    <option value="">— Select employee —</option>
                                    @foreach(($employees ?? collect()) as $e)
                                        <option value="{{ $e->id }}">{{ $e->lastName }}, {{ $e->firstName }} ({{ $e->employeeCode }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
                            @if(!$employee)
                                <p class="text-slate-500 py-6 text-center">Choose an employee to view their onboarding checklist.</p>
                            @else
                                @if($selectedEmployee)
                                    <p class="text-sm text-slate-600 mb-4">
                                        <span class="font-medium text-slate-800">{{ $selectedEmployee->firstName }} {{ $selectedEmployee->lastName }}</span>
                                        <span class="text-slate-400 mx-1">·</span>{{ $selectedEmployee->employeeCode }}
                                    </p>
                                @endif
                                <div class="data-table-wrapper table-bordered overflow-auto relative min-h-[120px]">
                                    <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                        <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                            <tr>
                                                <th class="text-start">Task</th>
                                                <th class="text-start">Status</th>
                                                <th class="text-start">Completed</th>
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse(($rows ?? collect()) as $row)
                                                <tr wire:key="onb-{{ $row->id }}">
                                                    <td class="text-start font-medium text-slate-800">{{ $row->task?->name ?? '—' }}</td>
                                                    <td class="text-start">
                                                        @if($row->status === 'completed')
                                                            <span class="badge bg-success/15 text-success rounded px-2 py-0.5 text-xs">Completed</span>
                                                        @else
                                                            <span class="badge bg-amber-500/15 text-amber-800 rounded px-2 py-0.5 text-xs">Pending</span>
                                                        @endif
                                                    </td>
                                                    <td class="text-start text-sm text-slate-600">
                                                        @if($row->completedAt)
                                                            {{ $row->completedAt->format('Y-m-d H:i') }}
                                                        @else
                                                            —
                                                        @endif
                                                    </td>
                                                    <td class="text-start">
                                                        @if(($canComplete ?? false) && $row->status !== 'completed')
                                                            <x-hrms.table-row-actions :dropdown-id="'dropdownOnb'.$row->id">
                                                                <li>
                                                                    <a
                                                                        href="javascript:void(0);"
                                                                        role="button"
                                                                        class="ti-dropdown-item text-success"
                                                                        wire:click.stop="markComplete({{ (int) $row->id }})"
                                                                    >
                                                                        <i class="ri-checkbox-circle-line me-2"></i>Mark complete
                                                                    </a>
                                                                </li>
                                                            </x-hrms.table-row-actions>
                                                        @elseif($row->status === 'completed')
                                                            <span class="text-textmuted text-sm">—</span>
                                                        @else
                                                            <span class="text-textmuted text-sm">—</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="4" class="text-center py-8 text-slate-500">No onboarding tasks (run seeders or convert a new hire).</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>

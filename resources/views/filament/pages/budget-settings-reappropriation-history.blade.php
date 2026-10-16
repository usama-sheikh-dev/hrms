{{-- Budget re-appropriation history for one allocation --}}
@php
    $listUrl = $listUrl ?? '#';
    $sectionLabel = $sectionLabel ?? __('Budget Settings');
    $historyTitle = $historyTitle ?? __('Re-appropriation history');
    $historyRows = $historyRows ?? collect();
    $budget = $budget ?? null;
    $allocation = $allocation ?? [];
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-budget-settings-history', 'hrms-record-view-page'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid ir-record-page px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb
                :current="__('Re-appropriation history')"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
                class="!mb-3"
            >
                <x-slot name="actions">
                    <a href="{{ $listUrl }}"
                       class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light">
                        <i class="ri-arrow-left-line me-1"></i>Back
                    </a>
                </x-slot>
            </x-reusable-page-breadcrumb>

            @include('filament.pages.partials.budget-record-header', [
                'budget' => $budget,
                'sectionLabel' => $sectionLabel,
                'allocation' => $allocation,
                'recordLabel' => __('Budget allocation'),
                'headerBadge' => __('History'),
            ])

            <div class="grid grid-cols-12 gap-x-6 gap-y-6 mt-4">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header">
                            <div class="box-title mb-0">{{ $historyTitle }}</div>
                        </div>
                        <div class="box-body">
                            <div class="table-bordered overflow-auto">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start">{{ __('Amount') }}</th>
                                            <th class="text-start">{{ __('Date') }}</th>
                                            <th class="text-start">{{ __('Remarks') }}</th>
                                            <th class="text-start">{{ __('Recorded') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($historyRows as $row)
                                            <tr wire:key="reapp-hist-{{ $row->id }}">
                                                <td class="tabular-nums">{{ number_format((float) $row->amount, 2) }}</td>
                                                <td>{{ $row->startDate?->format('d-m-Y') ?? '—' }}</td>
                                                <td>{{ filled($row->remarks) ? $row->remarks : '—' }}</td>
                                                <td>{{ $row->createdAt?->format('d-m-Y H:i') ?? '—' }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center py-4 text-muted">
                                                    {{ __('No re-appropriations recorded yet.') }}
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
    @include('partials.record-detail-styles')
</div>

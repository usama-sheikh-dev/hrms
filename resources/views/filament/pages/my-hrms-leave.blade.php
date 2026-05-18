{{-- Employee: current-year balances + recent leave request history --}}
<div class="fi-hrms-shell hrms-ui-ref">
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb current="My leave" class="mb-4 pt-1">
                <x-slot name="actions">
                    @if(filled($createLeaveUrl ?? null))
                        <a href="{{ $createLeaveUrl }}" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave shadow-sm">
                            <i class="ri-add-line me-1"></i>{{ __('New request') }}
                        </a>
                    @endif
                    @if(filled($fullHistoryUrl ?? null))
                        <a href="{{ $fullHistoryUrl }}" class="ti-btn ti-btn-secondary btn-wave shadow-sm ms-2">
                            <i class="ri-list-check me-1"></i>{{ __('Full history') }}
                        </a>
                    @endif
                </x-slot>
            </x-reusable-page-breadcrumb>

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-hidden mb-6">
                        <div class="box-header hrms-ref-panel-head border-b border-slate-100 px-4 py-3 md:px-5">
                            <h5 class="box-title mb-0 text-slate-800 font-semibold text-base">
                                {{ __('Leave balance') }} — {{ $balanceYear }}
                            </h5>
                            <p class="text-sm text-textmuted mb-0 mt-1">{{ __('Days remaining are after approved leave usage for this year.') }}</p>
                        </div>
                        <div class="box-body px-3 py-4 md:px-5 md:py-4">
                            <div class="table-responsive">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th class="text-start">{{ __('Type') }}</th>
                                            <th class="text-end">{{ __('Allocated') }}</th>
                                            <th class="text-end">{{ __('Used') }}</th>
                                            <th class="text-end">{{ __('Remaining') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($balanceRows as $row)
                                            <tr>
                                                <td class="font-medium">{{ $row['typeName'] }}</td>
                                                <td class="text-end">{{ $row['totalDays'] }}</td>
                                                <td class="text-end">{{ $row['usedDays'] }}</td>
                                                <td class="text-end">{{ $row['remainingDays'] }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center text-muted py-4">{{ __('No balance rows yet.') }}</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-hidden">
                        <div class="box-header hrms-ref-panel-head border-b border-slate-100 px-4 py-3 md:px-5">
                            <h5 class="box-title mb-0 text-slate-800 font-semibold text-base">{{ __('Recent requests') }}</h5>
                            <p class="text-sm text-textmuted mb-0 mt-1">{{ __('Latest 30 records. Use Full history for the complete list and filters.') }}</p>
                        </div>
                        <div class="box-body px-3 py-4 md:px-5 md:py-4">
                            <div class="table-responsive">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th class="text-start">{{ __('Type') }}</th>
                                            <th class="text-start">{{ __('From') }}</th>
                                            <th class="text-start">{{ __('To') }}</th>
                                            <th class="text-end">{{ __('Days') }}</th>
                                            <th class="text-start">{{ __('Status') }}</th>
                                            <th class="text-start">{{ __('Submitted') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($recentRequests as $req)
                                            @php
                                                $st = (string) ($req['status'] ?? '');
                                                $badgeClass = match ($st) {
                                                    'approved' => 'bg-success/10 text-success',
                                                    'pending' => 'bg-warning/10 text-warning',
                                                    'rejected' => 'bg-danger/10 text-danger',
                                                    'cancelled' => 'bg-slate-200 text-slate-700',
                                                    default => 'bg-secondary/10 text-secondary',
                                                };
                                            @endphp
                                            <tr>
                                                <td>{{ $req['typeName'] }}</td>
                                                <td>{{ $req['startDate'] ?? '—' }}</td>
                                                <td>{{ $req['endDate'] ?? '—' }}</td>
                                                <td class="text-end">{{ $req['totalDays'] ?? '—' }}</td>
                                                <td><span class="badge {{ $badgeClass }}">{{ ucfirst($st) }}</span></td>
                                                <td class="text-sm text-textmuted">{{ $req['createdAt'] ?? '—' }}</td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center text-muted py-4">{{ __('No leave requests yet.') }}</td>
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
</div>

@include('filament.resources.hrms.partials.livewire-page-tail')

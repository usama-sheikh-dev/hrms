{{-- Employee ESS leave — matches wireframe: balances + read-only records --}}
<div class="fi-hrms-shell hrms-ui-ref">
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb current="My leave" class="mb-4 pt-1">
                <x-slot name="actions">
                    @if(filled($fullHistoryUrl ?? null))
                        <a href="{{ $fullHistoryUrl }}" class="ti-btn ti-btn-secondary btn-wave shadow-sm">
                            <i class="ri-list-check me-1"></i>{{ __('All leave records') }}
                        </a>
                    @endif
                </x-slot>
            </x-reusable-page-breadcrumb>

            <p class="text-sm text-slate-600 mb-4">
                {{ __('Leave recorded by HR. Contact your directorate to update balances or dates.') }}
            </p>

            @if(count($balanceCards) > 0)
                <div class="grid grid-cols-12 gap-4 mb-6">
                    @foreach($balanceCards as $card)
                        <div class="col-span-12 sm:col-span-6 xl:col-span-3">
                            <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-4 flex gap-3 items-center">
                                <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                    <i class="{{ $card['icon'] }} text-lg"></i>
                                </span>
                                <div>
                                    <p class="text-xs font-semibold uppercase text-slate-500 mb-0">{{ $card['label'] }}</p>
                                    <p class="text-2xl font-bold text-slate-900 mb-0">{{ $card['remaining'] }}</p>
                                    <p class="text-xs text-slate-500 mb-0">{{ __('days left') }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-hidden">
                <div class="box-header hrms-ref-panel-head border-b border-slate-100 px-4 py-3 md:px-5">
                    <h5 class="box-title mb-0 text-slate-800 font-semibold text-base">{{ __('My leave records') }}</h5>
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
                                    <th class="text-start">{{ __('Reason / details') }}</th>
                                    <th class="text-start">{{ __('Attachment') }}</th>
                                    <th class="text-start">{{ __('Recorded') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentRequests as $req)
                                    <tr>
                                        <td class="font-medium">{{ $req['typeName'] }}</td>
                                        <td>{{ $req['startDate'] ?? '—' }}</td>
                                        <td>{{ $req['endDate'] ?? '—' }}</td>
                                        <td class="text-end">{{ $req['totalDays'] ?? '—' }}</td>
                                        <td class="text-sm">{{ $req['reason'] ?? '—' }}</td>
                                        <td class="text-sm">
                                            @if(filled($req['attachmentFileName'] ?? null))
                                                <i class="ri-attachment-2"></i> {{ $req['attachmentFileName'] }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="text-sm text-textmuted">
                                            {{ $req['recordedAt'] ?? '—' }}
                                            @if(filled($req['recordedByName'] ?? null))
                                                <div class="text-xs text-slate-500 mt-0.5">{{ __('by') }} {{ $req['recordedByName'] }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">
                                            {{ __('No leave on file yet. HR will add records when your leave is approved and entered in the system.') }}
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

@include('filament.resources.hrms.partials.livewire-page-tail')

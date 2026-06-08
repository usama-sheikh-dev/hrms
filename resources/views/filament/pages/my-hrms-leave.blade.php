{{-- Employee ESS leave — same shell / tables as HR leave list --}}
<div class="fi-hrms-shell hrms-ui-ref">
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="__('My leave')" class="mb-4 pt-1">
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
                <a href="{{ route('filament.admin.pages.dashboard') }}" class="text-primary hover:underline">{{ __('View balances on Dashboard') }}</a>
            </p>

            <div class="grid grid-cols-12 gap-6">
                <x-hrms.list-data-panel :title="__('My leave records')" class="col-span-12">
                    <table class="ti-custom-table ti-striped-table ti-custom-table-hover mb-0 w-full">
                        <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                            <tr>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Type') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('From') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('To') }}</th>
                                <th class="text-end text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Days') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Reason / details') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Attachment') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Status') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Recorded') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentRequests as $req)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <td class="font-medium">{{ $req['typeName'] }}</td>
                                    <td class="text-sm">{{ $req['startDate'] ?? '—' }}</td>
                                    <td class="text-sm">{{ $req['endDate'] ?? '—' }}</td>
                                    <td class="text-end text-sm tabular-nums">{{ $req['totalDays'] ?? '—' }}</td>
                                    <td class="text-sm">{{ $req['reason'] ?? '—' }}</td>
                                    <td class="text-sm">
                                        @if(filled($req['attachmentFileName'] ?? null))
                                            <i class="ri-attachment-2"></i> {{ $req['attachmentFileName'] }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>
                                        <x-hrms.status-badge :status="$req['status'] ?? 'approved'" domain="leave" />
                                    </td>
                                    <td class="text-sm text-textmuted">
                                        {{ $req['recordedAt'] ?? '—' }}
                                        @if(filled($req['recordedByName'] ?? null))
                                            <div class="text-xs text-textmuted mt-0.5">{{ __('by') }} {{ $req['recordedByName'] }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4">
                                        <p class="text-muted mb-0">
                                            {{ __('No leave on file yet. HR will add records when your leave is approved and entered in the system.') }}
                                        </p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-hrms.list-data-panel>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>

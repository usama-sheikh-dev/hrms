{{-- Employee ESS leave — same shell / tables as HR leave list --}}
<div class="fi-hrms-shell hrms-ui-ref">
    <div class="main-content app-content">
        <div class="container-fluid">
            <x-reusable-page-breadcrumb :current="__('My leave')">
                <x-slot name="actions">
                    @if(filled($createLeaveUrl ?? null))
                        <a href="{{ $createLeaveUrl }}" class="ti-btn ti-btn-primary btn-wave">
                            <i class="ri-add-line me-1"></i>{{ __('Submit leave request') }}
                        </a>
                    @endif
                    @if(filled($fullHistoryUrl ?? null))
                        <a href="{{ $fullHistoryUrl }}" class="ti-btn ti-btn-secondary btn-wave shadow-sm">
                            <i class="ri-list-check me-1"></i>{{ __('All leave records') }}
                        </a>
                    @endif
                </x-slot>
            </x-reusable-page-breadcrumb>

            <div class="grid grid-cols-12 gap-6">
                <x-hrms.list-data-panel :title="__('My leave records')" class="col-span-12">
                    <table class="ti-custom-table ti-striped-table ti-custom-table-hover mb-0 w-full">
                        <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                            <tr>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Type') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Date') }}</th>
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
                                    <td>
                                        <span class="badge {{ $req['typeBadgeClass'] ?? 'bg-secondary/10 text-secondary' }}">{{ $req['typeName'] }}</span>
                                    </td>
                                    <td class="text-sm whitespace-nowrap">{{ $req['dateRange'] ?? '—' }}</td>
                                    <td class="text-end text-sm tabular-nums">{{ $req['totalDays'] ?? '—' }}</td>
                                    <td class="text-sm">{{ filled($req['reason'] ?? null) ? $req['reason'] : '—' }}</td>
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
                                    <td colspan="7" class="text-center py-4">
                                        <p class="text-muted mb-0">
                                            {{ __('No leave on file yet. Use Submit leave request to apply.') }}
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

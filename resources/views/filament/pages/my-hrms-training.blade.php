<div class="fi-hrms-shell hrms-ui-ref">
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="__('My training')" class="mb-4 pt-1" />

            <p class="text-sm text-slate-600 mb-4">
                {{ __('Course catalogue, your nominations, and approved or completed enrollments.') }}
                <a href="{{ route('filament.admin.pages.dashboard') }}" class="text-primary hover:underline">{{ __('View training summary on Dashboard') }}</a>
            </p>

            @if(filled($flashMessage))
                <x-alert type="success" :message="$flashMessage" :dismissible="false" :autoDismiss="false" />
            @endif

            <div class="grid grid-cols-12 gap-6">
                <x-hrms.list-data-panel :title="__('My enrollments & nominations')" class="col-span-12">
                    <table class="ti-custom-table ti-striped-table ti-custom-table-hover mb-0 w-full">
                        <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                            <tr>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Course') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Provider') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Duration') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Nominated') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Schedule') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Status') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($enrollments as $row)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <td class="font-medium">{{ $row['title'] }}</td>
                                    <td class="text-sm">{{ $row['provider'] }}</td>
                                    <td class="text-sm">{{ $row['durationDays'] }} {{ __('day(s)') }}</td>
                                    <td class="text-sm">{{ $row['nominatedAt'] }}</td>
                                    <td class="text-sm">{{ $row['schedule'] }}</td>
                                    <td>
                                        <x-hrms.status-badge :status="$row['status']" :label="$row['statusLabel']" domain="training" />
                                    </td>
                                    <td>
                                        @if($row['canCancel'])
                                            <button type="button" wire:click="cancelNomination({{ $row['id'] }})" class="ti-btn ti-btn-sm ti-btn-secondary btn-wave">
                                                {{ __('Cancel') }}
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <p class="text-muted mb-0">{{ __('No training records yet. Nominate from the catalogue below.') }}</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-hrms.list-data-panel>

                <x-hrms.list-data-panel :title="__('Training catalogue')" class="col-span-12">
                    <x-slot name="filters">
                        <span class="text-sm text-textmuted shrink-0">
                            {{ trans_choice(':count course available|:count courses available', count($catalogue), ['count' => count($catalogue)]) }}
                        </span>
                    </x-slot>
                    <table class="ti-custom-table ti-striped-table ti-custom-table-hover mb-0 w-full">
                        <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                            <tr>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Course') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Provider') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Duration') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Seats') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Availability') }}</th>
                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($catalogue as $course)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <td class="font-medium">{{ $course['title'] }}</td>
                                    <td class="text-sm">{{ $course['provider'] }}</td>
                                    <td class="text-sm">{{ $course['durationDays'] }} {{ __('day(s)') }}</td>
                                    <td class="text-sm tabular-nums">{{ $course['seatsLabel'] }}</td>
                                    <td>
                                        @if($course['alreadyNominated'])
                                            <span class="badge bg-secondary/10 text-secondary rounded px-2 py-0.5 text-xs">{{ __('Nominated') }}</span>
                                        @elseif($course['isFull'])
                                            <span class="badge bg-secondary/10 text-secondary rounded px-2 py-0.5 text-xs">{{ __('Full') }}</span>
                                        @else
                                            <span class="badge bg-success/10 text-success rounded px-2 py-0.5 text-xs">{{ __('Open') }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($course['alreadyNominated'])
                                            <span class="text-sm text-textmuted">{{ __('Already nominated') }}</span>
                                        @elseif($course['isFull'])
                                            <span class="text-sm text-textmuted">{{ __('Full') }}</span>
                                        @else
                                            <button type="button" wire:click="nominateTraining({{ $course['id'] }})" class="ti-btn ti-btn-sm ti-btn-primary !border-0 btn-wave">
                                                {{ __('Nominate') }}
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4">
                                        <p class="text-muted mb-0">{{ __('No training programs available.') }}</p>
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

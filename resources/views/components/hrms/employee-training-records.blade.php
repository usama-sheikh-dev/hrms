@props([
    'employee',
    'fieldGrid' => 'hrms-detail-dl grid grid-cols-12 gap-x-6 gap-y-3',
    'cardClass' => 'rounded-lg border border-slate-200/80 bg-white p-3',
    'stackClass' => 'space-y-2',
])

@php
    /** @var \App\Models\HrmsEmployee $employee */
    $trainings = $employee->relationLoaded('trainings')
        ? $employee->trainings
        : $employee->trainings()->orderByDesc('dateFrom')->orderByDesc('id')->get();
    $firstKey = $trainings->isNotEmpty() ? (string) $trainings->first()->getKey() : '';
@endphp

@if($trainings->isNotEmpty())
    {{-- Nested ad-accordion panels (same pattern as edit Trainings + registration_sys multi-item accordion). --}}
    <div
        class="{{ $stackClass }} hrms-trainings-view-accordion"
        x-data="{
            openKey: @js($firstKey),
            toggle(key) {
                this.openKey = this.openKey === key ? '' : key;
            },
            isOpen(key) {
                return this.openKey === key;
            },
        }"
    >
        <div class="ad-accordion space-y-2">
            @foreach($trainings as $training)
                @php
                    $key = (string) $training->getKey();
                    $index = $loop->iteration;
                    $title = trim((string) ($training->title ?? ''));
                    $headerTitle = $title !== ''
                        ? __('Training :n — :title', ['n' => $index, 'title' => $title])
                        : __('Training :n', ['n' => $index]);
                    $locationLabel = $training->locationTypeLabel();
                    $from = $training->dateFrom?->format('d-m-Y');
                    $to = $training->dateTo?->format('d-m-Y');
                @endphp
                <div
                    wire:key="view-training-{{ $key }}"
                    class="ad-step hover:shadow-md transition-shadow duration-200 rounded-lg border border-slate-200 bg-white overflow-hidden"
                    :class="isOpen(@js($key)) ? 'is-open' : ''"
                >
                    <button
                        type="button"
                        class="ad-step-head w-full flex items-center gap-3 px-4 py-3 text-start hover:bg-slate-50/80 transition-colors"
                        @click="toggle(@js($key))"
                        :aria-expanded="isOpen(@js($key))"
                    >
                        <div class="ad-step-num inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary text-sm font-semibold">
                            {{ $index }}
                        </div>
                        <div class="ad-step-title-wrap min-w-0 flex-1">
                            <div class="ad-step-title text-sm font-semibold text-slate-900 truncate">{{ $headerTitle }}</div>
                            <div class="ad-step-sub text-xs text-slate-500 mt-0.5">
                                @if(filled($locationLabel) && $locationLabel !== '—')
                                    {{ $locationLabel }}
                                @else
                                    {{ __('Expand to view') }}
                                @endif
                                @if(filled($from) || filled($to))
                                    · {{ $from ?: '—' }} → {{ $to ?: '—' }}
                                @endif
                            </div>
                        </div>
                        <svg
                            class="ad-chevron h-5 w-5 shrink-0 text-slate-400 transition-transform duration-200"
                            :class="isOpen(@js($key)) ? 'rotate-180' : ''"
                            viewBox="0 0 24 24"
                            fill="none"
                            aria-hidden="true"
                        >
                            <path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>

                    <div x-show="isOpen(@js($key))" x-cloak class="ad-step-panel border-t border-slate-100">
                        <div class="ad-step-body-inner p-4">
                            <dl class="{{ $fieldGrid }}">
                                <x-hrms.detail-field :label="__('Title')" :value="$training->title" />
                                <x-hrms.detail-field :label="__('Location Type')" :value="$locationLabel" />
                                <x-hrms.detail-field :label="__('Organized by')" :value="$training->organizedBy" />
                                <x-hrms.detail-field :label="__('Country / City')" :value="$training->countryCity" />
                                <x-hrms.detail-field :label="__('From')" :value="$from" />
                                <x-hrms.detail-field :label="__('To')" :value="$to" />
                            </dl>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@else
    <p class="text-sm text-slate-500 mb-0">{{ __('No trainings recorded yet.') }}</p>
@endif

@props([
    'employee',
    'fieldGrid' => 'hrms-detail-dl grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-x-6 gap-y-3',
    'cardClass' => 'rounded-lg border border-slate-200/80 bg-slate-50/50 p-3',
    'stackClass' => 'space-y-2',
])

@php
    /** @var \App\Models\HrmsEmployee $employee */
    $trainings = $employee->relationLoaded('trainings')
        ? $employee->trainings
        : $employee->trainings()->get();
@endphp

@if($trainings->isNotEmpty())
    <div class="{{ $stackClass }}">
        @foreach($trainings as $training)
            <div class="{{ $cardClass }}" wire:key="view-training-{{ $training->getKey() }}">
                <dl class="{{ $fieldGrid }}">
                    <x-hrms.detail-field :label="__('Title')" :value="$training->title" />
                    <x-hrms.detail-field :label="__('Local / Foreign')" :value="$training->locationTypeLabel()" />
                    <x-hrms.detail-field :label="__('Organized by')" :value="$training->organizedBy" />
                    <x-hrms.detail-field :label="__('Country / City')" :value="$training->countryCity" />
                    <x-hrms.detail-field :label="__('From')" :value="$training->dateFrom?->format('d-m-Y')" />
                    <x-hrms.detail-field :label="__('To')" :value="$training->dateTo?->format('d-m-Y')" />
                </dl>
            </div>
        @endforeach
    </div>
@else
    <p class="text-sm text-slate-500 mb-0">{{ __('No trainings recorded yet.') }}</p>
@endif

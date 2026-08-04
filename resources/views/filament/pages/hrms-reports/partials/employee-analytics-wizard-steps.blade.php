@php
    $steps = [
        1 => __('Organization'),
        2 => __('Refine filters'),
        3 => __('Report'),
    ];
@endphp

<nav class="mb-6" aria-label="{{ __('Report steps') }}">
    <ol class="flex flex-wrap items-center gap-2 md:gap-3">
        @foreach($steps as $number => $label)
            @php
                $isCurrent = $this->wizardStep === $number;
                $isDone = $this->wizardStep > $number;
            @endphp
            <li class="flex items-center gap-2">
                <button
                    type="button"
                    wire:click="goToStep({{ $number }})"
                    @class([
                        'inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-sm font-medium transition-colors',
                        'border-primary bg-primary/10 text-primary' => $isCurrent,
                        'border-emerald-200 bg-emerald-50 text-emerald-700' => $isDone,
                        'border-slate-200 bg-white text-slate-600 hover:border-slate-300' => ! $isCurrent && ! $isDone,
                    ])
                >
                    <span @class([
                        'inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold',
                        'bg-primary text-white' => $isCurrent,
                        'bg-emerald-600 text-white' => $isDone,
                        'bg-slate-100 text-slate-600' => ! $isCurrent && ! $isDone,
                    ])>
                        @if($isDone)
                            <i class="ri-check-line"></i>
                        @else
                            {{ $number }}
                        @endif
                    </span>
                    <span>{{ $label }}</span>
                </button>
                @if(! $loop->last)
                    <i class="ri-arrow-right-s-line text-slate-300 hidden sm:inline" aria-hidden="true"></i>
                @endif
            </li>
        @endforeach
    </ol>
</nav>

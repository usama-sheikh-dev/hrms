@php
    $progressRootId = $progressRootId ?? 'nvqf-institute-progress';
    $paletteInlineStyle = $paletteInlineStyle ?? '';
    $stepTitles = $stepTitles ?? [
        'Profile Approved',
        'Application Submitted',
        'Visit Assigned',
        'Recommended',
        'Certificate',
    ];
    $steps = [
        1 => [
            'title' => $stepTitles[0] ?? 'Profile Approved',
            'state' => $progress['profile_approved_state'] ?? 'pending',
            'isCompleted' => ($progress['profile_approved'] ?? 0) > 0,
            'paletteIndex' => 1,
            'progressKey' => 'profile_approved',
            'stateKey' => 'profile_approved_state',
        ],
        2 => [
            'title' => $stepTitles[1] ?? 'Application Submitted',
            'state' => $progress['application_submitted_state'] ?? 'pending',
            'isCompleted' => ($progress['application_submitted'] ?? 0) > 0,
            'paletteIndex' => 5,
            'progressKey' => 'application_submitted',
            'stateKey' => 'application_submitted_state',
        ],
        3 => [
            'title' => $stepTitles[2] ?? 'Visit Assigned',
            'state' => $progress['visit_assigned_state'] ?? 'pending',
            'isCompleted' => ($progress['visit_assigned'] ?? 0) > 0,
            'paletteIndex' => 3,
            'progressKey' => 'visit_assigned',
            'stateKey' => 'visit_assigned_state',
        ],
        4 => [
            'title' => $stepTitles[3] ?? 'Recommended',
            'state' => $progress['recommended_state'] ?? 'pending',
            'isCompleted' => ($progress['recommended'] ?? 0) > 0,
            'paletteIndex' => 4,
            'progressKey' => 'recommended',
            'stateKey' => 'recommended_state',
        ],
        5 => [
            'title' => $stepTitles[4] ?? 'Certificate',
            'state' => $progress['certificate_state'] ?? 'pending',
            'isCompleted' => ($progress['certificate'] ?? 0) > 0,
            'paletteIndex' => 6,
            'progressKey' => 'certificate',
            'stateKey' => 'certificate_state',
        ],
    ];
@endphp

@once
    @php
        if (! function_exists('nvqfProgressStepClasses')) {
            function nvqfProgressStepClasses(string $state): string
            {
                $classes = 'wizard-step flex flex-col items-center relative';

                if ($state === 'completed') {
                    $classes .= ' completed';
                } elseif ($state === 'in_progress') {
                    $classes .= ' in-progress';
                } else {
                    $classes .= ' pending';
                }

                return $classes;
            }

            function nvqfProgressStepIcon(string $state, bool $isCompleted): string
            {
                if ($state === 'completed') {
                    return '<i class="ri-check-line text-white"></i>';
                }
                if ($state === 'in_progress') {
                    return '<i class="ri-loader-4-line animate-spin text-white"></i>';
                }

                return '<span class="text-defaulttextcolor dark:text-white">'.($isCompleted ? '✓' : '').'</span>';
            }

            function nvqfProgressStepCircleClasses(string $state, int $paletteIndex): string
            {
                $classes = 'wizard-step-circle w-12 h-12 rounded-full flex items-center justify-center text-lg font-semibold transition-all duration-300';

                if ($state === 'completed' || $state === 'in_progress') {
                    $classes .= ' nvqf-palette-bg-'.$paletteIndex.' text-white';
                    if ($state === 'in_progress') {
                        $classes .= ' progress-in-progress';
                    }
                } else {
                    $classes .= ' bg-gray-200 dark:bg-light text-defaulttextcolor dark:text-white';
                }

                return $classes;
            }

            function nvqfProgressStepPaletteRgbVar(int $paletteIndex): string
            {
                return '--nvqf-palette-'.$paletteIndex.'-rgb';
            }

            function nvqfProgressDetailBarColor(string $state, int $paletteIndex): string
            {
                if ($state === 'completed' || $state === 'in_progress') {
                    return 'nvqf-palette-bg-'.$paletteIndex;
                }

                return 'bg-gray-200 dark:bg-light';
            }

            function nvqfProgressStatusLabel(string $state): string
            {
                return match ($state) {
                    'completed' => 'Completed',
                    'in_progress' => 'In Progress',
                    default => 'Pending',
                };
            }

            function nvqfProgressBarWidth(string $state, int $currentProgress): int
            {
                if ($state === 'completed') {
                    return 100;
                }
                if ($state === 'in_progress') {
                    return max($currentProgress, 10);
                }

                return 0;
            }
        }
    @endphp
@endonce

<div
    id="{{ $progressRootId }}"
    class="nvqf-institute-progress"
    data-nvqf-institute-progress-root
    @if($paletteInlineStyle) style="{{ $paletteInlineStyle }}" @endif
>
    <div class="wizard-progress-container mb-0">
        <div class="wizard-progress-steps flex items-start justify-between relative">
            @foreach($steps as $stepNum => $step)
                <div class="{{ nvqfProgressStepClasses($step['state']) }}" style="flex: 1; max-width: 20%; position: relative; --nvqf-step-palette-rgb: var({{ nvqfProgressStepPaletteRgbVar($step['paletteIndex']) }});">
                    <div class="{{ nvqfProgressStepCircleClasses($step['state'], $step['paletteIndex']) }}">
                        {!! nvqfProgressStepIcon($step['state'], $step['isCompleted']) !!}
                    </div>
                    <div class="mt-2 text-center">
                        <p class="text-xs font-semibold mb-1 {{ in_array($step['state'], ['completed', 'in_progress'], true) ? 'nvqf-palette-text-'.$step['paletteIndex'] : 'text-gray-500 dark:text-white/50' }}">
                            {{ $step['title'] }}
                        </p>
                        <p class="text-[0.625rem] text-gray-400 dark:text-white/30">
                            {{ nvqfProgressStatusLabel($step['state']) }}
                        </p>
                    </div>
                    @if($stepNum < 5)
                        @php
                            $nextStepState = $steps[$stepNum + 1]['state'] ?? 'pending';
                            $connectorFilled = ($step['state'] === 'completed') || ($step['state'] === 'in_progress' && $nextStepState !== 'pending');
                        @endphp
                        <div class="wizard-connector {{ $connectorFilled ? 'nvqf-palette-bg-'.$step['paletteIndex'] : 'bg-gray-200 dark:bg-light' }}" style="position: absolute; top: 24px; left: calc(50% + 24px); width: calc(100% - 48px); height: 2px; z-index: 0;"></div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
        <div class="border border-defaultborder dark:border-defaultborder/10 p-4 rounded-md">
            @foreach([$steps[1], $steps[2], $steps[3]] as $index => $step)
                @php
                    $state = $progress[$step['stateKey']] ?? 'pending';
                    $value = (int) ($progress[$step['progressKey']] ?? 0);
                    $width = nvqfProgressBarWidth($state, $value);
                    $isLast = $index === 2;
                @endphp
                <p class="text-[0.75rem] font-semibold mb-0 text-[#8c9097] dark:text-white/50">
                    {{ $step['title'] }}
                    <span class="ltr:float-right rtl:float-left text-[0.625rem] font-normal">
                        @if($state === 'in_progress')
                            <span class="nvqf-palette-text-{{ $step['paletteIndex'] }}"><i class="ri-loader-4-line animate-spin"></i> In Progress</span>
                        @else
                            {{ nvqfProgressStatusLabel($state) }}
                        @endif
                    </span>
                </p>
                <div class="progress progress-xs {{ $isLast ? 'mb-0' : 'mb-4' }} progress-animate" role="progressbar" aria-valuenow="{{ $width }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar {{ nvqfProgressDetailBarColor($state, $step['paletteIndex']) }}" style="width: {{ $width }}%"></div>
                </div>
            @endforeach
        </div>

        <div class="border border-defaultborder dark:border-defaultborder/10 p-4 rounded-md">
            @foreach([$steps[4], $steps[5]] as $index => $step)
                @php
                    $state = $progress[$step['stateKey']] ?? 'pending';
                    $value = (int) ($progress[$step['progressKey']] ?? 0);
                    $width = nvqfProgressBarWidth($state, $value);
                    $isLast = $index === 1;
                @endphp
                <p class="text-[0.75rem] font-semibold mb-0 text-[#8c9097] dark:text-white/50">
                    {{ $step['title'] }}
                    <span class="ltr:float-right rtl:float-left text-[0.625rem] font-normal">
                        @if($state === 'in_progress')
                            <span class="nvqf-palette-text-{{ $step['paletteIndex'] }}"><i class="ri-loader-4-line animate-spin"></i> In Progress</span>
                        @else
                            {{ nvqfProgressStatusLabel($state) }}
                        @endif
                    </span>
                </p>
                <div class="progress progress-xs {{ $isLast ? 'mb-0' : 'mb-4' }} progress-animate" role="progressbar" aria-valuenow="{{ $width }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar {{ nvqfProgressDetailBarColor($state, $step['paletteIndex']) }}" style="width: {{ $width }}%"></div>
                </div>
            @endforeach
        </div>
    </div>
</div>

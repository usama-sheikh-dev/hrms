{{--
    Stacked bar + table (TTC/TVET, or custom rows e.g. Male/Female).
    Optional: $distributionCardTitle, $distributionData (associative label => count).
    Omitted: defaults to Institute Type Distribution + TTC/TVET demo (Registration Admin row).
--}}
@php
    $distributionCardTitle = $distributionCardTitle ?? 'Institute Type Distribution';
    $instituteTypeDistribution = $distributionData ?? [
        'TTC (BEOE Institutes)' => 5,
        'TVET Training Institutes' => 15,
    ];
    $totalInstituteTypes = array_sum($instituteTypeDistribution);
    $instituteTypePercentages = [];
    foreach ($instituteTypeDistribution as $type => $count) {
        $instituteTypePercentages[$type] = $totalInstituteTypes > 0 ? ($count / $totalInstituteTypes) * 100 : 0;
    }
    $instituteTypePaletteMap = $distributionPaletteMap ?? [
        'TTC (BEOE Institutes)' => 4,
        'TVET Training Institutes' => 6,
        'Male' => 4,
        'Female' => 5,
    ];
    $instituteTypePaletteFallback = [3, 4, 5, 6, 7, 8];
    $instituteTypePaletteBg = [
        1 => 'nvqf-palette-bg-1',
        2 => 'nvqf-palette-bg-2',
        3 => 'nvqf-palette-bg-3',
        4 => 'nvqf-palette-bg-4',
        5 => 'nvqf-palette-bg-5',
        6 => 'nvqf-palette-bg-6',
        7 => 'nvqf-palette-bg-7',
        8 => 'nvqf-palette-bg-8',
    ];
@endphp
<div class="box overflow-hidden flex flex-col shrink-0 mb-3">
    <div class="box-header justify-between pb-1 shrink-0">
        <div class="box-title flex items-center gap-2">
            {{ $distributionCardTitle }}
        </div>
    </div>
    <div class="box-body p-0 flex-1 flex flex-col min-h-0">
        <div class="p-4 pb-0 shrink-0">
            <div class="progress-stacked progress-sm mb-3 flex gap-1">
                @php $idx = 0; @endphp
                @foreach($instituteTypePercentages as $type => $percent)
                    @php
                        $paletteIdx = $instituteTypePaletteMap[$type] ?? $instituteTypePaletteFallback[$idx % count($instituteTypePaletteFallback)];
                        $barClass = $instituteTypePaletteBg[$paletteIdx] ?? 'nvqf-palette-bg-1';
                    @endphp
                    <div class="progress-bar {{ $barClass }} {{ $idx == 0 ? '' : '!rounded-none' }} {{ $idx == count($instituteTypePercentages) - 1 ? '!rounded-tr-md !rounded-br-md' : '' }}" style="width: {{ $percent }}%" role="progressbar" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"></div>
                    @php $idx++; @endphp
                @endforeach
            </div>
            <div class="flex items-center justify-between mb-2">
                <div>Total</div>
                <div class="h6 mb-0"><span class="text-success me-2 text-[11px]">{{ number_format($totalInstituteTypes) }}</span></div>
            </div>
        </div>
        <div class="table-responsive top-categories">
            <table class="table text-nowrap">
                <tbody>
                    @php $idx = 0; @endphp
                    @foreach($instituteTypeDistribution as $type => $count)
                        @php
                            $percent = $totalInstituteTypes > 0 ? ($count / $totalInstituteTypes) * 100 : 0;
                            $isLast = $type === array_key_last($instituteTypeDistribution);
                            $paletteIdx = $instituteTypePaletteMap[$type] ?? $instituteTypePaletteFallback[$idx % count($instituteTypePaletteFallback)];
                        @endphp
                        <tr class="{{ !$isLast ? 'border-b border-defaultborder dark:border-defaultborder/10' : '' }}">
                            <td><span class="font-medium">{{ $type }}</span></td>
                            <td><span class="font-medium">{{ number_format($count) }}</span></td>
                            <td class="text-center"><span class="text-textmuted dark:text-textmuted/50 text-xs">{{ number_format($percent, 1) }}%</span></td>
                            <td class="!text-end"><span class="badge nvqf-distribution-badge" data-palette-index="{{ $paletteIdx }}">{{ number_format($percent, 1) }}%</span></td>
                        </tr>
                        @php $idx++; @endphp
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

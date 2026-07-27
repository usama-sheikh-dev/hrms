{{-- CBT&A vs RPL summary counts (institute user; stacked under Institute Type Distribution) --}}
@php
    $cbtaRpl = $cbtaRpl ?? ['CBT&A' => 0, 'RPL' => 0];
@endphp
<div class="box overflow-hidden shrink-0">
    <div class="box-header">
        <div class="box-title">CBT&A vs RPL Assessments</div>
    </div>
    <div class="box-body">
        <div class="flex flex-col gap-3">
            <div class="flex items-center justify-between p-3 rounded-lg nvqf-palette-bg-5">
                <span class="font-medium text-white">CBT&A</span>
                <span class="font-semibold text-white text-xl">{{ number_format($cbtaRpl['CBT&A'] ?? 0) }}</span>
            </div>
            <div class="flex items-center justify-between p-3 rounded-lg nvqf-palette-bg-6">
                <span class="font-medium text-white">RPL</span>
                <span class="font-semibold text-white text-xl">{{ number_format($cbtaRpl['RPL'] ?? 0) }}</span>
            </div>
        </div>
    </div>
</div>

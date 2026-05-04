@props([
    'previewData' => null,
])

@php
    // Phase 3: Score Preview Panel for Institute Users
    // This component shows auto-calculated marks and improvement hints (read-only)
    $user = auth()->user();
    if (!$user || !$user->hasRole('user')) {
        return;
    }

    if (!is_array($previewData) || !($previewData['success'] ?? false)) {
        return;
    }
@endphp

@if(isset($previewData['success']) && $previewData['success'])
    <div class="col-span-12 mb-4">
        <div class="box border-primary/20 dark:border-primary/10">
            <div class="box-header bg-primary/5 dark:bg-primary/10">
                <div class="box-title text-primary dark:text-primary">
                    <i class="ri-bar-chart-line me-2"></i>Your Score Preview
                </div>
            </div>
            <div class="box-body">
                <!-- Header Summary -->
                <div class="grid grid-cols-12 gap-4 mb-4">
                    <div class="col-span-12 md:col-span-4">
                        <div class="text-sm text-textmuted">Auto Obtained</div>
                        <div class="text-2xl font-bold text-primary">
                            {{ $previewData['autoObtainedMarks'] ?? 0 }}
                        </div>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <div class="text-sm text-textmuted">Auto Possible</div>
                        <div class="text-2xl font-bold text-textmuted">
                            {{ $previewData['autoPossibleMarks'] ?? 0 }}
                        </div>
                    </div>
                    <div class="col-span-12 md:col-span-4">
                        <div class="text-sm text-textmuted">Progress</div>
                        @php
                            $obtained = (int) ($previewData['autoObtainedMarks'] ?? 0);
                            $possible = (int) ($previewData['autoPossibleMarks'] ?? 0);
                            $percentage = $possible > 0 ? round(($obtained / $possible) * 100) : 0;
                        @endphp
                        <div class="flex items-center gap-2">
                            <div class="flex-1 bg-light dark:bg-bodybg rounded-full h-2">
                                <div class="bg-primary h-2 rounded-full transition-all" style="width: {{ $percentage }}%"></div>
                            </div>
                            <span class="text-sm font-semibold">{{ $percentage }}%</span>
                        </div>
                    </div>
                </div>

                <!-- Notice -->
                <div class="alert alert-info mb-4">
                    <i class="ri-information-line me-2"></i>
                    <span class="text-sm">
                        These are provisional system marks based on your submitted data. Final evaluation may include visit-based assessment.
                    </span>
                </div>

                <!-- Improvement Hints -->
                @if(!empty($previewData['improvementHints']))
                    <div class="mb-4">
                        <h6 class="font-semibold mb-2">
                            <i class="ri-lightbulb-line me-2 text-warning"></i>Improve Your Score
                        </h6>
                        <div class="space-y-2">
                            @foreach($previewData['improvementHints'] as $hint)
                                <div class="flex items-start gap-3 p-3 bg-light dark:bg-bodybg rounded-md border border-defaultborder dark:border-defaultborder/10">
                                    <div class="flex-1">
                                        <div class="font-medium text-sm">{{ $hint['criterionTitle'] ?? '' }}</div>
                                        <div class="text-xs text-textmuted mt-1">{{ $hint['hint'] ?? '' }}</div>
                                        @if(isset($hint['specificHint']))
                                            <div class="text-xs text-textmuted mt-1">{{ $hint['specificHint'] }}</div>
                                        @endif
                                    </div>
                                    <div class="text-right">
                                        <div class="text-xs text-textmuted">Potential Gain</div>
                                        <div class="font-semibold text-success">+{{ $hint['potentialGain'] ?? 0 }} marks</div>
                                        @if(isset($hint['step']))
                                            <button 
                                                type="button"
                                                class="ti-btn ti-btn-sm ti-btn-primary btn-wave mt-2"
                                                onclick="
                                                    const event = new CustomEvent('step-changed', { detail: { step: '{{ $hint['step'] }}' } });
                                                    window.dispatchEvent(event);
                                                ">
                                                <i class="ri-arrow-right-line me-1"></i>Go to Step
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Per-Section Breakdown (Collapsible) -->
                @if(!empty($previewData['computedCriteria']))
                    <div class="mt-4">
                        <h6 class="font-semibold mb-2">
                            <i class="ri-file-list-line me-2"></i>Breakdown by Section
                        </h6>
                        <div class="space-y-2">
                            @php
                                // Group criteria by section (extract section code from criterion code)
                                $sections = [];
                                foreach ($previewData['computedCriteria'] as $criterion) {
                                    $code = $criterion['code'] ?? '';
                                    $sectionCode = preg_match('/^([A-Z]+)/', $code, $matches) ? $matches[1] : 'Other';
                                    if (!isset($sections[$sectionCode])) {
                                        $sections[$sectionCode] = ['total' => 0, 'max' => 0, 'criteria' => []];
                                    }
                                    $sections[$sectionCode]['total'] += (int) ($criterion['scoreAwarded'] ?? 0);
                                    $sections[$sectionCode]['max'] += (int) ($criterion['maxMarks'] ?? 0);
                                    $sections[$sectionCode]['criteria'][] = $criterion;
                                }
                            @endphp
                            @foreach($sections as $sectionCode => $sectionData)
                                <div class="p-2 bg-light dark:bg-bodybg rounded border border-defaultborder dark:border-defaultborder/10">
                                    <div class="flex items-center justify-between">
                                        <span class="font-medium text-sm">Section {{ $sectionCode }}</span>
                                        <span class="text-sm">
                                            <span class="font-semibold">{{ $sectionData['total'] }}</span>
                                            <span class="text-textmuted"> / {{ $sectionData['max'] }}</span>
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endif

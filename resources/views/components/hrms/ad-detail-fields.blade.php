@props([
    'fields' => [],
    'employee' => null,
    'groupLabel' => null,
    'emptyValue' => null,
])

@php
    $emptyValue = $emptyValue ?? __('Not Provided');
    $groupLabel = $groupLabel ?? __('Details');

    $isMissing = static function (mixed $value, ?string $emptyValue = null): bool {
        if ($value === null || $value === false) {
            return true;
        }
        $text = trim((string) $value);
        if ($text === '') {
            return true;
        }
        $emptyTokens = array_filter([
            'Not Provided',
            'N/A',
            '—',
            '-',
            $emptyValue,
            __('Not Provided'),
            __('N/A'),
        ]);

        return in_array($text, $emptyTokens, true);
    };

    $visibleFields = collect($fields)
        ->filter(fn (array $field): bool => ! array_key_exists('visible', $field) || $field['visible'])
        ->values();

    $providedCount = 0;
    foreach ($visibleFields as $field) {
        $key = $field['key'] ?? null;
        if ($key === 'profile_photo') {
            if (filled($employee?->profilePhoto)) {
                $providedCount++;
            }
            continue;
        }
        if (! $isMissing($field['value'] ?? null, $emptyValue)) {
            $providedCount++;
        }
    }
    $totalCount = $visibleFields->count();
@endphp

<div class="ad-group-block">
    <span class="ad-group-tab">
        <span>{{ $groupLabel }}</span>
        <span class="n">{{ $providedCount }}/{{ $totalCount }}</span>
    </span>

    @if($visibleFields->isEmpty())
        <div class="ad-empty-state">
            <i class="ri-inbox-line ad-empty-icon"></i>
            <p class="ad-empty-text">{{ __('No information has been submitted for this section yet.') }}</p>
        </div>
    @else
        <div class="ad-field-rows">
            @foreach($visibleFields as $field)
                @php
                    $fieldKey = $field['key'] ?? null;
                    $missing = $fieldKey === 'profile_photo'
                        ? ! filled($employee?->profilePhoto)
                        : $isMissing($field['value'] ?? null, $emptyValue);
                    $displayValue = $missing
                        ? $emptyValue
                        : (filled($field['value'] ?? null) ? $field['value'] : $emptyValue);
                @endphp
                <div @class(['ad-frow', 'missing' => $missing])>
                    <svg
                        @class(['status-icon', $missing ? 'off' : 'on'])
                        viewBox="0 0 24 24"
                        fill="none"
                        aria-hidden="true"
                    >
                        <circle
                            cx="12" cy="12" r="9"
                            stroke="currentColor"
                            stroke-width="2"
                            @if($missing) stroke-dasharray="3 3" @endif
                        />
                        @unless($missing)
                            <path
                                d="M8 12.5l2.5 2.5L16 9"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        @endunless
                    </svg>
                    <div class="fcontent">
                        <label class="ti-form-label text-xs font-semibold text-textmuted mb-1">{{ $field['label'] }}</label>
                        @if($fieldKey === 'profile_photo')
                            <div class="mt-1 break-words min-w-0">
                                @if(filled($employee?->profilePhoto))
                                    <button
                                        type="button"
                                        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-0.5"
                                        title="{{ __('View photo') }}"
                                        aria-label="{{ __('View photo') }}"
                                        onclick="window.openMediaPreview && window.openMediaPreview(@js(__('Profile photo')), @js((string) $employee->profilePhoto))"
                                    >
                                        <i class="ri-eye-line me-1"></i>{{ __('View') }}
                                    </button>
                                @else
                                    <p class="mt-1 mb-0 break-words whitespace-pre-wrap text-textmuted italic">{{ $emptyValue }}</p>
                                @endif
                            </div>
                        @elseif($fieldKey === 'email')
                            <div class="mt-1 break-words min-w-0">
                                @if(filled($employee?->email))
                                    <a href="mailto:{{ $employee->email }}" class="break-all">{{ $employee->email }}</a>
                                @else
                                    <p class="mt-1 mb-0 break-words whitespace-pre-wrap text-textmuted italic">{{ $emptyValue }}</p>
                                @endif
                            </div>
                        @elseif(filled($field['badgeClasses'] ?? null) && ! $missing)
                            <div class="mt-1 break-words min-w-0">
                                <span class="{{ $field['badgeClasses'] }}">{{ $displayValue }}</span>
                            </div>
                        @else
                            <p @class([
                                'mt-1 break-words whitespace-pre-wrap mb-0',
                                'text-textmuted italic' => $missing,
                            ])>{{ $displayValue }}</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

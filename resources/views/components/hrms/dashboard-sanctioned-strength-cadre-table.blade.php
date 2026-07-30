{{-- Sanctioned strength cadre table — click a row to view full details in a modal. --}}
@props([
    'sectionTitle',
    'sectionSubtitle' => null,
    'rows' => [],
    'totalRow' => null,
])

@php
    $formatNum = static fn (mixed $v): string => ($v === null || $v === '') ? '—' : (is_numeric($v) ? number_format((int) $v) : (string) $v);
@endphp

<div class="strength-cadre">
    <div class="strength-cadre__head">
        <div>
            <h4 class="strength-section-title">{{ $sectionTitle }}</h4>
            @if(filled($sectionSubtitle))
                <p class="strength-section-subtitle">{{ $sectionSubtitle }}</p>
            @endif
        </div>
        <p class="strength-cadre__hint">
            <i class="ri-information-line" aria-hidden="true"></i>
            {{ __('Click a row for full details') }}
        </p>
    </div>

    <div class="table-responsive strength-cadre__scroll">
        <table class="strength-table mb-0">
            <thead>
                <tr>
                    <th scope="col" class="strength-col-num strength-col-hash">{{ __('#') }}</th>
                    <th scope="col" class="strength-col-post">{{ __('Post') }}</th>
                    <th scope="col" class="strength-col-bps">{{ __('BPS') }}</th>
                    <th scope="col" class="strength-col-num">{{ __('Sanctioned') }}</th>
                    <th scope="col" class="strength-col-num">{{ __('Filled') }}</th>
                    <th scope="col" class="strength-col-num">{{ __('Vacant') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                    @php
                        $vacant = (int) ($row['vacant'] ?? 0);
                        $sanctioned = (int) ($row['sanctioned'] ?? 0);
                        $filled = (int) ($row['filled'] ?? 0);
                        $fillPct = $sanctioned > 0 ? (int) round(($filled / $sanctioned) * 100) : 0;
                        $rowJson = htmlspecialchars(json_encode($row, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                    @endphp
                    <tr
                        class="strength-row strength-row--clickable"
                        role="button"
                        tabindex="0"
                        data-hrms-ss-row="{{ $rowJson }}"
                        onclick="window.HrmsSsDetailModal?.open(JSON.parse(this.dataset.hrmsSsRow), 'post')"
                        onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); this.click(); }"
                        aria-label="{{ __('View details for') }} {{ $row['postName'] ?? __('post') }}"
                    >
                        <td class="strength-col-num strength-col-hash">{{ $row['serial'] ?? '' }}</td>
                        <td class="strength-col-post">{{ $row['postName'] ?? '—' }}</td>
                        <td class="strength-col-bps">{{ $row['bps'] ?? '—' }}</td>
                        <td class="strength-col-num">{{ $formatNum($row['sanctioned'] ?? null) }}</td>
                        <td class="strength-col-num">
                            <span class="strength-filled-cell">
                                <span class="strength-filled-cell__value">{{ $formatNum($row['filled'] ?? null) }}</span>
                                <span class="strength-fill-track" aria-hidden="true">
                                    <span
                                        class="strength-fill-bar {{ $fillPct >= 70 ? 'strength-fill-bar--good' : 'strength-fill-bar--low' }}"
                                        style="width: {{ $sanctioned > 0 ? round(($filled / $sanctioned) * 100) : 0 }}%"
                                    ></span>
                                </span>
                            </span>
                        </td>
                        <td class="strength-col-num {{ $vacant > 0 ? 'strength-vacant-positive' : 'strength-vacant-zero' }}">{{ $formatNum($row['vacant'] ?? null) }}</td>
                    </tr>
                @endforeach
            </tbody>
            @if($totalRow)
                @php
                    $totalSanctioned = (int) ($totalRow['sanctioned'] ?? 0);
                    $totalFilled = (int) ($totalRow['filled'] ?? 0);
                    $totalFillPct = $totalSanctioned > 0 ? (int) round(($totalFilled / $totalSanctioned) * 100) : 0;
                    $totalVacant = (int) ($totalRow['vacant'] ?? 0);
                @endphp
                <tfoot>
                    <tr class="strength-row strength-row--total">
                        <td class="strength-col-post" colspan="2">{{ $totalRow['postName'] ?? __('Total') }}</td>
                        <td></td>
                        <td class="strength-col-num">{{ $formatNum($totalRow['sanctioned'] ?? null) }}</td>
                        <td class="strength-col-num">
                            <span class="strength-filled-cell">
                                <span class="strength-filled-cell__value">{{ $formatNum($totalRow['filled'] ?? null) }}</span>
                                <span class="strength-fill-track" aria-hidden="true">
                                    <span
                                        class="strength-fill-bar {{ $totalFillPct >= 70 ? 'strength-fill-bar--good' : 'strength-fill-bar--low' }}"
                                        style="width: {{ $totalSanctioned > 0 ? round(($totalFilled / $totalSanctioned) * 100) : 0 }}%"
                                    ></span>
                                </span>
                            </span>
                        </td>
                        <td class="strength-col-num {{ $totalVacant > 0 ? 'strength-vacant-positive' : 'strength-vacant-zero' }}">{{ $formatNum($totalRow['vacant'] ?? null) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

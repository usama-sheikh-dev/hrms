@php
    $instituteCount = (int) ($trade['instituteCount'] ?? 0);
    $districtBreakdown = $trade['districtBreakdown'] ?? [];
    $institutes = $trade['institutes'] ?? [];
@endphp

@if (! empty($error))
    <p class="text-center text-textmuted dark:text-textmuted/50 py-4 mb-0">{{ $error }}</p>
@else
    <h4 class="registration-geo-modal-section-title">Districts Running This Trade</h4>
    <div class="table-responsive mb-4">
        <table class="ti-custom-table ti-custom-table-head registration-trade-wise-modal-table w-full mb-0 text-nowrap">
            <thead>
                <tr>
                    <th scope="col" class="text-start">District</th>
                    <th scope="col" class="text-center">Institutes</th>
                    <th scope="col" class="text-center">Share</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($districtBreakdown as $district)
                    @php
                        $districtCount = (int) ($district['institutes'] ?? 0);
                        $districtShare = $instituteCount > 0
                            ? number_format(($districtCount / $instituteCount) * 100, 1) . '%'
                            : '0%';
                    @endphp
                    <tr>
                        <td class="text-start"><strong>{{ $district['district'] ?? '—' }}</strong></td>
                        <td class="text-center">{{ number_format($districtCount) }}</td>
                        <td class="text-center">{{ $districtShare }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-center text-textmuted py-3">No data</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h4 class="registration-geo-modal-section-title">Institutes</h4>
    <div class="table-responsive">
        <table class="ti-custom-table ti-custom-table-head registration-trade-wise-modal-table w-full mb-0 text-nowrap">
            <thead>
                <tr>
                    <th scope="col" class="text-start">Institute</th>
                    <th scope="col" class="text-center">District</th>
                    <th scope="col" class="text-center">Province</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($institutes as $institute)
                    <tr>
                        <td class="text-start">{{ $institute['name'] ?? '—' }}</td>
                        <td class="text-center">{{ $institute['district'] ?? '—' }}</td>
                        <td class="text-center">{{ $institute['province'] ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-center text-textmuted py-3">No data</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif

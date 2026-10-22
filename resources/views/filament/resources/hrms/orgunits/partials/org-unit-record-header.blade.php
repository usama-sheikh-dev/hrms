@php
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;
    use App\Support\HrmsOrgTierViewData;

    /** @var \Illuminate\Database\Eloquent\Model $unit */
    $unit = $unit ?? null;
    $recordLabel = $recordLabel ?? __('Organization record');
    $isTier = $unit && HrmsOrganogram::isTierRecord($unit);

    $placementFields = is_array($placementFields ?? null)
        ? $placementFields
        : ($isTier ? HrmsOrgTierViewData::placementFields($unit) : []);

    $displayOrNull = static fn ($value) => filled($value) ? $value : null;
    $sealName = filled($unit?->name) ? (string) $unit->name : __('Organization');
    $nameParts = preg_split('/\s+/', trim($sealName)) ?: [];
    $seal = collect($nameParts)
        ->filter()
        ->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('');
    if ($seal === '') {
        $seal = 'OR';
    }

    $isActive = $unit->status === 'active';
    $statusLabel = $isActive ? __('Active') : __('Inactive');
    $levelLabel = HrmsOrganogram::LEVEL_SINGULAR_LABELS[$unit->level] ?? ucfirst((string) $unit->level);
    $hierarchyPath = HrmsOrganogram::hierarchyPathForUnit($unit);

    $tier = $isTier
        ? HrmsOrgTierViewData::designationAndDepartment($unit)
        : ['designation' => null, 'department' => null];
    $designationLabel = $tier['designation'] ?? null;
    $departmentLabel = $tier['department'] ?? null;
    $departmentFieldLabel = in_array((string) $unit->level, [
        HrmsOrganogram::LEVEL_HEAD,
        HrmsOrganogram::LEVEL_WING,
        HrmsOrganogram::LEVEL_SECTION,
        HrmsOrganogram::LEVEL_SUB_SECTION_1,
        HrmsOrganogram::LEVEL_SUB_SECTION_2,
    ], true) ? __('Section/Portfolio') : __('Name');

    $officeTypeLabel = filled($unit->officeScope)
        ? HrmsOfficeScope::label($unit->officeScope)
        : null;

    $metaRows = [];
    foreach ($placementFields as $field) {
        if (filled($field['value'] ?? null)) {
            $metaRows[] = [
                'label' => (string) $field['label'],
                'value' => (string) $field['value'],
            ];
        }
    }
    $metaRows[] = [
        'label' => __('Designation'),
        'value' => $displayOrNull($designationLabel) ?? '—',
    ];
    $metaRows[] = [
        'label' => $departmentFieldLabel,
        'value' => $displayOrNull($departmentLabel) ?? '—',
    ];
    if (filled($officeTypeLabel)) {
        $metaRows[] = [
            'label' => __('Office type'),
            'value' => $officeTypeLabel,
        ];
    }
@endphp

<div class="ir-header mt-0">
    <div class="flex items-start justify-between gap-6 flex-wrap">
        <div class="flex gap-5 items-center min-w-0">
            <div class="ir-seal" aria-hidden="true">{{ $seal }}</div>
            <div class="min-w-0">
                <p class="text-[20px] leading-tight font-semibold mb-1 text-white break-words">{{ $sealName }}</p>
                <div class="text-[13px] text-white/70 tracking-wide">
                    {{ $recordLabel }}
                    @if(filled($levelLabel))
                        &nbsp;·&nbsp; <b class="text-white/90 font-semibold">{{ $levelLabel }}</b>
                    @endif
                </div>
                @if(filled($hierarchyPath))
                    <p class="text-[12px] text-white/75 mt-1.5 mb-0 break-words">{{ $hierarchyPath }}</p>
                @endif
            </div>
        </div>
        <div class="flex gap-2 flex-wrap">
            <span @class(['ir-badge', 'is-accent' => $isActive])>{{ $statusLabel }}</span>
            @if(filled($levelLabel))
                <span class="ir-badge">{{ $levelLabel }}</span>
            @endif
        </div>
    </div>

    @if($metaRows !== [])
        <div class="ir-meta-row">
            @foreach($metaRows as $meta)
                <div class="ir-meta">
                    <div class="label">{{ $meta['label'] }}</div>
                    <div class="value">{{ $meta['value'] }}</div>
                </div>
            @endforeach
        </div>
    @endif
</div>

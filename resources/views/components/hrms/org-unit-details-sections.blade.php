@props([
    'unit',
    'ancestorChain' => [],
    'childLevelLabel' => null,
    'childLevelPluralLabel' => null,
])

@php
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;
    use App\Support\HrmsOrgTierViewData;

    /** @var \Illuminate\Database\Eloquent\Model $unit */
    $levelLabel = HrmsOrganogram::LEVEL_SINGULAR_LABELS[$unit->level] ?? ucfirst((string) $unit->level);
    $placementFields = HrmsOrgTierViewData::placementFields($unit);
    $activeChildRows = HrmsOrgTierViewData::activeChildren($unit);

    $placementFields = array_values(array_filter(
        $placementFields,
        static fn (array $row): bool => filled($row['value'] ?? null)
    ));

    $usesDepartmentDisplayName = in_array($unit->level, [
        HrmsOrganogram::LEVEL_HEAD,
        HrmsOrganogram::LEVEL_WING,
        HrmsOrganogram::LEVEL_SECTION,
        HrmsOrganogram::LEVEL_SUB_SECTION_1,
        HrmsOrganogram::LEVEL_SUB_SECTION_2,
    ], true);
    $primaryNameLabel = $usesDepartmentDisplayName ? __('Section/Portfolio') : __('Name');
@endphp

{{-- Match registration_sys: stacked box sections with label/p fields --}}
<div class="grid grid-cols-12 gap-x-6">
    <div class="col-span-12">
        <div class="box">
            <div class="box-body">
                <x-record-section-head icon="ri-building-line" :title="__('Basic Information')" />
                <div class="grid grid-cols-12 gap-4">
                    <x-hrms.detail-field :label="$primaryNameLabel">
                        <span class="break-words">{{ $unit->name ?: '—' }}</span>
                    </x-hrms.detail-field>
                    <x-hrms.detail-field :label="__('Level')" :value="$levelLabel" />
                    @if(filled($unit->officeScope))
                        <x-hrms.detail-field :label="__('Office type')">
                            <span class="{{ HrmsOfficeScope::badgeClasses($unit->officeScope) }}">
                                {{ HrmsOfficeScope::label($unit->officeScope) }}
                            </span>
                        </x-hrms.detail-field>
                    @endif

                    @foreach($placementFields as $field)
                        <x-hrms.detail-field :label="$field['label']" :value="$field['value']" />
                    @endforeach
                </div>
            </div>
        </div>

        @if(filled($childLevelLabel) && $activeChildRows !== [])
            <div class="box mt-4">
                <div class="box-body">
                    <x-record-section-head
                        icon="ri-node-tree"
                        :title="__('Child :level', ['level' => $childLevelPluralLabel ?? $childLevelLabel])"
                    />
                    <ul class="divide-y divide-slate-100 mb-0 ps-0 list-none">
                        @foreach($activeChildRows as $childRow)
                            <li class="py-2.5 first:pt-0 last:pb-0">
                                <a href="{{ HrmsOrganogram::viewUrlForUnit($childRow['record']) }}" class="hrms-org-child-list__link block min-w-0 text-inherit no-underline hover:text-primary group">
                                    <div class="hrms-org-child-list__name group-hover:text-primary break-words">{{ $childRow['label'] }}</div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    </div>
</div>

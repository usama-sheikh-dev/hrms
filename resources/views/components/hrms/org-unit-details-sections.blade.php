@props([
    'unit',
    'ancestorChain' => [],
    'childLevelLabel' => null,
    'childLevelPluralLabel' => null,
])

@php
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;
    use App\Support\HrmsOrganogramTierBridge;

    /** @var \App\Models\HrmsOrgUnit $unit */
    $levelLabel = HrmsOrganogram::LEVEL_SINGULAR_LABELS[$unit->level] ?? ucfirst((string) $unit->level);
    $statusLabel = $unit->status === 'active' ? __('Active') : __('Inactive');
    $statusClasses = $unit->status === 'active'
        ? 'badge bg-success/10 text-success'
        : 'badge bg-danger/10 text-danger';
    $activeChildren = $unit->relationLoaded('children')
        ? $unit->children
        : $unit->children()->where('status', 'active')->orderBy('sortOrder')->orderBy('id')->get();

    // Child list labels: Designation (Department) for Head/Wing/Director/DD/AD tiers.
    $childLabelsById = collect();
    $designationDepartmentChildLevels = [
        HrmsOrganogram::LEVEL_HEAD,
        HrmsOrganogram::LEVEL_WING,
        HrmsOrganogram::LEVEL_SECTION,
        HrmsOrganogram::LEVEL_SUB_SECTION_1,
        HrmsOrganogram::LEVEL_SUB_SECTION_2,
    ];
    foreach ($activeChildren->groupBy('level') as $childLevel => $group) {
        if (! in_array((string) $childLevel, $designationDepartmentChildLevels, true)) {
            continue;
        }

        $childLabelsById = $childLabelsById->union(
            HrmsOrganogramTierBridge::orgUnitSelectOptionsWithDesignationDepartment(
                $group->values(),
                (string) $childLevel,
            ),
        );
    }

    // Walk ancestors (parent → …) keyed by level for placement fields.
    $ancestorsByLevel = [];
    $cursor = $unit->relationLoaded('parent')
        ? $unit->parent
        : $unit->parent()->with(['parent.parent.parent'])->first();
    while ($cursor) {
        $ancestorsByLevel[$cursor->level] = $cursor;
        $cursor = $cursor->parent;
    }

    /**
     * Placement names from a branch parent (Head / Regional / Sub).
     *
     * @return list<array{label: string, value: string}>
     */
    $fieldsFromBranch = function (?\App\Models\HrmsOrgUnit $branch): array {
        if (! $branch) {
            return [];
        }

        if ($branch->level === HrmsOrganogram::LEVEL_SUB_OFFICE) {
            $fields = [];
            $regional = $branch->parent;
            if ($regional && $regional->level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
                $fields[] = [
                    'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE],
                    'value' => (string) $regional->name,
                ];
            }
            $fields[] = [
                'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_OFFICE],
                'value' => (string) $branch->name,
            ];

            return $fields;
        }

        if ($branch->level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
            return [[
                'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE],
                'value' => (string) $branch->name,
            ]];
        }

        if ($branch->level === HrmsOrganogram::LEVEL_HEAD) {
            return [[
                'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_HEAD],
                'value' => (string) $branch->name,
            ]];
        }

        return [];
    };

    // Named placement fields (not a Hierarchy path) — mirror create-form context.
    $placementFields = [];

    if ($unit->level === HrmsOrganogram::LEVEL_REGIONAL_OFFICE) {
        $head = $ancestorsByLevel[HrmsOrganogram::LEVEL_HEAD] ?? HrmsOrganogram::headUnit();
        if ($head) {
            $placementFields[] = [
                'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_HEAD],
                'value' => (string) $head->name,
            ];
        }
    } elseif ($unit->level === HrmsOrganogram::LEVEL_SUB_OFFICE) {
        $regional = $ancestorsByLevel[HrmsOrganogram::LEVEL_REGIONAL_OFFICE] ?? null;
        if ($regional) {
            $placementFields[] = [
                'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_REGIONAL_OFFICE],
                'value' => (string) $regional->name,
            ];
        }
    } elseif ($unit->level === HrmsOrganogram::LEVEL_WING) {
        $branch = $ancestorsByLevel[HrmsOrganogram::LEVEL_SUB_OFFICE]
            ?? $ancestorsByLevel[HrmsOrganogram::LEVEL_REGIONAL_OFFICE]
            ?? $ancestorsByLevel[HrmsOrganogram::LEVEL_HEAD]
            ?? null;

        $placementFields = array_merge($placementFields, $fieldsFromBranch($branch));

        // Head / Admin Pool wings sit under Head — show Head when office type is head-like
        // and branch walk did not already add it (e.g. parent missing from mirror).
        if ($placementFields === [] && in_array((string) $unit->officeScope, [
            HrmsOfficeScope::HEAD_OFFICE,
            HrmsOfficeScope::ADMIN_POOL,
        ], true)) {
            $headName = HrmsOrganogram::headUnitName();
            if (filled($headName)) {
                $placementFields[] = [
                    'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_HEAD],
                    'value' => $headName,
                ];
            }
        }
    } elseif (in_array($unit->level, [
        HrmsOrganogram::LEVEL_SECTION,
        HrmsOrganogram::LEVEL_SUB_SECTION_1,
        HrmsOrganogram::LEVEL_SUB_SECTION_2,
    ], true)) {
        $wing = $ancestorsByLevel[HrmsOrganogram::LEVEL_WING] ?? null;

        // Branch under the Wing (Sub → Regional → Head).
        $wingBranch = null;
        if ($wing) {
            $wingBranch = $wing->parent;
            if (! $wingBranch) {
                $wingBranch = $ancestorsByLevel[HrmsOrganogram::LEVEL_SUB_OFFICE]
                    ?? $ancestorsByLevel[HrmsOrganogram::LEVEL_REGIONAL_OFFICE]
                    ?? $ancestorsByLevel[HrmsOrganogram::LEVEL_HEAD]
                    ?? null;
            }
        } else {
            $wingBranch = $ancestorsByLevel[HrmsOrganogram::LEVEL_SUB_OFFICE]
                ?? $ancestorsByLevel[HrmsOrganogram::LEVEL_REGIONAL_OFFICE]
                ?? $ancestorsByLevel[HrmsOrganogram::LEVEL_HEAD]
                ?? null;
        }

        $placementFields = array_merge($placementFields, $fieldsFromBranch($wingBranch));

        if ($placementFields === [] && in_array((string) ($unit->officeScope ?: $wing?->officeScope), [
            HrmsOfficeScope::HEAD_OFFICE,
            HrmsOfficeScope::ADMIN_POOL,
        ], true)) {
            $headName = HrmsOrganogram::headUnitName();
            if (filled($headName)) {
                $placementFields[] = [
                    'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_HEAD],
                    'value' => $headName,
                ];
            }
        }

        if ($wing) {
            $placementFields[] = [
                'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING],
                'value' => (string) $wing->name,
            ];
        }

        if (in_array($unit->level, [
            HrmsOrganogram::LEVEL_SUB_SECTION_1,
            HrmsOrganogram::LEVEL_SUB_SECTION_2,
        ], true)) {
            $director = $ancestorsByLevel[HrmsOrganogram::LEVEL_SECTION] ?? null;
            if ($director) {
                $placementFields[] = [
                    'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION],
                    'value' => (string) $director->name,
                ];
            }
        }

        if ($unit->level === HrmsOrganogram::LEVEL_SUB_SECTION_2) {
            $deputy = $ancestorsByLevel[HrmsOrganogram::LEVEL_SUB_SECTION_1] ?? null;
            if ($deputy) {
                $placementFields[] = [
                    'label' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_1],
                    'value' => (string) $deputy->name,
                ];
            }
        }
    }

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
    $primaryNameLabel = $usesDepartmentDisplayName ? __('Department') : __('Name');
@endphp

{{-- Match registration_sys: stacked box sections with label/p fields --}}
<div class="grid grid-cols-12 gap-x-6">
    <div class="col-span-12">
        <div class="box">
            <div class="box-header">
                <div class="box-title">{{ __('Basic Information') }}</div>
            </div>
            <div class="box-body">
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

                    <x-hrms.detail-field :label="__('Status')">
                        <span class="{{ $statusClasses }}">{{ $statusLabel }}</span>
                    </x-hrms.detail-field>
                </div>
            </div>
        </div>

        @if(filled($childLevelLabel) && $activeChildren->isNotEmpty())
            <div class="box mt-4">
                <div class="box-header">
                    <div class="box-title">{{ __('Child :level', ['level' => $childLevelPluralLabel ?? $childLevelLabel]) }}</div>
                </div>
                <div class="box-body">
                    <ul class="divide-y divide-slate-100 mb-0 ps-0 list-none">
                        @foreach($activeChildren as $child)
                            <li class="py-2.5 first:pt-0 last:pb-0">
                                <a href="{{ HrmsOrganogram::viewUrlForUnit($child) }}" class="hrms-org-child-list__link block min-w-0 text-inherit no-underline hover:text-primary group">
                                    <div class="hrms-org-child-list__name group-hover:text-primary break-words">{{ $childLabelsById[$child->id] ?? ($child->name ?: '—') }}</div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    </div>
</div>

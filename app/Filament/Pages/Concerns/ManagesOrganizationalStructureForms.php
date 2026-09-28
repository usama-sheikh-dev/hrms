<?php

declare(strict_types=1);

namespace App\Filament\Pages\Concerns;

use App\Models\HrmsOrgHead;
use App\Models\HrmsOrgRegionalOffice;
use App\Models\HrmsOrgSubOffice;
use App\Services\Hrms\HrmsOrganogramTierSync;
use App\Support\HrmsOrganogram;
use Illuminate\Validation\Rule;

trait ManagesOrganizationalStructureForms
{
    /**
     * @return array{name: string, status: string, sortOrder: int|string, regionalOfficeId: int|string|null}
     */
    protected function emptyForm(bool $withRegional = false): array
    {
        return [
            'name' => '',
            'status' => 'active',
            'sortOrder' => 0,
            'regionalOfficeId' => $withRegional ? null : null,
        ];
    }

    protected function defaultHeadId(): ?int
    {
        $id = HrmsOrganogram::headUnitId();
        if ($id) {
            return (int) $id;
        }

        $fallback = HrmsOrgHead::query()->orderBy('sortOrder')->orderBy('id')->value('id');

        return $fallback !== null ? (int) $fallback : null;
    }

    protected function rebuildOrgMirror(): void
    {
        if (! HrmsOrganogram::usesTierTables()) {
            return;
        }

        app(HrmsOrganogramTierSync::class)->rebuildUnifiedOrgUnits();
    }

    /**
     * @return array<string, mixed>
     */
    protected function regionalValidationRules(?int $ignoreId = null): array
    {
        $headId = $this->defaultHeadId();

        return [
            'form.name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('hrms_org_regional_offices', 'name')
                    ->where(fn ($q) => $q->where('headId', $headId))
                    ->ignore($ignoreId),
            ],
            'form.status' => ['required', Rule::in(['active', 'inactive'])],
            'form.sortOrder' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function subValidationRules(?int $ignoreId = null): array
    {
        $regionalId = filled($this->form['regionalOfficeId'] ?? null)
            ? (int) $this->form['regionalOfficeId']
            : null;

        return [
            'form.regionalOfficeId' => [
                'required',
                'integer',
                'exists:hrms_org_regional_offices,id',
            ],
            'form.name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('hrms_org_sub_offices', 'name')
                    ->where(fn ($q) => $q->where('regionalOfficeId', $regionalId))
                    ->ignore($ignoreId),
            ],
            'form.status' => ['required', Rule::in(['active', 'inactive'])],
            'form.sortOrder' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    protected function regionalOfficeOptions(): array
    {
        return HrmsOrgRegionalOffice::query()
            ->active()
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (HrmsOrgRegionalOffice $row): array => [
                'id' => (string) $row->id,
                'name' => (string) $row->name,
            ])
            ->values()
            ->all();
    }

    protected function nextRegionalSortOrder(): int
    {
        return (int) (HrmsOrgRegionalOffice::query()->max('sortOrder') ?? 0) + 1;
    }

    protected function nextSubSortOrder(?int $regionalOfficeId): int
    {
        $query = HrmsOrgSubOffice::query();
        if ($regionalOfficeId) {
            $query->where('regionalOfficeId', $regionalOfficeId);
        }

        return (int) ($query->max('sortOrder') ?? 0) + 1;
    }
}

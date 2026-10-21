<?php

declare(strict_types=1);

namespace App\Filament\Pages\Concerns;

use App\Models\HrmsOrgRegionalOffice;
use App\Models\HrmsOrgSubOffice;
use App\Services\Hrms\HrmsOrganogramTierSync;
use App\Support\HrmsOfficeScope;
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
            // Leave empty on create so the Status dropdown shows "Select Status".
            'status' => '',
            'sortOrder' => 0,
            'regionalOfficeId' => $withRegional ? null : null,
        ];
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
        return [
            'form.name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('hrms_org_regional_offices', 'name')->ignore($ignoreId),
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
    protected function regionalOfficeOptions(?int $includeId = null): array
    {
        $query = HrmsOrgRegionalOffice::query()
            ->orderBy('sortOrder')
            ->orderBy('name');

        if ($includeId) {
            $query->where(function ($q) use ($includeId): void {
                $q->where('status', 'active')->orWhere('id', $includeId);
            });
        } else {
            $query->active();
        }

        return $query
            ->get(['id', 'name'])
            ->map(fn (HrmsOrgRegionalOffice $row): array => [
                'id' => (string) $row->id,
                'name' => HrmsOfficeScope::formatOfficeBranchLabel((string) $row->name, 'RO'),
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

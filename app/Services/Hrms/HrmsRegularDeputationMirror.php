<?php

declare(strict_types=1);

namespace App\Services\Hrms;

use App\Models\HrmsDesignation;
use App\Models\HrmsPayScale;
use App\Models\HrmsSanctionedStrength;
use App\Support\HrmsEmployeeTypeCatalog;

/**
 * Settings catalogs keep Regular and Deputation in sync.
 *
 * Users manage Regular only (hub label: Regular/Deputation); every create /
 * update / activate / inactivate is mirrored onto the Deputation twin row.
 */
final class HrmsRegularDeputationMirror
{
    public static function syncPayScale(HrmsPayScale $source, ?string $previousName = null): void
    {
        if (! self::shouldMirror($source->employeeTypeId)) {
            return;
        }

        $deputationTypeId = HrmsEmployeeTypeCatalog::deputationTypeId();
        if ($deputationTypeId === null) {
            return;
        }

        $name = trim((string) $source->name);
        if ($name === '') {
            return;
        }

        $lookupName = filled($previousName) ? trim((string) $previousName) : $name;
        $twin = self::findPayScaleTwin($deputationTypeId, $lookupName)
            ?? ($lookupName !== $name ? self::findPayScaleTwin($deputationTypeId, $name) : null);

        $payload = [
            'employeeTypeId' => $deputationTypeId,
            'name' => $name,
            'sortOrder' => (int) ($source->sortOrder ?? 0),
            'status' => in_array($source->status, ['active', 'inactive'], true)
                ? (string) $source->status
                : 'active',
        ];

        if ($twin !== null) {
            $twin->fill($payload);
            $twin->save();

            return;
        }

        HrmsPayScale::query()->create($payload);
    }

    public static function syncPayScaleStatus(HrmsPayScale $source): void
    {
        if (! self::shouldMirror($source->employeeTypeId)) {
            return;
        }

        $deputationTypeId = HrmsEmployeeTypeCatalog::deputationTypeId();
        if ($deputationTypeId === null) {
            return;
        }

        $twin = self::findPayScaleTwin($deputationTypeId, (string) $source->name);
        if ($twin === null) {
            self::syncPayScale($source);

            return;
        }

        $status = in_array($source->status, ['active', 'inactive'], true)
            ? (string) $source->status
            : 'active';

        if ($twin->status !== $status) {
            $twin->status = $status;
            $twin->save();
        }
    }

    public static function syncDesignation(HrmsDesignation $source, ?string $previousName = null): void
    {
        if (! self::shouldMirror($source->employeeTypeId)) {
            return;
        }

        $deputationTypeId = HrmsEmployeeTypeCatalog::deputationTypeId();
        if ($deputationTypeId === null) {
            return;
        }

        $name = trim((string) $source->name);
        if ($name === '') {
            return;
        }

        $lookupName = filled($previousName) ? trim((string) $previousName) : $name;
        $twin = self::findDesignationTwin($deputationTypeId, $lookupName, $source->projectId)
            ?? ($lookupName !== $name
                ? self::findDesignationTwin($deputationTypeId, $name, $source->projectId)
                : null);

        $payScaleName = trim((string) ($source->payScaleGrade ?? ''));
        if ($payScaleName === '' && filled($source->payScaleId)) {
            $payScaleName = trim((string) (HrmsPayScale::query()->whereKey((int) $source->payScaleId)->value('name') ?? ''));
        }

        $deputationPayScaleId = $payScaleName !== ''
            ? HrmsPayScale::idForEmployeeTypeAndName($deputationTypeId, $payScaleName)
            : null;

        // Ensure the Deputation pay-scale twin exists when Regular has one.
        if ($deputationPayScaleId === null && filled($source->payScaleId)) {
            $regularPayScale = HrmsPayScale::query()->find((int) $source->payScaleId);
            if ($regularPayScale !== null) {
                self::syncPayScale($regularPayScale);
                $deputationPayScaleId = HrmsPayScale::idForEmployeeTypeAndName(
                    $deputationTypeId,
                    (string) $regularPayScale->name,
                );
                $payScaleName = (string) $regularPayScale->name;
            }
        }

        $payload = [
            'employeeTypeId' => $deputationTypeId,
            'projectId' => filled($source->projectId) ? (int) $source->projectId : null,
            'name' => $name,
            'payScaleId' => $deputationPayScaleId,
            'payScaleGrade' => $payScaleName !== '' ? $payScaleName : null,
            'allowsTimeScale' => (bool) ($source->allowsTimeScale ?? false),
            'timeScaleBps' => filled($source->timeScaleBps) ? (int) $source->timeScaleBps : null,
            'timeScaleDate' => $source->timeScaleDate,
            'status' => in_array($source->status, ['active', 'inactive'], true)
                ? (string) $source->status
                : 'active',
        ];

        if ($twin !== null) {
            $twin->fill($payload);
            $twin->save();
            $twin->employeeTypes()->sync([$deputationTypeId]);

            return;
        }

        $created = HrmsDesignation::query()->create($payload);
        $created->employeeTypes()->sync([$deputationTypeId]);
    }

    public static function syncDesignationStatus(HrmsDesignation $source): void
    {
        if (! self::shouldMirror($source->employeeTypeId)) {
            return;
        }

        $deputationTypeId = HrmsEmployeeTypeCatalog::deputationTypeId();
        if ($deputationTypeId === null) {
            return;
        }

        $twin = self::findDesignationTwin($deputationTypeId, (string) $source->name, $source->projectId);
        if ($twin === null) {
            self::syncDesignation($source);

            return;
        }

        $status = in_array($source->status, ['active', 'inactive'], true)
            ? (string) $source->status
            : 'active';

        if ($twin->status !== $status) {
            $twin->status = $status;
            $twin->save();
        }
    }

    public static function syncSanctionedStrength(HrmsSanctionedStrength $source): void
    {
        if (! self::shouldMirror($source->employeeTypeId)) {
            return;
        }

        $deputationTypeId = HrmsEmployeeTypeCatalog::deputationTypeId();
        if ($deputationTypeId === null) {
            return;
        }

        $source->loadMissing('designation:id,name,projectId');
        $designationName = trim((string) ($source->designation?->name ?? ''));
        if ($designationName === '') {
            return;
        }

        $projectId = filled($source->projectId) ? (int) $source->projectId : null;
        $deputationDesignation = self::findDesignationTwin(
            $deputationTypeId,
            $designationName,
            $projectId ?? $source->designation?->projectId,
        );

        if ($deputationDesignation === null) {
            // Create the Deputation designation twin from Regular if missing.
            $regularDesignation = $source->designation;
            if ($regularDesignation === null) {
                return;
            }
            self::syncDesignation($regularDesignation);
            $deputationDesignation = self::findDesignationTwin(
                $deputationTypeId,
                $designationName,
                $projectId ?? $regularDesignation->projectId,
            );
        }

        if ($deputationDesignation === null) {
            return;
        }

        $twinQuery = HrmsSanctionedStrength::query()
            ->where('employeeTypeId', $deputationTypeId)
            ->where('designationId', (int) $deputationDesignation->id);

        if ($projectId === null) {
            $twinQuery->whereNull('projectId');
        } else {
            $twinQuery->where('projectId', $projectId);
        }

        $twin = $twinQuery->orderBy('id')->first();

        $payload = [
            'employeeTypeId' => $deputationTypeId,
            'projectId' => $projectId,
            'designationId' => (int) $deputationDesignation->id,
            'sanctioned' => max(0, (int) $source->sanctioned),
            'contingentSlots' => max(0, (int) $source->contingentSlots),
            'remarks' => $source->remarks,
            'sortOrder' => (int) ($source->sortOrder ?? 0),
            'status' => in_array($source->status, ['active', 'inactive'], true)
                ? (string) $source->status
                : 'active',
        ];

        if ($twin !== null) {
            $twin->fill($payload);
            $twin->save();
            HrmsSanctionedStrengthPostSync::sync($twin);

            return;
        }

        $created = HrmsSanctionedStrength::query()->create($payload);
        HrmsSanctionedStrengthPostSync::sync($created);
    }

    public static function syncSanctionedStrengthStatus(HrmsSanctionedStrength $source): void
    {
        if (! self::shouldMirror($source->employeeTypeId)) {
            return;
        }

        $deputationTypeId = HrmsEmployeeTypeCatalog::deputationTypeId();
        if ($deputationTypeId === null) {
            return;
        }

        $source->loadMissing('designation:id,name,projectId');
        $designationName = trim((string) ($source->designation?->name ?? ''));
        if ($designationName === '') {
            return;
        }

        $projectId = filled($source->projectId) ? (int) $source->projectId : null;
        $deputationDesignation = self::findDesignationTwin(
            $deputationTypeId,
            $designationName,
            $projectId ?? $source->designation?->projectId,
        );

        if ($deputationDesignation === null) {
            self::syncSanctionedStrength($source);

            return;
        }

        $twinQuery = HrmsSanctionedStrength::query()
            ->where('employeeTypeId', $deputationTypeId)
            ->where('designationId', (int) $deputationDesignation->id);

        if ($projectId === null) {
            $twinQuery->whereNull('projectId');
        } else {
            $twinQuery->where('projectId', $projectId);
        }

        $twin = $twinQuery->orderBy('id')->first();
        if ($twin === null) {
            self::syncSanctionedStrength($source);

            return;
        }

        $status = in_array($source->status, ['active', 'inactive'], true)
            ? (string) $source->status
            : 'active';

        if ($twin->status !== $status) {
            $twin->status = $status;
            $twin->save();
        }
    }

    private static function shouldMirror(mixed $employeeTypeId): bool
    {
        return HrmsEmployeeTypeCatalog::isRegularTypeId($employeeTypeId)
            && HrmsEmployeeTypeCatalog::deputationTypeId() !== null;
    }

    private static function findPayScaleTwin(int $deputationTypeId, string $name): ?HrmsPayScale
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }

        $id = HrmsPayScale::idForEmployeeTypeAndName($deputationTypeId, $name);
        if ($id === null) {
            return null;
        }

        return HrmsPayScale::query()->find($id);
    }

    private static function findDesignationTwin(
        int $deputationTypeId,
        string $name,
        mixed $projectId = null,
    ): ?HrmsDesignation {
        $name = trim($name);
        if ($name === '') {
            return null;
        }

        $normalized = mb_strtolower($name);
        $resolvedProjectId = filled($projectId) ? (int) $projectId : null;

        $query = HrmsDesignation::query()
            ->where(function ($q) use ($deputationTypeId): void {
                $q->where('employeeTypeId', $deputationTypeId)
                    ->orWhereHas(
                        'employeeTypes',
                        fn ($rel) => $rel->where('hrms_employee_types.id', $deputationTypeId),
                    );
            })
            ->whereRaw('LOWER(TRIM(name)) = ?', [$normalized]);

        if ($resolvedProjectId === null) {
            $query->whereNull('projectId');
        } else {
            $query->where('projectId', $resolvedProjectId);
        }

        return $query->orderBy('id')->first();
    }
}

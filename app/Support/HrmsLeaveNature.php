<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsLeaveRequest;
use App\Models\HrmsLeaveType;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class HrmsLeaveNature
{
    public const CODE_CASUAL = 'casual';

    public const CODE_SICK = 'sick';

    public const CODE_ANNUAL = 'annual';

    public const CODE_EMERGENCY = 'emergency';

    public const CODE_LFP = 'lfp';

    public const CODE_LHP = 'lhp';

    public const CODE_EOL = 'eol';

    public const CODE_RR = 'rr_leave';

    public const CODE_NOT_DUE = 'leave_not_due';

    public const CODE_MATERNITY = 'maternity';

    public const CODE_PATERNITY = 'paternity';

    public const CODE_EX_PAKISTAN = 'ex_pakistan';

    public const CODE_DISABILITY = 'disability';

    public const LFP_MEDICAL = 'medical';

    public const LFP_SPECIAL_WIDOW = 'special_widow';

    public const LFP_OTHER = 'other';

    /**
     * @return list<string>
     */
    public static function lfpSubTypeCodes(): array
    {
        return [
            self::LFP_MEDICAL,
            self::LFP_SPECIAL_WIDOW,
            self::LFP_OTHER,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function lfpSubTypeLabels(): array
    {
        return [
            self::LFP_MEDICAL => 'Medical Leave',
            self::LFP_SPECIAL_WIDOW => 'Special Leave (For widow)',
            self::LFP_OTHER => 'Other',
        ];
    }

    /**
     * @return Collection<int, HrmsLeaveType>
     */
    public static function orderedActiveTypes(): Collection
    {
        return HrmsLeaveType::query()
            ->where('status', 'active')
            ->orderBy('sortOrder')
            ->orderBy('id')
            ->get();
    }

    /**
     * Parent nature-of-leave options for the primary form dropdown (all types, one list).
     *
     * @return list<array{id: int, name: string}>
     */
    public static function primaryLeaveTypeDropdownOptions(): array
    {
        return self::orderedActiveTypes()
            ->filter(fn (HrmsLeaveType $type): bool => filled($type->code))
            ->map(fn (HrmsLeaveType $type): array => [
                'id' => (int) $type->id,
                'name' => (string) $type->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    public static function lfpSubTypeDropdownOptions(): array
    {
        return collect(self::lfpSubTypeLabels())
            ->map(fn (string $label, string $value): array => [
                'id' => $value,
                'name' => $label,
            ])
            ->values()
            ->all();
    }

    public static function isLfpSelection(?int $leaveTypeId, mixed $lfpTypeId): bool
    {
        if ($leaveTypeId === null || $leaveTypeId < 1 || $lfpTypeId === null || (int) $lfpTypeId < 1) {
            return false;
        }

        return (int) $leaveTypeId === (int) $lfpTypeId;
    }

    public static function typeIdForCode(string $code): ?int
    {
        $id = HrmsLeaveType::query()
            ->where('code', $code)
            ->where('status', 'active')
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    public static function codeForTypeId(?int $leaveTypeId): ?string
    {
        if ($leaveTypeId === null || $leaveTypeId < 1) {
            return null;
        }

        $code = HrmsLeaveType::query()->whereKey($leaveTypeId)->value('code');

        return is_string($code) && $code !== '' ? $code : null;
    }

    public static function isLfpType(?int $leaveTypeId): bool
    {
        return self::codeForTypeId($leaveTypeId) === self::CODE_LFP;
    }

    public static function isExPakistanType(?int $leaveTypeId): bool
    {
        return self::codeForTypeId($leaveTypeId) === self::CODE_EX_PAKISTAN;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function assertNatureFields(array $data): void
    {
        $leaveTypeId = (int) ($data['leaveTypeId'] ?? 0);

        if (self::isLfpType($leaveTypeId)) {
            $sub = (string) ($data['lfpSubType'] ?? '');
            if (! in_array($sub, self::lfpSubTypeCodes(), true)) {
                throw new \InvalidArgumentException('Select a Leave on Full Pay category (Medical, Special Leave, or Other).');
            }
            if ($sub === self::LFP_OTHER && trim((string) ($data['lfpOtherDetail'] ?? '')) === '') {
                throw new \InvalidArgumentException('Specify the other Leave on Full Pay type.');
            }
        }

        if (self::isExPakistanType($leaveTypeId) && trim((string) ($data['exPakistanPurpose'] ?? '')) === '') {
            throw new \InvalidArgumentException('Purpose is required for Ex-Pakistan Leave.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{lfpSubType: ?string, lfpOtherDetail: ?string, exPakistanPurpose: ?string}
     */
    public static function normalizedNatureAttributes(array $data): array
    {
        $leaveTypeId = (int) ($data['leaveTypeId'] ?? 0);

        $lfpSubType = null;
        $lfpOtherDetail = null;
        $exPakistanPurpose = null;

        if (self::isLfpType($leaveTypeId)) {
            $lfpSubType = (string) ($data['lfpSubType'] ?? '');
            if ($lfpSubType === self::LFP_OTHER) {
                $lfpOtherDetail = trim((string) ($data['lfpOtherDetail'] ?? '')) ?: null;
            }
        }

        if (self::isExPakistanType($leaveTypeId)) {
            $exPakistanPurpose = trim((string) ($data['exPakistanPurpose'] ?? '')) ?: null;
        }

        return [
            'lfpSubType' => $lfpSubType,
            'lfpOtherDetail' => $lfpOtherDetail,
            'exPakistanPurpose' => $exPakistanPurpose,
        ];
    }

    /**
     * Legacy wireframe labels → official nature-of-leave codes (for migration & display fallback).
     *
     * @return array<string, array{code: string, lfpSubType: ?string}>
     */
    public static function legacyNameToNatureCode(): array
    {
        return [
            'Sick' => ['code' => self::CODE_LFP, 'lfpSubType' => self::LFP_MEDICAL],
            'Casual' => ['code' => self::CODE_LFP, 'lfpSubType' => null],
            'Annual' => ['code' => self::CODE_RR, 'lfpSubType' => null],
            'Emergency' => ['code' => self::CODE_EOL, 'lfpSubType' => null],
        ];
    }

    public static function displayForLeaveRequest(HrmsLeaveRequest $request): string
    {
        $type = $request->leaveType;
        if (! $type) {
            return '—';
        }

        if (filled($type->code) && $type->status === 'active') {
            return self::displayNatureSummary(
                $type,
                $request->lfpSubType,
                $request->lfpOtherDetail,
                $request->exPakistanPurpose,
            );
        }

        $legacy = self::legacyNameToNatureCode()[(string) $type->name] ?? null;
        if ($legacy !== null) {
            $target = HrmsLeaveType::query()
                ->where('code', $legacy['code'])
                ->where('status', 'active')
                ->first();

            if ($target) {
                $lfpSubType = $request->lfpSubType ?? $legacy['lfpSubType'];

                return self::displayNatureSummary(
                    $target,
                    $lfpSubType,
                    $request->lfpOtherDetail,
                    $request->exPakistanPurpose,
                );
            }
        }

        return self::displayNatureSummary(
            $type,
            $request->lfpSubType,
            $request->lfpOtherDetail,
            $request->exPakistanPurpose,
        );
    }

    /**
     * Short leave-type label for list tables (matches filter dropdown names; no LFP/Ex-Pakistan extras).
     */
    public static function typeNameForLeaveRequest(HrmsLeaveRequest $request): string
    {
        $type = self::resolvedLeaveTypeForRequest($request);

        return $type ? (string) $type->name : '—';
    }

    /**
     * Badge classes for leave type chips in list tables (same pattern as status badges).
     */
    public static function typeBadgeClassForLeaveRequest(HrmsLeaveRequest $request): string
    {
        $type = self::resolvedLeaveTypeForRequest($request);
        $code = $type?->code;

        return match ($code) {
            self::CODE_CASUAL => 'bg-primary/10 text-primary',
            self::CODE_SICK => 'bg-warning/10 text-warning',
            self::CODE_ANNUAL, self::CODE_RR => 'bg-success/10 text-success',
            self::CODE_EMERGENCY, self::CODE_EOL => 'bg-danger/10 text-danger',
            self::CODE_LFP => 'bg-info/10 text-info',
            self::CODE_LHP => 'bg-orange-500/10 text-orange-600',
            self::CODE_NOT_DUE => 'bg-slate-200 text-slate-700',
            self::CODE_MATERNITY, self::CODE_PATERNITY => 'bg-pink-500/10 text-pink-600',
            self::CODE_EX_PAKISTAN => 'bg-indigo-500/10 text-indigo-600',
            self::CODE_DISABILITY => 'bg-secondary/10 text-secondary',
            default => 'bg-secondary/10 text-secondary',
        };
    }

    protected static function resolvedLeaveTypeForRequest(HrmsLeaveRequest $request): ?HrmsLeaveType
    {
        $type = $request->leaveType;
        if (! $type) {
            return null;
        }

        if (filled($type->code) && $type->status === 'active') {
            return $type;
        }

        $legacy = self::legacyNameToNatureCode()[(string) $type->name] ?? null;
        if ($legacy === null) {
            return $type;
        }

        $target = HrmsLeaveType::query()
            ->where('code', $legacy['code'])
            ->where('status', 'active')
            ->first();

        return $target ?? $type;
    }

    /**
     * Re-point leave requests & balances from Casual/Sick/Annual/Emergency to official nature types.
     */
    public static function migrateLegacyLeaveRecords(): void
    {
        if (! Schema::hasTable('hrms_leave_requests') || ! Schema::hasTable('hrms_leave_types')) {
            return;
        }

        foreach (self::legacyNameToNatureCode() as $legacyName => $config) {
            $legacyId = HrmsLeaveType::query()->where('name', $legacyName)->value('id');
            $newId = HrmsLeaveType::query()
                ->where('code', $config['code'])
                ->where('status', 'active')
                ->value('id');

            if (! $legacyId || ! $newId || (int) $legacyId === (int) $newId) {
                continue;
            }

            $legacyId = (int) $legacyId;
            $newId = (int) $newId;

            $requests = DB::table('hrms_leave_requests')
                ->where('leaveTypeId', $legacyId)
                ->get(['id', 'lfpSubType']);

            foreach ($requests as $request) {
                $update = ['leaveTypeId' => $newId];
                if (
                    $config['code'] === self::CODE_LFP
                    && $config['lfpSubType']
                    && blank($request->lfpSubType)
                ) {
                    $update['lfpSubType'] = $config['lfpSubType'];
                }

                DB::table('hrms_leave_requests')
                    ->where('id', $request->id)
                    ->update($update);
            }

            if (Schema::hasTable('hrms_leave_balances')) {
                $balances = DB::table('hrms_leave_balances')
                    ->where('leaveTypeId', $legacyId)
                    ->get();

                foreach ($balances as $balance) {
                    $conflict = DB::table('hrms_leave_balances')
                        ->where('employeeId', $balance->employeeId)
                        ->where('leaveTypeId', $newId)
                        ->where('year', $balance->year)
                        ->first();

                    if ($conflict) {
                        DB::table('hrms_leave_balances')
                            ->where('id', $conflict->id)
                            ->update([
                                'usedDays' => (int) $conflict->usedDays + (int) $balance->usedDays,
                                'totalDays' => max((int) $conflict->totalDays, (int) $balance->totalDays),
                            ]);
                        DB::table('hrms_leave_balances')->where('id', $balance->id)->delete();
                    } else {
                        DB::table('hrms_leave_balances')
                            ->where('id', $balance->id)
                            ->update(['leaveTypeId' => $newId]);
                    }
                }
            }
        }
    }

    public static function displayNatureSummary(HrmsLeaveType $type, ?string $lfpSubType, ?string $lfpOtherDetail, ?string $exPakistanPurpose): string
    {
        $name = (string) $type->name;

        if ($type->code === self::CODE_LFP && $lfpSubType) {
            $label = self::lfpSubTypeLabels()[$lfpSubType] ?? $lfpSubType;
            if ($lfpSubType === self::LFP_OTHER && $lfpOtherDetail) {
                $label .= ' — '.$lfpOtherDetail;
            }

            return $name.' ('.$label.')';
        }

        if ($type->code === self::CODE_EX_PAKISTAN && $exPakistanPurpose) {
            return $name.' — Purpose: '.$exPakistanPurpose;
        }

        return $name;
    }

    /**
     * Compact axis label for dashboard charts (avoids diagonal full names).
     */
    public static function chartShortLabel(?HrmsLeaveType $type): string
    {
        if (! $type) {
            return '—';
        }

        $byCode = [
            self::CODE_CASUAL => 'Casual',
            self::CODE_SICK => 'Sick',
            self::CODE_ANNUAL => 'Annual',
            self::CODE_EMERGENCY => 'Emergency',
            self::CODE_LFP => 'LFP',
            self::CODE_LHP => 'LHP',
            self::CODE_EOL => 'EOL',
            self::CODE_RR => 'R&R',
            self::CODE_NOT_DUE => 'Not due',
            self::CODE_MATERNITY => 'Maternity',
            self::CODE_PATERNITY => 'Paternity',
            self::CODE_EX_PAKISTAN => 'Ex-Pak',
            self::CODE_DISABILITY => 'Disability',
        ];

        $code = is_string($type->code) ? trim($type->code) : '';
        if ($code !== '' && isset($byCode[$code])) {
            return $byCode[$code];
        }

        $name = trim((string) $type->name);
        if ($name !== '' && preg_match('/\(([^)]+)\)\s*$/', $name, $matches) === 1) {
            $paren = trim($matches[1]);
            // "R&R Leave" → "R&R"
            $paren = preg_replace('/\s*Leave\s*$/i', '', $paren) ?: $paren;

            return $paren !== '' ? $paren : $name;
        }

        return $name !== '' ? $name : '—';
    }
}

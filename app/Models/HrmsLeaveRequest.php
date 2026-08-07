<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsLeaveRequest extends Model
{
    protected $table = 'hrms_leave_requests';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'leaveTypeId',
        'lfpSubType',
        'lfpOtherDetail',
        'exPakistanPurpose',
        'startDate',
        'endDate',
        'totalDays',
        'reason',
        'status',
        'approvedBy',
        'approvalNote',
        'approvedAt',
        'attachmentFileName',
        'attachmentFilePath',
        'recordedByName',
        'entrySource',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'leaveTypeId' => 'integer',
            'startDate' => 'date',
            'endDate' => 'date',
            'totalDays' => 'integer',
            'approvedBy' => 'integer',
            'approvedAt' => 'datetime',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(HrmsLeaveType::class, 'leaveTypeId');
    }

    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approvedBy', 'loginId');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Reason text for UI — strips demo seed markers (e.g. [HRMS_SEED_ESS]).
     */
    public function displayReason(): string
    {
        return self::formatDisplayReason($this->reason);
    }

    public static function formatDisplayReason(?string $reason): string
    {
        $text = trim((string) $reason);
        if ($text === '') {
            return '';
        }

        $text = preg_replace('/\s*\[HRMS_SEED_[A-Z0-9_]+\]\s*/i', ' ', $text) ?? $text;
        $text = preg_replace("/[ \t]+/", ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    /**
     * Compact leave period for lists (shared by all roles):
     * same day → "May 7"; range → "May 7 - May 25".
     */
    public function displayDateRange(string $empty = '—'): string
    {
        return self::formatDisplayDateRange($this->startDate, $this->endDate, $empty);
    }

    /**
     * Recorder name for UI — strips demo/seed suffixes (e.g. "HR Admin (demo)" → "HR Admin").
     */
    public function displayRecordedByName(): string
    {
        return self::formatDisplayRecordedByName($this->recordedByName);
    }

    public static function formatDisplayRecordedByName(?string $name): string
    {
        $text = trim((string) $name);
        if ($text === '') {
            return '';
        }

        $text = preg_replace('/\s*\((?:demo|sample|test|seed)\)\s*/i', ' ', $text) ?? $text;
        $text = preg_replace('/\s*\[HRMS_SEED_[A-Z0-9_]+\]\s*/i', ' ', $text) ?? $text;
        $text = preg_replace('/\s{2,}/', ' ', $text) ?? $text;

        return trim($text);
    }

    public static function formatDisplayDateRange(mixed $start, mixed $end, string $empty = '—'): string
    {
        $startDate = self::coerceDisplayDate($start);
        $endDate = self::coerceDisplayDate($end);

        if ($startDate && $endDate && $startDate->equalTo($endDate)) {
            return $startDate->format('M j');
        }

        if ($startDate && $endDate) {
            return $startDate->format('M j').' - '.$endDate->format('M j');
        }

        if ($startDate) {
            return $startDate->format('M j');
        }

        if ($endDate) {
            return $endDate->format('M j');
        }

        return $empty;
    }

    private static function coerceDisplayDate(mixed $value): ?\Carbon\CarbonInterface
    {
        if ($value instanceof \Carbon\CarbonInterface) {
            return $value->copy()->startOfDay();
        }

        if ($value instanceof \DateTimeInterface) {
            return \Carbon\Carbon::instance($value)->startOfDay();
        }

        if (is_string($value) && trim($value) !== '') {
            try {
                return \Carbon\Carbon::parse($value)->startOfDay();
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeCharge extends Model
{
    protected $table = 'hrms_employee_charges';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'employeeId',
        'chargeTypeId',
        'designationId',
        'officeScope',
        'placeOfPostingId',
        'orgHeadId',
        'orgRegionalOfficeId',
        'orgSubOfficeId',
        'orgWingId',
        'directorId',
        'deputyDirectorId',
        'assistantDirectorId',
        'startDate',
        'endDate',
        'durationDays',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'chargeTypeId' => 'integer',
            'designationId' => 'integer',
            'placeOfPostingId' => 'integer',
            'orgHeadId' => 'integer',
            'orgRegionalOfficeId' => 'integer',
            'orgSubOfficeId' => 'integer',
            'orgWingId' => 'integer',
            'directorId' => 'integer',
            'deputyDirectorId' => 'integer',
            'assistantDirectorId' => 'integer',
            'startDate' => 'date',
            'endDate' => 'date',
            'durationDays' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function chargeType(): BelongsTo
    {
        return $this->belongsTo(HrmsChargeType::class, 'chargeTypeId');
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'designationId');
    }

    public function placeOfPosting(): BelongsTo
    {
        return $this->belongsTo(HrmsOffice::class, 'placeOfPostingId');
    }

    public function orgHead(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgHead::class, 'orgHeadId');
    }

    public function orgRegionalOffice(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgRegionalOffice::class, 'orgRegionalOfficeId');
    }

    public function orgSubOffice(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgSubOffice::class, 'orgSubOfficeId');
    }

    public function orgWing(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgWing::class, 'orgWingId');
    }

    public function orgDirector(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgDirector::class, 'directorId');
    }

    public function orgDeputyDirector(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgDeputyDirector::class, 'deputyDirectorId');
    }

    public function orgAssistantDirector(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgAssistantDirector::class, 'assistantDirectorId');
    }

    public function scopeActive(Builder $query): Builder
    {
        $today = Carbon::today()->toDateString();

        return $query
            ->where('status', self::STATUS_ACTIVE)
            ->where(function (Builder $q) use ($today): void {
                $q->whereNull('endDate')
                    ->orWhereDate('endDate', '>=', $today);
            });
    }

    public function isCurrentlyActive(): bool
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            return false;
        }

        if (! filled($this->endDate)) {
            return true;
        }

        return $this->endDate->copy()->startOfDay()->gte(Carbon::today()->startOfDay());
    }

    public function durationLabel(): ?string
    {
        if (! filled($this->durationDays) || (int) $this->durationDays <= 0) {
            return null;
        }

        $days = (int) $this->durationDays;

        return $days === 1 ? __('1 day') : __(':count days', ['count' => $days]);
    }

    public function chargeTypeLabel(): string
    {
        if ($this->relationLoaded('chargeType') && $this->chargeType) {
            return (string) $this->chargeType->name;
        }

        if (filled($this->chargeTypeId)) {
            $name = HrmsChargeType::query()->whereKey($this->chargeTypeId)->value('name');

            return filled($name) ? (string) $name : __('Charge');
        }

        return __('Charge');
    }

    /**
     * Soft badge classes per charge type (Employee Records list chips).
     */
    public static function badgeClassForType(?string $name, int|string|null $typeId = null): string
    {
        $palette = [
            'bg-primary/10 text-primary',
            'bg-info/10 text-info',
            'bg-tealmain/10 text-tealmain',
            'bg-indigomain/10 text-indigomain',
            'bg-purplemain/10 text-purplemain',
            'bg-orangemain/10 text-orangemain',
            'bg-success/10 text-success',
            'bg-secondary/10 text-secondary',
        ];

        if (filled($typeId) && is_numeric($typeId)) {
            $index = (((int) $typeId) - 1) % count($palette);
            if ($index < 0) {
                $index = 0;
            }

            return $palette[$index];
        }

        $needle = strtolower(trim((string) $name));
        if ($needle === '') {
            return 'bg-secondary/10 text-secondary';
        }

        return $palette[crc32($needle) % count($palette)];
    }

    /**
     * Soft badge classes per charge status (Employee Records list chips).
     */
    public static function badgeClassForStatus(?string $status): string
    {
        $needle = strtolower(trim((string) $status));

        return match ($needle) {
            self::STATUS_ACTIVE, 'active' => 'bg-success/10 text-success',
            self::STATUS_COMPLETED, 'completed' => 'bg-info/10 text-info',
            self::STATUS_CANCELLED, 'cancelled' => 'bg-danger/10 text-danger',
            default => 'bg-secondary/10 text-secondary',
        };
    }
}

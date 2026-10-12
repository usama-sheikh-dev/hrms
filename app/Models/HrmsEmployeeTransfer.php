<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HrmsEmployeeTransferPlacement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeTransfer extends Model
{
    protected $table = 'hrms_employee_transfers';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'fromOfficeScope',
        'toOfficeScope',
        'fromOrgHeadId',
        'fromOrgRegionalOfficeId',
        'fromOrgSubOfficeId',
        'fromOrgWingId',
        'fromOrgSectionId',
        'fromOrgSubSection1Id',
        'fromOrgSubSection2Id',
        'toOrgHeadId',
        'toOrgRegionalOfficeId',
        'toOrgSubOfficeId',
        'toOrgWingId',
        'toOrgSectionId',
        'toOrgSubSection1Id',
        'toOrgSubSection2Id',
        'fromDesignationId',
        'toDesignationId',
        'orderNumber',
        'orderDate',
        'effectiveDate',
        'reason',
        'status',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'fromOrgHeadId' => 'integer',
            'fromOrgRegionalOfficeId' => 'integer',
            'fromOrgSubOfficeId' => 'integer',
            'fromOrgWingId' => 'integer',
            'fromOrgSectionId' => 'integer',
            'fromOrgSubSection1Id' => 'integer',
            'fromOrgSubSection2Id' => 'integer',
            'toOrgHeadId' => 'integer',
            'toOrgRegionalOfficeId' => 'integer',
            'toOrgSubOfficeId' => 'integer',
            'toOrgWingId' => 'integer',
            'toOrgSectionId' => 'integer',
            'toOrgSubSection1Id' => 'integer',
            'toOrgSubSection2Id' => 'integer',
            'fromDesignationId' => 'integer',
            'toDesignationId' => 'integer',
            'orderDate' => 'date',
            'effectiveDate' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function fromOrgHead(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgHead::class, 'fromOrgHeadId');
    }

    public function fromOrgRegionalOffice(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgRegionalOffice::class, 'fromOrgRegionalOfficeId');
    }

    public function fromOrgSubOffice(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgSubOffice::class, 'fromOrgSubOfficeId');
    }

    public function fromOrgWing(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgWing::class, 'fromOrgWingId');
    }

    public function fromOrgSection(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgDirector::class, 'fromOrgSectionId');
    }

    public function fromOrgSubSection1(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgDeputyDirector::class, 'fromOrgSubSection1Id');
    }

    public function fromOrgSubSection2(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgAssistantDirector::class, 'fromOrgSubSection2Id');
    }

    public function toOrgHead(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgHead::class, 'toOrgHeadId');
    }

    public function toOrgRegionalOffice(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgRegionalOffice::class, 'toOrgRegionalOfficeId');
    }

    public function toOrgSubOffice(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgSubOffice::class, 'toOrgSubOfficeId');
    }

    public function toOrgWing(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgWing::class, 'toOrgWingId');
    }

    public function toOrgSection(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgDirector::class, 'toOrgSectionId');
    }

    public function toOrgSubSection1(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgDeputyDirector::class, 'toOrgSubSection1Id');
    }

    public function toOrgSubSection2(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgAssistantDirector::class, 'toOrgSubSection2Id');
    }

    public function fromDesignation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'fromDesignationId');
    }

    public function toDesignation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'toDesignationId');
    }

    public function fromPlacementSummary(): string
    {
        return HrmsEmployeeTransferPlacement::placementSummary($this, 'from');
    }

    public function toPlacementSummary(): string
    {
        return HrmsEmployeeTransferPlacement::placementSummary($this, 'to');
    }

    /**
     * @return list<string>
     */
    public static function relationNames(): array
    {
        return [
            'fromOrgHead',
            'fromOrgRegionalOffice',
            'fromOrgSubOffice',
            'fromOrgWing',
            'fromOrgSection',
            'fromOrgSubSection1',
            'fromOrgSubSection2',
            'toOrgHead',
            'toOrgRegionalOffice',
            'toOrgSubOffice',
            'toOrgWing',
            'toOrgSection',
            'toOrgSubSection1',
            'toOrgSubSection2',
            'fromDesignation',
            'toDesignation',
        ];
    }
}

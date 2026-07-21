<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeePosting extends Model
{
    protected $table = 'hrms_employee_postings';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'positionId',
        'postingSlotId',
        'officeScope',
        'placeOfPosting',
        'designationId',
        'orgHeadId',
        'orgRegionalOfficeId',
        'orgSubOfficeId',
        'orgWingId',
        'orgSectionId',
        'orgSubSection1Id',
        'orgSubSection2Id',
        'sectionName',
        'postId',
        'centreId',
        'sectionId',
        'actualPayScaleId',
        'sanctionedDesignation',
        'workingAsDesignation',
        'dateFrom',
        'dateTo',
        'duration',
        'timeScaleEnabled',
        'timeScaleBps',
        'timeScaleDate',
        'chargeType',
        'chargePositionId',
        'chargeDesignationId',
        'chargePeriod',
        'chargePeriodFrom',
        'chargePeriodTo',
        'chargeDuration',
        'remarks',
        'isCurrent',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'positionId' => 'integer',
            'postingSlotId' => 'integer',
            'designationId' => 'integer',
            'orgHeadId' => 'integer',
            'orgRegionalOfficeId' => 'integer',
            'orgSubOfficeId' => 'integer',
            'orgWingId' => 'integer',
            'orgSectionId' => 'integer',
            'orgSubSection1Id' => 'integer',
            'orgSubSection2Id' => 'integer',
            'postId' => 'integer',
            'centreId' => 'integer',
            'sectionId' => 'integer',
            'actualPayScaleId' => 'integer',
            'chargePositionId' => 'integer',
            'chargeDesignationId' => 'integer',
            'isCurrent' => 'boolean',
            'timeScaleEnabled' => 'boolean',
            'timeScaleBps' => 'integer',
            'dateFrom' => 'date',
            'dateTo' => 'date',
            'timeScaleDate' => 'date',
            'chargePeriodFrom' => 'date',
            'chargePeriodTo' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(HrmsPost::class, 'postId');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(HrmsPosition::class, 'positionId');
    }

    public function postingSlot(): BelongsTo
    {
        return $this->belongsTo(HrmsPostingSlot::class, 'postingSlotId');
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'designationId');
    }

    public function orgSection(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgSection::class, 'orgSectionId');
    }

    public function chargeDesignation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'chargeDesignationId');
    }

    public function chargePosition(): BelongsTo
    {
        return $this->belongsTo(HrmsPosition::class, 'chargePositionId');
    }
}

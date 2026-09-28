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
        'sanctionedDesignation',
        'workingAsDesignation',
        'dateFrom',
        'dateTo',
        'duration',
        'timeScaleEnabled',
        'timeScaleBps',
        'timeScaleDate',
        'remarks',
        'isCurrent',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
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
            'isCurrent' => 'boolean',
            'timeScaleEnabled' => 'boolean',
            'timeScaleBps' => 'integer',
            'dateFrom' => 'date',
            'dateTo' => 'date',
            'timeScaleDate' => 'date',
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

    public function designation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'designationId');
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

    public function orgSection(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgDirector::class, 'orgSectionId');
    }

    public function orgSubSection1(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgDeputyDirector::class, 'orgSubSection1Id');
    }

    public function orgSubSection2(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgAssistantDirector::class, 'orgSubSection2Id');
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(HrmsOffice::class, 'centreId');
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsJob extends Model
{
    protected $table = 'hrms_jobs';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    /** @var list<string> */
    public const STATUSES = ['draft', 'open'];

    /** Statuses available when creating or editing a job posting (Draft / Published). */
    public const FORM_STATUSES = ['draft', 'open'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'positionsCount' => 1,
        'publishChannelJobPortal' => false,
        'publishChannelNavttc' => false,
        'publishChannelMedia' => false,
    ];

    protected $fillable = [
        'jobCode',
        'title',
        'bps',
        'orgWingId',
        'description',
        'summary',
        'responsibilities',
        'requirements',
        'qualifications',
        'preferredSkills',
        'benefits',
        'applicationInstructions',
        'applicationEmail',
        'experienceLevel',
        'location',
        'employmentType',
        'minimumExperienceYears',
        'closesAt',
        'positionsCount',
        'status',
        'publishedAt',
        'postedBy',
        'publishChannelJobPortal',
        'publishChannelNavttc',
        'publishChannelMedia',
    ];

    protected function casts(): array
    {
        return [
            'orgWingId' => 'integer',
            'positionsCount' => 'integer',
            'minimumExperienceYears' => 'integer',
            'postedBy' => 'integer',
            'closesAt' => 'date',
            'publishedAt' => 'datetime',
            'publishChannelJobPortal' => 'boolean',
            'publishChannelNavttc' => 'boolean',
            'publishChannelMedia' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function orgWing(): BelongsTo
    {
        return $this->belongsTo(HrmsOrgWing::class, 'orgWingId');
    }

    public function postedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'postedBy', 'loginId');
    }

    public static function generateJobCode(): string
    {
        return \App\Services\HrmsCodeGenerator::next('JOB', 'hrms_jobs', 'jobCode');
    }

    public function isPublished(): bool
    {
        return $this->status === 'open';
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsJob extends Model
{
    protected $table = 'hrms_jobs';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    /** @var list<string> */
    public const STATUSES = ['draft', 'open', 'closed', 'on_hold'];

    /** Statuses available when creating or editing a job posting. */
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

    public function applications(): HasMany
    {
        return $this->hasMany(HrmsJobApplication::class, 'jobId');
    }

    public static function generateJobCode(): string
    {
        $year = now()->format('Y');
        $prefix = 'JOB-'.$year.'-';
        $last = static::query()
            ->where('jobCode', 'LIKE', $prefix.'%')
            ->orderByDesc('id')
            ->value('jobCode');

        $seq = 1;
        if (is_string($last) && preg_match('/-(\d+)$/', $last, $m)) {
            $seq = (int) $m[1] + 1;
        }

        do {
            $code = $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $seq++;
        } while (static::query()->where('jobCode', $code)->exists());

        return $code;
    }

    public function isPublished(): bool
    {
        return $this->status === 'open';
    }
}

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

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'positionsCount' => 1,
    ];

    protected $fillable = [
        'title',
        'departmentId',
        'description',
        'requirements',
        'experienceLevel',
        'positionsCount',
        'status',
        'postedBy',
    ];

    protected function casts(): array
    {
        return [
            'departmentId' => 'integer',
            'positionsCount' => 'integer',
            'postedBy' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrmsDepartment::class, 'departmentId');
    }

    public function postedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'postedBy', 'loginId');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(HrmsJobApplication::class, 'jobId');
    }
}

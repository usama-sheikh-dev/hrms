<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Job extends Model
{
    use HasFactory;

    protected $table = 'tbl_ref_jobs';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'jodId'; // Note: Database has typo 'jodId' instead of 'jobId'

    protected $fillable = [
        'jodId',
        'jobName',
    ];

    protected $casts = [
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    /**
     * Custom timestamp column names (camelCase instead of snake_case).
     */
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    /**
     * Get the convenor infos for this job type.
     * Note: Uses 'jobTypeId' (camelCase) - maps to tbl_conveners_info.jobTypeId
     */
    public function convenorInfos(): HasMany
    {
        return $this->hasMany(ConvenorInfo::class, 'jobTypeId', 'jodId');
    }
}






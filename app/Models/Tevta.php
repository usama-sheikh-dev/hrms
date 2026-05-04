<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tevta extends Model
{
    use HasFactory;

    protected $table = 'tbl_ref_tevta';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'tevtaId';

    protected $fillable = [
        'tevtaName',
        'provinceId', // Note: Database uses provinceId, not regionId
    ];

    protected $casts = [
        'tevtaId' => 'integer',
        'provinceId' => 'integer',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    /**
     * Custom timestamp column names (camelCase instead of snake_case).
     */
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    /**
     */
    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'provinceId', 'provinceId');
    }
    /**
     * Get the qualification awarding bodies for this tevta.
     */
    public function qualificationAwardingBodies()
    {
        return $this->hasMany(QualificationAwardingBody::class, 'tevta_id');
    }
}




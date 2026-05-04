<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QualificationType extends Model
{
    use HasFactory;

    /**
     * Table: tbl_ref_qualificationtype
     * This replaces the old trade_types table
     */
    protected $table = 'tbl_ref_qualificationtype';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'qualTypeId';

    protected $fillable = [
        'qualificaitonType', // Note: Database has typo 'qualificaitonType' instead of 'qualificationType'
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
     * Get the qualifications for this qualification type.
     * Note: Uses 'qualTypeId' (camelCase)
     */
    public function qualifications(): HasMany
    {
        return $this->hasMany(Qualification::class, 'qualTypeId', 'qualTypeId');
    }

    /**
     * Alias for backward compatibility
     */
    public function trades(): HasMany
    {
        return $this->qualifications();
    }

    /**
     * Accessor for name (backward compatibility)
     */
    public function getNameAttribute(): ?string
    {
        return $this->qualificaitonType;
    }
}

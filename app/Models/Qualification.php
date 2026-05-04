<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Qualification extends Model
{
    use HasFactory;

    /**
     * Table: tbl_qualification_registration
     * Column mappings:
     * - id = qualificationId
     * - code = iscedId
     * - tradeTypeId = qualTypeId
     * - tradeLevelId = NvqfLevelId (to be added or use nvqf_level)
     */
    protected $table = 'tbl_qualification_registration';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'qualificationId';

    protected $fillable = [
        'qualification_code',
        'qualification_title',
        'qualification_title_abrv',
        'abbrnm',
        'version',
        'date',
        'nvqf_level',
        'tradeId', // Legacy field
        'trade', // Legacy field
        't_credit',
        'purpose_of_qualification',
        'qualification_detail_competency',
        'total_compuls_credit',
        'total_elect_credit',
        'eq_ccredit_p_req',
        'req_accum_credit',
        'req_award_qualification',
        'trans_arrangment',
        'standardSetBodiesId',
        'standardSetBodies',
        'standardSetBodies_other',
        'industryQS',
        'certificationBodies',
        'iscedId', // Maps to 'code' in old Trade model
        'remarks',
        'isced_broad_field',
        'isced_narrow_field',
        'isced_detailed_field',
        'assess_pack',
        'compStandard',
        'curriculum',
        'learnGuide',
        'trainerGuide',
        'qualTypeId', // Maps to 'tradeTypeId' in old Trade model
        'nvqf_level', // Foreign key to nvqf_levels.id (existing column)
        'sectorId', // Foreign key to sectors table (to be added)
        'active',
    ];

    protected $casts = [
        'qualificationId' => 'integer',
        'version' => 'integer',
        'nvqf_level' => 'integer',
        'tradeId' => 'integer',
        't_credit' => 'float',
        'total_compuls_credit' => 'float',
        'total_elect_credit' => 'float',
        'standardSetBodiesId' => 'integer',
        'iscedId' => 'integer',
        'qualTypeId' => 'integer',
        'nvqf_level' => 'integer',
        'sectorId' => 'integer',
        'active' => 'boolean',
        'date' => 'date',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    /**
     * Custom timestamp column names (camelCase instead of snake_case).
     */
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    /**
     * Get the qualification type that owns the qualification.
     * Note: Uses 'qualTypeId' - maps to tbl_ref_qualificationtype.qualTypeId
     */
    public function qualificationType(): BelongsTo
    {
        return $this->belongsTo(QualificationType::class, 'qualTypeId', 'qualTypeId');
    }

    /**
     * Alias for backward compatibility
     */
    public function tradeType(): BelongsTo
    {
        return $this->qualificationType();
    }

    /**
     * Get the ISCED sector that owns the qualification.
     * Note: Uses 'iscedId' - maps to isced_main.iscedId
     */
    public function iscedMain(): BelongsTo
    {
        return $this->belongsTo(IscedMain::class, 'iscedId', 'iscedId');
    }

    /**
     * Get the sector that owns the qualification.
     * Note: Uses 'sectorId' - maps to sectors.id
     */
    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class, 'sectorId', 'id');
    }

    /**
     * Get the qualification level that owns the qualification.
     * Note: Uses 'nvqf_level' - maps to nvqf_levels.id
     */
    public function nvqfLevel(): BelongsTo
    {
        return $this->belongsTo(NvqfLevel::class, 'nvqf_level', 'id');
    }

    /**
     * Alias for backward compatibility
     */
    public function tradeLevel(): BelongsTo
    {
        return $this->nvqfLevel();
    }

    /**
     * Alias for backward compatibility
     */
    public function qualificationLevel(): BelongsTo
    {
        return $this->nvqfLevel();
    }

    /**
     * Get the labs for this qualification.
     * Note: Uses 'qualId' in tbl_labs table (maps to Qualification.qualificationId)
     */
    public function labs(): HasMany
    {
        return $this->hasMany(Lab::class, 'qualId', 'qualificationId');
    }

    /**
     * Accessor for trade_name (backward compatibility)
     */
    public function getTradeNameAttribute(): ?string
    {
        return $this->qualification_title ?? $this->trade;
    }

    /**
     * Accessor for code (backward compatibility)
     */
    public function getCodeAttribute(): ?int
    {
        return $this->iscedId;
    }
}

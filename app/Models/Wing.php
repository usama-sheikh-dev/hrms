<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wing extends Model
{
    use HasFactory;

    protected $table = 'navttc_wings';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'wingId';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'wingName',      // Maps to wingName (camelCase in database)
        'departmentName', // Maps to departmentName (camelCase in database)
    ];

    /**
     * Custom timestamp column names (camelCase instead of snake_case).
     */
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    protected $casts = [
        'wingId' => 'integer',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    /**
     * Get the convenor infos for this wing.
     * Note: Uses 'wingId' (camelCase) - maps to tbl_conveners_info.wingId
     */
    public function convenorInfos(): HasMany
    {
        return $this->hasMany(ConvenorInfo::class, 'wingId', 'wingId');
    }
}








<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sector extends Model
{
    use HasFactory;

    /**
     * Table: sectors
     * This table will be created via migration
     */
    protected $table = 'sectors';

    protected $fillable = [
        'name',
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
     * Get the qualifications for this sector.
     * Note: Uses 'sectorId' (camelCase)
     */
    public function qualifications(): HasMany
    {
        return $this->hasMany(Qualification::class, 'sectorId', 'id');
    }

    /**
     * Alias for backward compatibility
     */
    public function trades()
    {
        return $this->qualifications();
    }
}




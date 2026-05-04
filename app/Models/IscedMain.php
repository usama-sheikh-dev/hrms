<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IscedMain extends Model
{
    /**
     * Table: isced_main (ISCED field / sector).
     * Used to filter qualifications by sector in firm registration.
     */
    protected $table = 'isced_main';

    protected $primaryKey = 'iscedId';

    public $incrementing = true;

    protected $fillable = [
        'iscedField',
    ];

    /**
     * Qualifications in this sector (tbl_qualification_registration.iscedId).
     */
    public function qualifications(): HasMany
    {
        return $this->hasMany(Qualification::class, 'iscedId', 'iscedId');
    }

    /**
     * Scope: only sectors that have at least one qualification.
     */
    public function scopeWithQualifications($query)
    {
        return $query->whereHas('qualifications');
    }
}

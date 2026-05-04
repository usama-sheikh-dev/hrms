<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IssuingAuthority extends Model
{
    use HasFactory;

    protected $table = 'tbl_ref_issuing_authorities';

    protected $fillable = [
        'name',
        'description',
    ];

    protected $casts = [
        'id' => 'integer',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    /**
     * Custom timestamp column names (camelCase instead of snake_case).
     */
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    public function firmRegistrations()
    {
        return $this->hasMany(RegRegistrationDocuments::class, 'issuingAuthorityId', 'id');
    }
}



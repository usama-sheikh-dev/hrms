<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApplicationType extends Model
{
    use HasFactory;

    protected $table = 'tbl_ref_application_types';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'applicationTypeId';

    protected $fillable = [
        'typeName',
    ];

    protected $casts = [
        'applicationTypeId' => 'integer',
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
        return $this->hasMany(RegRegistrationDocuments::class, 'applicationTypeId', 'applicationTypeId');
    }
}



<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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

    protected $casts = [
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    /**
     * Custom timestamp column names (camelCase instead of snake_case).
     */
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';
}

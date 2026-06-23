<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsQualification extends Model
{
    protected $table = 'hrms_qualifications';

    public $timestamps = false;

    protected $fillable = [
        'index_no',
        'name',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'index_no' => 'integer',
            'active' => 'integer',
        ];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(HrmsEmployee::class, 'qualificationId');
    }
}

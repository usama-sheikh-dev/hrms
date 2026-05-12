<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AmsHrQualification extends Model
{
    protected $table = 'ams_hr_qualifications';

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
        return $this->hasMany(HrmsEmployee::class, 'qualification_id');
    }
}

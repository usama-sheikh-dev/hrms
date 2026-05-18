<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmsCandidate extends Model
{
    protected $table = 'hrms_candidates';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = null;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'resumePath',
    ];

    protected function casts(): array
    {
        return [
            'createdAt' => 'datetime',
        ];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(HrmsJobApplication::class, 'candidateId');
    }
}

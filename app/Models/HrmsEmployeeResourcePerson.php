<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeResourcePerson extends Model
{
    protected $table = 'hrms_employee_resource_person';
    public static $snakeAttributes = false;
    public const CREATED_AT = 'createdAt';
    public const UPDATED_AT = 'updatedAt';

    protected $fillable = ['employeeId', 'termDays', 'expiryDate'];

    protected function casts(): array
    {
        return ['employeeId' => 'integer', 'termDays' => 'integer', 'expiryDate' => 'date', 'createdAt' => 'datetime', 'updatedAt' => 'datetime'];
    }

    public function employee(): BelongsTo { return $this->belongsTo(HrmsEmployee::class, 'employeeId'); }
}

<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeDeathCase extends Model
{
    protected $table = 'hrms_employee_death_cases';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'dateOfDeath',
        'placeOfDeath',
        'deathCauseId',
        'deathCertificateNo',
        'intimationDate',
        'caseReference',
        'remarks',
        'documentPath',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'deathCauseId' => 'integer',
            'dateOfDeath' => 'date',
            'intimationDate' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function deathCause(): BelongsTo
    {
        return $this->belongsTo(HrmsDeathCause::class, 'deathCauseId');
    }
}

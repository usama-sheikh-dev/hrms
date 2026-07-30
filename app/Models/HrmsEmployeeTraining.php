<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeTraining extends Model
{
    protected $table = 'hrms_employee_trainings';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    public const LOCATION_LOCAL = 'local';

    public const LOCATION_FOREIGN = 'foreign';

    protected $fillable = [
        'employeeId',
        'title',
        'locationType',
        'organizedBy',
        'countryCity',
        'dateFrom',
        'dateTo',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'dateFrom' => 'date',
            'dateTo' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    /**
     * @return array<string, string>
     */
    public static function locationTypeOptions(): array
    {
        return [
            self::LOCATION_LOCAL => __('Local'),
            self::LOCATION_FOREIGN => __('Foreign'),
        ];
    }

    public function locationTypeLabel(): string
    {
        return self::locationTypeOptions()[$this->locationType] ?? (string) ($this->locationType ?: '—');
    }
}

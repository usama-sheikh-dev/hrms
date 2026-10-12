<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsDeputation extends Model
{
    protected $table = 'hrms_deputations';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'borrowingDepartment',
        'payScale',
        'designation',
        'deputationPeriodYears',
        'startDate',
        'endDate',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'deputationPeriodYears' => 'integer',
            'startDate' => 'date',
            'endDate' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    /**
     * @return array<int, string>
     */
    public static function periodYearOptions(int $max = 10): array
    {
        $options = [];
        for ($i = 1; $i <= $max; $i++) {
            $options[$i] = $i === 1 ? __('1 Year') : __(':count Years', ['count' => $i]);
        }

        return $options;
    }

    /**
     * Employment Detail / legacy period dropdowns (1 year, 2 years, …).
     *
     * @return array<int, string>
     */
    public static function yearOptions(int $max = 5): array
    {
        $options = [];
        for ($i = 1; $i <= $max; $i++) {
            $options[$i] = $i === 1 ? '1 year' : $i.' years';
        }

        return $options;
    }

    /**
     * Employment Detail: first-time posting Yes/No.
     *
     * @return array<string, string>
     */
    public static function firstTimeOptions(): array
    {
        return [
            'yes' => 'Yes',
            'no' => 'No',
        ];
    }

    /**
     * Employment Detail: deputation term when first-time = No.
     *
     * @return array<string, string>
     */
    public static function termOptions(): array
    {
        return [
            '2nd' => '2nd',
            '3rd' => '3rd',
            '4th' => '4th',
            '5th' => '5th',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            'active' => 'Active',
            'extended' => 'Extended',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ];
    }
}

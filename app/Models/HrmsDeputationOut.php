<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsDeputationOut extends Model
{
    protected $table = 'hrms_deputation_out';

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

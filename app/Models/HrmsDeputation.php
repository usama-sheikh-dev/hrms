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
        'parentOffice',
        'borrowingDepartment',
        'parentOfficeDesignation',
        'parentOfficePayScale',
        'occupationalGroupCtp',
        'dateOfEntryIntoGovtService',
        'dateOfSuperannuation',
        'initialDeputationPeriodYears',
        'dateOfJoiningInNavttc',
        'dateOfCompletionOfDeputation',
        'deputationAgainstDesignationId',
        'payScaleInNavttc',
        'firstTimePostingInNavttc',
        'deputationTermNumber',
        'deputationFileNo',
        'extensionFurtherPeriodYears',
        'extendedWithEffectFrom',
        'dateOfExpiryOfDeputation',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'deputationAgainstDesignationId' => 'integer',
            'initialDeputationPeriodYears' => 'integer',
            'extensionFurtherPeriodYears' => 'integer',
            'dateOfEntryIntoGovtService' => 'date',
            'dateOfSuperannuation' => 'date',
            'dateOfJoiningInNavttc' => 'date',
            'dateOfCompletionOfDeputation' => 'date',
            'extendedWithEffectFrom' => 'date',
            'dateOfExpiryOfDeputation' => 'date',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function deputationAgainstDesignation(): BelongsTo
    {
        return $this->belongsTo(HrmsDesignation::class, 'deputationAgainstDesignationId');
    }

    /**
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

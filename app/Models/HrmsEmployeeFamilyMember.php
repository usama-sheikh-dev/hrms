<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeFamilyMember extends Model
{
    protected $table = 'hrms_employee_family_members';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'employeeId',
        'name',
        'dateOfBirth',
        'gender',
        'relationship',
        'sortOrder',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'dateOfBirth' => 'date',
            'gender' => 'integer',
            'sortOrder' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    /**
     * Form select options from tbl_ref_gender.
     *
     * @return array<string, string>
     */
    public static function genderOptions(): array
    {
        return RefGender::formSelectOptions();
    }

    public static function genderLabel(?string $value): string
    {
        return RefGender::labelFor($value);
    }

    /**
     * @return array<string, string>
     */
    public static function relationshipOptions(): array
    {
        return [
            'spouse' => __('Spouse'),
            'father' => __('Father'),
            'mother' => __('Mother'),
            'son' => __('Son'),
            'daughter' => __('Daughter'),
            'brother' => __('Brother'),
            'sister' => __('Sister'),
            'other' => __('Other'),
        ];
    }

    public static function relationshipLabel(?string $value): string
    {
        return self::relationshipOptions()[$value] ?? (string) ($value ?: '—');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }
}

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

    public const GENDER_MALE = 'male';

    public const GENDER_FEMALE = 'female';

    public const GENDER_OTHER = 'other';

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
            'sortOrder' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function genderOptions(): array
    {
        return [
            self::GENDER_MALE => __('Male'),
            self::GENDER_FEMALE => __('Female'),
            self::GENDER_OTHER => __('Other'),
        ];
    }

    public static function genderLabel(?string $value): string
    {
        return self::genderOptions()[$value] ?? (string) ($value ?: '—');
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

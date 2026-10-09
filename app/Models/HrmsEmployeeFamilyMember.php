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
            'relationship' => 'integer',
            'sortOrder' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    /**
     * Form select options from tbl_ref_gender.
     *
     * @return array<int, string>
     */
    public static function genderOptions(): array
    {
        return RefGender::formSelectOptions();
    }

    public static function genderLabel(int|string|null $value): string
    {
        return RefGender::labelFor($value);
    }

    /**
     * Form select options from hrms_relationship.
     *
     * @return array<int, string>
     */
    public static function relationshipOptions(): array
    {
        return HrmsRelationship::formSelectOptions();
    }

    public static function relationshipLabel(int|string|null $value): string
    {
        return HrmsRelationship::labelFor($value);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }

    public function relationshipRef(): BelongsTo
    {
        return $this->belongsTo(HrmsRelationship::class, 'relationship');
    }
}

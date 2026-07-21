<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrmsAccommodationType extends Model
{
    protected $table = 'hrms_accommodation_types';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'code',
        'name',
        'sortOrder',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'sortOrder' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * @return array<string, string>
     */
    public static function selectOptions(): array
    {
        return static::query()
            ->active()
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->pluck('name', 'code')
            ->all();
    }

    /**
     * Accommodation types are deactivated, not removed, when deleted from admin.
     */
    public function delete()
    {
        if (! $this->exists) {
            return null;
        }

        if ($this->status === 'inactive') {
            return true;
        }

        $this->status = 'inactive';

        return $this->save();
    }
}

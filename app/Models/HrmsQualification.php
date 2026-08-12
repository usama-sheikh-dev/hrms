<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class HrmsQualification extends Model
{
    protected $table = 'hrms_qualifications';

    public $timestamps = false;

    protected $fillable = [
        'index_no',
        'name',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'index_no' => 'integer',
            'active' => 'integer',
        ];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(HrmsEmployee::class, 'qualificationId');
    }

    /**
     * Highest Qualification dropdown options from `hrms_qualifications`.
     *
     * @return array<string, string> id => name
     */
    public static function optionsForSelect(?int $includeId = null): array
    {
        if (! Schema::hasTable('hrms_qualifications')) {
            return [];
        }

        $options = static::query()
            ->where('active', 1)
            ->orderBy('index_no')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(fn ($name, $id): array => [(string) $id => (string) $name])
            ->all();

        if ($includeId !== null && $includeId > 0 && ! array_key_exists((string) $includeId, $options)) {
            $qualification = static::query()->find($includeId);
            if ($qualification) {
                $options[(string) $qualification->id] = (string) $qualification->name;
            }
        }

        return $options;
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class HrmsRelationship extends Model
{
    protected $table = 'hrms_relationship';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'name',
        'sortOrder',
        'isActive',
    ];

    protected function casts(): array
    {
        return [
            'sortOrder' => 'integer',
            'isActive' => 'boolean',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function familyMembers(): HasMany
    {
        return $this->hasMany(HrmsEmployeeFamilyMember::class, 'relationship');
    }

    /**
     * Form select options: id => name (active only).
     *
     * @return array<int, string>
     */
    public static function formSelectOptions(): array
    {
        return once(function (): array {
            if (! Schema::hasTable('hrms_relationship')) {
                return [];
            }

            $options = [];

            foreach (
                self::query()
                    ->where('isActive', true)
                    ->orderBy('sortOrder')
                    ->orderBy('id')
                    ->get(['id', 'name']) as $row
            ) {
                $id = (int) ($row->id ?? 0);
                $label = trim((string) ($row->name ?? ''));
                if ($id <= 0 || $label === '') {
                    continue;
                }

                $options[$id] = $label;
            }

            return $options;
        });
    }

    /**
     * @return list<string>
     */
    public static function allowedStorageValues(): array
    {
        return array_map(
            static fn (int $id): string => (string) $id,
            array_keys(self::formSelectOptions()),
        );
    }

    public static function labelFor(int|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $options = self::formSelectOptions();

        if (is_numeric($value)) {
            $id = (int) $value;
            if (isset($options[$id])) {
                return $options[$id];
            }

            // Inactive / all rows fallback for historical display.
            if (Schema::hasTable('hrms_relationship')) {
                $row = self::query()->find($id);
                if ($row) {
                    return trim((string) $row->name) !== '' ? (string) $row->name : '—';
                }
            }
        }

        $key = strtolower(trim((string) $value));
        if ($key === '') {
            return '—';
        }

        foreach ($options as $label) {
            if (strtolower($label) === $key) {
                return $label;
            }
        }

        return ucfirst($key);
    }

    public static function idFor(int|string|null $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $options = self::formSelectOptions();

        if (is_numeric($value)) {
            $id = (int) $value;
            if (isset($options[$id])) {
                return $id;
            }
        }

        $key = strtolower(trim((string) $value));
        foreach ($options as $id => $label) {
            if (strtolower($label) === $key) {
                return (int) $id;
            }
        }

        return null;
    }
}

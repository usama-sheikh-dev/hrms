<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class RefGender extends Model
{
    protected $table = 'tbl_ref_gender';

    protected $primaryKey = 'genderId';

    public $incrementing = true;

    protected $fillable = [
        'gender',
    ];

    /**
     * Form select options: genderId => label.
     *
     * @return array<int, string>
     */
    public static function formSelectOptions(): array
    {
        return once(function (): array {
            if (! Schema::hasTable('tbl_ref_gender')) {
                return [];
            }

            $options = [];

            foreach (self::query()->orderBy('genderId')->get(['genderId', 'gender']) as $row) {
                $id = (int) ($row->genderId ?? 0);
                $label = trim((string) ($row->gender ?? ''));
                if ($id <= 0 || $label === '') {
                    continue;
                }

                $options[$id] = $label;
            }

            return $options;
        });
    }

    /**
     * Allowed form/storage values (stringified gender IDs for Rule::in).
     *
     * @return list<string>
     */
    public static function allowedStorageValues(): array
    {
        return array_map(
            static fn (int $id): string => (string) $id,
            array_keys(self::formSelectOptions()),
        );
    }

    /**
     * Honorific for profile/PDF display: Male → Mr., Female → Ms.
     */
    public static function honorificFor(int|string|null $value): ?string
    {
        $label = strtolower(trim(self::labelFor($value)));
        if ($label === '' || $label === '—') {
            return null;
        }

        // Check female before male (because "female" contains "male").
        if ($label === 'female' || str_starts_with($label, 'female')) {
            return 'Ms.';
        }

        if ($label === 'male' || str_starts_with($label, 'male')) {
            return 'Mr.';
        }

        return null;
    }

    /**
     * Resolve a display label for a stored genderId (or legacy name string).
     */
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
        }

        $key = strtolower(trim((string) $value));
        if ($key === '') {
            return '—';
        }

        // Legacy string storage (male / female / other / transgender).
        foreach ($options as $label) {
            if (strtolower($label) === $key) {
                return $label;
            }
        }

        if ($key === 'other') {
            foreach ($options as $label) {
                if (strtolower($label) === 'transgender') {
                    return $label;
                }
            }

            return __('Other');
        }

        return ucfirst($key);
    }

    /**
     * Map a legacy name (or id) to a genderId from tbl_ref_gender.
     */
    public static function idFor(int|string|null $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            $id = (int) $value;
            if (isset(self::formSelectOptions()[$id])) {
                return $id;
            }
        }

        $key = strtolower(trim((string) $value));
        if ($key === 'other') {
            $key = 'transgender';
        }

        foreach (self::formSelectOptions() as $id => $label) {
            if (strtolower($label) === $key) {
                return (int) $id;
            }
        }

        return null;
    }
}

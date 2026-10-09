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
     * Form select options: storage key => label.
     * Keys are lowercased gender names (e.g. male, female, transgender).
     *
     * @return array<string, string>
     */
    public static function formSelectOptions(): array
    {
        return once(function (): array {
            if (! Schema::hasTable('tbl_ref_gender')) {
                return [
                    'male' => 'Male',
                    'female' => 'Female',
                    'other' => 'Other',
                ];
            }

            $options = [];

            foreach (self::query()->orderBy('genderId')->get(['gender']) as $row) {
                $label = trim((string) ($row->gender ?? ''));
                if ($label === '') {
                    continue;
                }

                $key = strtolower($label);
                $options[$key] = $label;
            }

            return $options !== []
                ? $options
                : [
                    'male' => 'Male',
                    'female' => 'Female',
                    'other' => 'Other',
                ];
        });
    }

    /**
     * @return list<string>
     */
    public static function allowedStorageValues(): array
    {
        $keys = array_keys(self::formSelectOptions());

        // Keep legacy enum value readable on older rows.
        if (! in_array('other', $keys, true)) {
            $keys[] = 'other';
        }

        return $keys;
    }

    public static function labelFor(?string $value): string
    {
        $key = strtolower(trim((string) $value));
        if ($key === '') {
            return '—';
        }

        $options = self::formSelectOptions();

        if (isset($options[$key])) {
            return $options[$key];
        }

        if ($key === 'other') {
            return $options['transgender'] ?? __('Other');
        }

        return ucfirst($key);
    }
}

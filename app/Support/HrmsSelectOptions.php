<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Normalize option maps for searchable {@see resources/views/components/form/reusable-dropdown.blade.php}.
 */
final class HrmsSelectOptions
{
    /**
     * @param  iterable<array-key, mixed>  $map  id => name, or list of ['id' => …, 'name' => …]
     * @return list<array{id: int|string, name: string}>
     */
    public static function list(iterable $map): array
    {
        $out = [];

        foreach ($map as $key => $value) {
            if (is_array($value) && array_key_exists('id', $value) && array_key_exists('name', $value)) {
                $out[] = [
                    'id' => $value['id'],
                    'name' => (string) $value['name'],
                ];

                continue;
            }

            $out[] = [
                'id' => $key,
                'name' => (string) $value,
            ];
        }

        return $out;
    }

    public static function placeholderFor(string $label): string
    {
        $label = trim($label);

        if ($label === '') {
            return __('Select option');
        }

        return __('Select :label', ['label' => $label]);
    }
}

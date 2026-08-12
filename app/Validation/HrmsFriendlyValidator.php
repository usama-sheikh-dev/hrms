<?php

declare(strict_types=1);

namespace App\Validation;

use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

/**
 * Formats nested Livewire / Filament keys (data.*, *Form.*) as plain field labels.
 */
class HrmsFriendlyValidator extends Validator
{
    public function getDisplayableAttribute($attribute)
    {
        $primaryAttribute = $this->getPrimaryAttribute($attribute);

        $expectedAttributes = $attribute != $primaryAttribute
            ? [$attribute, $primaryAttribute]
            : [$attribute];

        foreach ($expectedAttributes as $name) {
            if ($inlineAttribute = $this->getAttributeFromLocalArray($name)) {
                return $inlineAttribute;
            }

            if ($translatedAttribute = $this->getAttributeFromTranslations($name)) {
                return $translatedAttribute;
            }
        }

        if (isset($this->implicitAttributes[$primaryAttribute])) {
            return ($formatter = $this->implicitAttributesFormatter)
                ? $formatter($attribute)
                : $this->friendlyAttributeLabel($attribute);
        }

        return $this->friendlyAttributeLabel($attribute);
    }

    protected function friendlyAttributeLabel(string $attribute): string
    {
        $label = $attribute;

        if (str_contains($label, '.')) {
            $parts = explode('.', $label);
            $root = (string) ($parts[0] ?? '');

            if ($root === 'data' || str_ends_with($root, 'Form') || str_ends_with($root, 'Rows') || $root === 'familyMembers') {
                array_shift($parts);
            }

            $parts = array_values(array_filter(
                $parts,
                static fn ($part): bool => $part !== '*' && ! ctype_digit((string) $part)
            ));

            $label = implode('_', $parts);
        }

        $label = str_replace(['-', '.'], '_', $label);

        return Str::headline($label);
    }
}

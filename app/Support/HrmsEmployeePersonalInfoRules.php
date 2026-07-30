<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class HrmsEmployeePersonalInfoRules
{
    public const FULL_NAME_MAX = 50;

    public const ADDRESS_MAX = 255;

    public const CNIC_PATTERN = '/^\d{5}-\d{7}-\d$/';

    /** Digits-only or dashed: 03127070447 / 0312-7070447 */
    public const PAKISTANI_MOBILE_PATTERN = '/^03\d{2}-?\d{7}$/';

    public const MOBILE_FORMAT_HINT = '03xx-xxxxxxx (11 digits)';

    public const OFFICE_PHONE_FORMAT_HINT = '0xx-xxxxxxx (landline, 10 digits) or 03xx-xxxxxxx (mobile, 11 digits)';

    /**
     * @return list<string|ValidationRule>
     */
    public static function fullNameRules(): array
    {
        return [
            'required',
            'string',
            'max:'.self::FULL_NAME_MAX,
            'regex:/^[a-zA-Z\s]+$/',
        ];
    }

    /**
     * @return list<string|ValidationRule>
     */
    public static function cnicRules(): array
    {
        return [
            'required',
            'string',
            new class implements ValidationRule
            {
                public function validate(string $attribute, mixed $value, Closure $fail): void
                {
                    if (! filled($value)) {
                        return;
                    }

                    $digits = HrmsEmployeePersonalInfoRules::digitsOnly((string) $value);

                    if (! preg_match('/^\d{13}$/', $digits)) {
                        $fail(__('CNIC must be in the format xxxxx-xxxxxxx-x (13 digits).'));
                    }
                }
            },
        ];
    }

    /**
     * Normalize CNIC to xxxxx-xxxxxxx-x.
     */
    public static function normalizeCnic(?string $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        $digits = self::digitsOnly((string) $value);

        if (strlen($digits) > 13) {
            $digits = substr($digits, 0, 13);
        }

        if (preg_match('/^\d{13}$/', $digits)) {
            return substr($digits, 0, 5).'-'.substr($digits, 5, 7).'-'.substr($digits, 12, 1);
        }

        return trim((string) $value);
    }

    /**
     * @return list<string|ValidationRule>
     */
    public static function pakistaniMobileRules(bool $required = true): array
    {
        $rules = [
            'string',
            new class implements ValidationRule
            {
                public function validate(string $attribute, mixed $value, Closure $fail): void
                {
                    if (! filled($value)) {
                        return;
                    }

                    $digits = HrmsEmployeePersonalInfoRules::digitsOnly((string) $value);

                    if (! preg_match('/^03\d{9}$/', $digits)) {
                        $fail(__('Enter a valid Pakistani mobile number (e.g. 0300-1234567).'));
                    }
                }
            },
        ];

        if ($required) {
            return ['required', ...$rules];
        }

        return ['nullable', ...$rules];
    }

    /**
     * Office phone: landline (10 digits) or mobile (11 digits starting with 03).
     *
     * @return list<string|ValidationRule>
     */
    public static function pakistaniOfficePhoneRules(bool $required = false): array
    {
        $rules = [
            'string',
            new class implements ValidationRule
            {
                public function validate(string $attribute, mixed $value, Closure $fail): void
                {
                    if (! filled($value)) {
                        return;
                    }

                    $digits = HrmsEmployeePersonalInfoRules::digitsOnly((string) $value);

                    $isMobile = (bool) preg_match('/^03\d{9}$/', $digits);
                    $isLandline = (bool) preg_match('/^0\d{9}$/', $digits) && ! str_starts_with($digits, '03');

                    if (! $isMobile && ! $isLandline) {
                        $fail(__('Enter a valid Pakistani office number (e.g. 051-1234567 or 0300-1234567).'));
                    }
                }
            },
        ];

        if ($required) {
            return ['required', ...$rules];
        }

        return ['nullable', ...$rules];
    }

    public static function digitsOnly(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?? '';
    }

    /**
     * Normalize mobile to 03xx-xxxxxxx.
     */
    public static function normalizeMobile(?string $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        $digits = self::digitsOnly((string) $value);

        if (preg_match('/^03\d{9}$/', $digits)) {
            return substr($digits, 0, 4).'-'.substr($digits, 4);
        }

        return trim((string) $value);
    }

    /**
     * Normalize office phone: mobile → 03xx-xxxxxxx, landline → 0xx-xxxxxxx (3+7) or 0xxx-xxxxxx when 4-digit area.
     * Common PK landlines use 3-digit area codes (051, 042, 021) → 0xx-xxxxxxx.
     */
    public static function normalizeOfficePhone(?string $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        $digits = self::digitsOnly((string) $value);

        if (preg_match('/^03\d{9}$/', $digits)) {
            return self::normalizeMobile($digits);
        }

        if (preg_match('/^0\d{9}$/', $digits)) {
            // Prefer 3-digit area code display: 051-2142541
            return substr($digits, 0, 3).'-'.substr($digits, 3);
        }

        return trim((string) $value);
    }

    /**
     * Use ValidationRule objects (not bare Closures) — Filament evaluates Closures in
     * ->rules() and cannot resolve Laravel's $attribute / $fail parameters.
     *
     * @return list<string|ValidationRule>
     */
    public static function dateOfBirthRules(): array
    {
        return [
            'required',
            new class implements ValidationRule
            {
                public function validate(string $attribute, mixed $value, Closure $fail): void
                {
                    if (! filled($value)) {
                        return;
                    }

                    $raw = trim((string) $value);
                    $dob = null;

                    try {
                        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
                            $dob = Carbon::createFromFormat('Y-m-d', $raw)->startOfDay();
                        } elseif (preg_match('/^\d{2}-\d{2}-\d{4}$/', $raw)) {
                            $dob = Carbon::createFromFormat('d-m-Y', $raw)->startOfDay();
                        } else {
                            $dob = Carbon::parse($raw)->startOfDay();
                        }
                    } catch (\Throwable) {
                        $fail(__('Date of birth must be a valid date.'));

                        return;
                    }

                    if (! $dob instanceof Carbon) {
                        $fail(__('Date of birth must be a valid date.'));

                        return;
                    }

                    if ($dob->isFuture()) {
                        $fail(__('Date of birth must be a past date.'));

                        return;
                    }

                    if ($dob->age >= 60) {
                        $fail(__('Age must be less than 60 years.'));
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function validationMessages(): array
    {
        return [
            'fullName.regex' => __('Full name may only contain letters and spaces.'),
            'fullName.max' => __('Full name may not be greater than :max characters.'),
            'cnic.regex' => __('CNIC must be in the format xxxxx-xxxxxxx-x (13 digits).'),
            'phone.regex' => __('Mobile number must be a valid Pakistani number (e.g. 0300-1234567).'),
            'emergencyContactNumber.regex' => __('Emergency contact must be a valid Pakistani number (e.g. 0300-1234567).'),
            'officePhone.regex' => __('Office phone must be a valid landline or mobile (e.g. 051-1234567 or 0300-1234567).'),
            'address.max' => __('Residential/postal address may not be greater than :max characters.'),
        ];
    }
}

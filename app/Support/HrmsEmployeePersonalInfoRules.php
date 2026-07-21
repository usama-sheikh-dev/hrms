<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\Carbon;
use Closure;

final class HrmsEmployeePersonalInfoRules
{
    public const FULL_NAME_MAX = 50;

    public const ADDRESS_MAX = 255;

    public const CNIC_PATTERN = '/^\d{5}-\d{7}-\d$/';

    public const PAKISTANI_MOBILE_PATTERN = '/^03\d{2}-\d{7}$/';

    /**
     * @return list<string|Closure>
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
     * @return list<string|Closure>
     */
    public static function cnicRules(): array
    {
        return [
            'required',
            'string',
            'regex:'.self::CNIC_PATTERN,
        ];
    }

    /**
     * @return list<string|Closure>
     */
    public static function pakistaniMobileRules(bool $required = true): array
    {
        $rules = [
            'string',
            'regex:'.self::PAKISTANI_MOBILE_PATTERN,
        ];

        if ($required) {
            return ['required', ...$rules];
        }

        return ['nullable', ...$rules];
    }

    /**
     * @return list<string|Closure>
     */
    public static function dateOfBirthRules(): array
    {
        return [
            'required',
            'date',
            function (string $attribute, mixed $value, Closure $fail): void {
                if (! filled($value)) {
                    return;
                }

                try {
                    $dob = Carbon::parse((string) $value);
                } catch (\Throwable) {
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
            'phone.regex' => __('Mobile number must be in Pakistani format: 03xx-xxxxxxx.'),
            'emergencyContactNumber.regex' => __('Emergency contact number must be in Pakistani format: 03xx-xxxxxxx.'),
            'officePhone.regex' => __('Office phone must be in Pakistani format: 03xx-xxxxxxx.'),
            'address.max' => __('Residential/postal address may not be greater than :max characters.'),
        ];
    }
}

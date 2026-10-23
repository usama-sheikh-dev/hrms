<?php

declare(strict_types=1);

namespace App\Support;

use App\Support\HrmsAdPortalAccess;

final class HrmsEmployeeProfilePdfSections
{
    public const PERSONAL = 'personal';

    public const EMPLOYMENT = 'employment';

    public const POSTING = 'posting';

    public const SERVICE_RECORDS = 'service_records';

    public const EDUCATION = 'education';

    public const TRAINING = 'education_training';

    public const DEPUTATION = 'deputation';

    public const DISCIPLINARY = 'disciplinary';

    public const EXTENSION = 'extension';

    public const DOCUMENTS = 'documents';

    public const DEATH_CASE = 'death_case';

    public const HOUSE_REQUISITION = 'house_requisition';

    public const MEDICAL_REIMBURSEMENT = 'medical_reimbursement';

    /**
     * @return list<array{key: string, label: string, default: bool, locked: bool}>
     */
    public static function catalog(): array
    {
        $sections = [
            ['key' => self::PERSONAL, 'label' => __('Personal Information'), 'default' => true, 'locked' => true],
            ['key' => self::EMPLOYMENT, 'label' => __('Employment Details'), 'default' => true, 'locked' => true],
            ['key' => self::POSTING, 'label' => __('Posting/Transfer Details'), 'default' => false, 'locked' => false],
            ['key' => self::SERVICE_RECORDS, 'label' => __('Service Records'), 'default' => false, 'locked' => false],
            ['key' => self::EDUCATION, 'label' => __('Education'), 'default' => false, 'locked' => false],
            ['key' => self::TRAINING, 'label' => __('Training'), 'default' => false, 'locked' => false],
            ['key' => self::DEPUTATION, 'label' => __('Deputation (Out)'), 'default' => false, 'locked' => false],
            ['key' => self::DISCIPLINARY, 'label' => __('Disciplinary Proceedings'), 'default' => false, 'locked' => false],
            ['key' => self::EXTENSION, 'label' => __('Extension'), 'default' => false, 'locked' => false],
            ['key' => self::DOCUMENTS, 'label' => __('Documents'), 'default' => false, 'locked' => false],
            ['key' => self::DEATH_CASE, 'label' => __('Death Case'), 'default' => false, 'locked' => false],
        ];

        if (HrmsAdPortalAccess::canManageHouseRequisition()) {
            $sections[] = [
                'key' => self::HOUSE_REQUISITION,
                'label' => __('House Requisition'),
                'default' => false,
                'locked' => false,
            ];
        }

        if (HrmsAdPortalAccess::canManageMedicalReimbursement()) {
            $sections[] = [
                'key' => self::MEDICAL_REIMBURSEMENT,
                'label' => __('Medical Reimbursement'),
                'default' => false,
                'locked' => false,
            ];
        }

        return $sections;
    }

    /**
     * @return list<string>
     */
    public static function requiredKeys(): array
    {
        return [
            self::PERSONAL,
            self::EMPLOYMENT,
        ];
    }

    /**
     * Optional (non-locked) section keys currently available in {@see catalog()}.
     *
     * @return list<string>
     */
    public static function optionalKeys(): array
    {
        $required = array_fill_keys(self::requiredKeys(), true);

        return collect(self::catalog())
            ->pluck('key')
            ->map(static fn (mixed $key): string => (string) $key)
            ->filter(static fn (string $key): bool => $key !== '' && ! isset($required[$key]))
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    public static function defaultKeys(): array
    {
        return collect(self::catalog())
            ->filter(fn (array $section): bool => (bool) ($section['default'] ?? false))
            ->pluck('key')
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    public static function allowedKeys(): array
    {
        return collect(self::catalog())->pluck('key')->values()->all();
    }

    /**
     * @param  list<string|int|mixed>  $selected
     * @return list<string>
     */
    public static function sanitize(array $selected): array
    {
        $allowed = self::allowedKeys();

        $keys = array_values(array_unique(array_filter(
            array_map(static fn (mixed $key): string => is_string($key) ? $key : '', $selected),
            static fn (string $key): bool => $key !== '' && in_array($key, $allowed, true),
        )));

        return array_values(array_unique([
            ...self::requiredKeys(),
            ...$keys,
        ]));
    }
}

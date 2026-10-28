<?php

declare(strict_types=1);

namespace App\Support;

use App\Filament\Resources\HrmsEmployees\Schemas\HrmsEmployeeForm;
use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeType;
use App\Models\User;

/**
 * Single source for More-picker cards and dedicated module pages.
 */
final class HrmsEmployeeModuleCatalog
{
    /** Dedicated print/download page only (not in More / Edit / View accordions). */
    public const HOSPITAL_REGISTRATION = 'hospital_registration';

    /**
     * @return list<array{
     *     key: string,
     *     title: string,
     *     description: string,
     *     icon: string,
     *     iconClass: string
     * }>
     */
    public static function definitions(): array
    {
        return [
            [
                'key' => 'education',
                'title' => __('Education'),
                'description' => __('Highest qualification, degree, specialization, and courses.'),
                'icon' => 'ri-book-open-line',
                'iconClass' => 'text-indigo-600 bg-indigo-50',
            ],
            [
                'key' => 'documents',
                'title' => __('Documents'),
                'description' => __('Upload and manage employee documents.'),
                'icon' => 'ri-folder-user-line',
                'iconClass' => 'text-orange-600 bg-orange-50',
            ],
            [
                'key' => 'education_training',
                'title' => __('Training'),
                'description' => __('Add local or foreign training records.'),
                'icon' => 'ri-graduation-cap-line',
                'iconClass' => 'text-teal-600 bg-teal-50',
            ],
            [
                'key' => 'service_records',
                'title' => __('Service Records'),
                'description' => __('Add past and current posting / service history rows.'),
                'icon' => 'ri-file-list-3-line',
                'iconClass' => 'text-sky-600 bg-sky-50',
            ],
            [
                'key' => 'posting',
                'title' => __('Posting/Transfer Details'),
                'description' => __('Assign place of posting, designation, section, and charge details.'),
                'icon' => 'ri-building-line',
                'iconClass' => 'text-emerald-600 bg-emerald-50',
            ],
            [
                'key' => 'deputation',
                'title' => __('Deputation (Out)'),
                'description' => __('Record deputation periods and extensions.'),
                'icon' => 'ri-exchange-line',
                'iconClass' => 'text-violet-600 bg-violet-50',
            ],
            [
                'key' => 'extension',
                'title' => __('Extension'),
                'description' => __('Extend deputation, contract, or short-term appointment.'),
                'icon' => 'ri-calendar-schedule-line',
                'iconClass' => 'text-cyan-600 bg-cyan-50',
            ],
            [
                'key' => 'disciplinary',
                'title' => __('Disciplinary Proceedings'),
                'description' => __('Record major/minor penalties, date, and authority.'),
                'icon' => 'ri-error-warning-line',
                'iconClass' => 'text-amber-600 bg-amber-50',
            ],
            [
                'key' => 'medical_reimbursement',
                'title' => __('Medical Reimbursement'),
                'description' => __('Record medical reimbursement claims.'),
                'icon' => 'ri-hospital-line',
                'iconClass' => 'text-pink-600 bg-pink-50',
            ],
            [
                'key' => 'house_requisition',
                'title' => __('House Requisition'),
                'description' => __('Record govt-owned or hired accommodation requisition.'),
                'icon' => 'ri-home-4-line',
                'iconClass' => 'text-rose-600 bg-rose-50',
            ],
            [
                'key' => 'death_case',
                'title' => __('Death Case'),
                'description' => __('Record death case details for the employee.'),
                'icon' => 'ri-heart-pulse-line',
                'iconClass' => 'text-slate-600 bg-slate-100',
            ],
            [
                'key' => 'charges',
                'title' => __('Charges'),
                'description' => __('Record additional, current, acting, or look-after charges.'),
                'icon' => 'ri-file-list-2-line',
                'iconClass' => 'text-indigo-600 bg-indigo-50',
            ],
            [
                'key' => 'promotion',
                'title' => __('Promotion'),
                'description' => __('Promote designation with history; ends posting, charges, and extension.'),
                'icon' => 'ri-arrow-up-circle-line',
                'iconClass' => 'text-blue-600 bg-blue-50',
            ],
            [
                'key' => 'time_scale',
                'title' => __('Time Scale'),
                'description' => __('Grant next higher BPS for pay while keeping the same designation and seat.'),
                'icon' => 'ri-funds-line',
                'iconClass' => 'text-amber-600 bg-amber-50',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_values(array_map(
            static fn (array $def): string => $def['key'],
            self::definitions(),
        ));
    }

    public static function isValidKey(string $module): bool
    {
        return in_array($module, self::keys(), true);
    }

    /**
     * Modules that may be opened as dedicated pages (includes hospital print form).
     */
    public static function isRoutableModule(string $module): bool
    {
        return self::isValidKey($module) || $module === self::HOSPITAL_REGISTRATION;
    }

    public static function isHospitalRegistration(string $module): bool
    {
        return $module === self::HOSPITAL_REGISTRATION;
    }

    /**
     * @return array{key: string, title: string, description: string, icon: string, iconClass: string}|null
     */
    public static function definition(string $module): ?array
    {
        if ($module === self::HOSPITAL_REGISTRATION) {
            return [
                'key' => self::HOSPITAL_REGISTRATION,
                'title' => __('Hospital Registration Form'),
                'description' => __('Generate and print the family hospital registration form from employee records.'),
                'icon' => 'ri-hospital-line',
                'iconClass' => 'text-red-600 bg-red-50',
            ];
        }

        foreach (self::definitions() as $def) {
            if ($def['key'] === $module) {
                return $def;
            }
        }

        return null;
    }

    public static function title(string $module): string
    {
        return (string) (self::definition($module)['title'] ?? $module);
    }

    public static function isAvailable(string $module, ?HrmsEmployee $employee): bool
    {
        $typeId = $employee?->employeeTypeId;
        $isRegularOrDeputation = self::isRegularOrDeputationEmploymentType($typeId);

        if ($module === self::HOSPITAL_REGISTRATION) {
            return HrmsAdPortalAccess::canAccessHospitalRegistrationForm()
                && $isRegularOrDeputation;
        }

        if (! self::isValidKey($module)) {
            return false;
        }

        return match ($module) {
            // §6: Deputation (Out) — Admin / Director / AD-I only (Regular employees).
            'deputation' => HrmsAdPortalAccess::canAccessDeputation()
                && HrmsEmployeeForm::isRegularEmploymentType($typeId),
            'extension' => HrmsEmployeeForm::isExtensionEligibleEmploymentType($typeId),
            'charges',
            'disciplinary',
            'death_case' => $isRegularOrDeputation,
            'promotion' => $isRegularOrDeputation
                && ($employee?->isCurrentlyActive() ?? false)
                && ! self::employeeHasDeathCase($employee),
            'time_scale' => $isRegularOrDeputation
                && ($employee?->isCurrentlyActive() ?? false)
                && ! self::employeeHasDeathCase($employee)
                && filled($employee?->designationId),
            // §6: House / Medical — AD-II (PSDP / Short Term) + Admin/Director (Regular/Deputation + AD-II types).
            'house_requisition' => HrmsAdPortalAccess::canViewHouseRequisition()
                && self::isHouseMedicalEmploymentTypeEligible($typeId),
            'medical_reimbursement' => HrmsAdPortalAccess::canViewMedicalReimbursement()
                && self::isHouseMedicalEmploymentTypeEligible($typeId),
            default => true,
        };
    }

    /**
     * Modules limited to Regular and Deputation employees (More hub, list actions, module pages).
     */
    public static function isRegularOrDeputationEmploymentType(mixed $employeeTypeId): bool
    {
        return HrmsEmployeeForm::isRegularEmploymentType($employeeTypeId)
            || HrmsEmployeeForm::isDeputationEmploymentType($employeeTypeId);
    }

    /**
     * Employment types that may carry House Requisition / Medical Reimbursement.
     *
     * - ESS: any type (own-record access is gated elsewhere)
     * - AD portals: only their managed employment types (AD-II → PSDP / Short Term)
     * - Admin / Director: Regular, Deputation, and AD-II workforce types
     */
    public static function isHouseMedicalEmploymentTypeEligible(mixed $employeeTypeId, ?User $user = null): bool
    {
        $user = $user ?? auth()->user();

        if (Hrms::isEssOnlyUser($user)) {
            return true;
        }

        $managed = HrmsAdPortalAccess::managedEmploymentTypeCodes($user);
        if ($managed !== null) {
            return HrmsAdPortalAccess::canManageEmployeeTypeId($employeeTypeId, $user);
        }

        return self::isRegularOrDeputationEmploymentType($employeeTypeId)
            || self::isAdIiOwnedEmploymentType($employeeTypeId);
    }

    /**
     * Contract PSDP / Short Term (+ legacy codes) — AD-II House / Medical workforce.
     */
    public static function isAdIiOwnedEmploymentType(mixed $employeeTypeId): bool
    {
        if (! filled($employeeTypeId)) {
            return false;
        }

        $code = HrmsEmployeeType::query()->whereKey((int) $employeeTypeId)->value('code');
        $code = HrmsEmployeeTypeCatalog::canonicalizeCode(is_string($code) ? $code : null) ?? $code;

        return filled($code)
            && in_array((string) $code, HrmsAdPortalAccess::AD_II_EMPLOYMENT_TYPE_CODES, true);
    }

    private static function employeeHasDeathCase(?HrmsEmployee $employee): bool
    {
        if (! $employee) {
            return false;
        }

        if ($employee->relationLoaded('deathCases')) {
            return $employee->deathCases->isNotEmpty();
        }

        return $employee->deathCases()->exists();
    }

    /**
     * Modules shown in the More picker / navigation for this employee.
     *
     * @return list<array{
     *     key: string,
     *     title: string,
     *     description: string,
     *     icon: string,
     *     iconClass: string,
     *     available: bool
     * }>
     */
    public static function forEmployee(?HrmsEmployee $employee): array
    {
        $items = [];

        foreach (self::definitions() as $def) {
            $available = self::isAvailable($def['key'], $employee);
            // Hide permission / type-gated modules entirely when unavailable (incl. Deputation for AD-II).
            if (! $available && in_array($def['key'], [
                'deputation',
                'house_requisition',
                'medical_reimbursement',
                'disciplinary',
                'death_case',
                'promotion',
                'time_scale',
            ], true)) {
                continue;
            }

            $items[] = array_merge($def, ['available' => $available]);
        }

        return $items;
    }

    /**
     * Card hub for list “More” — available modules with module-page URLs (Sanctioned Strengths style).
     *
     * @return list<array{
     *     key: string,
     *     title: string,
     *     description: string,
     *     icon: string,
     *     variant: string,
     *     url: string
     * }>
     */
    public static function actionCardsForEmployee(HrmsEmployee $employee): array
    {
        $variants = ['analytics', 'attendance', 'late', 'absent', 'checkout', 'leave'];
        $cards = [];
        $index = 0;

        foreach (self::forEmployee($employee) as $item) {
            if (! ($item['available'] ?? false)) {
                continue;
            }

            $key = (string) ($item['key'] ?? '');
            if ($key === '') {
                continue;
            }

            $cards[] = [
                'key' => $key,
                'title' => (string) ($item['title'] ?? $key),
                'description' => (string) ($item['description'] ?? ''),
                'icon' => (string) ($item['icon'] ?? 'ri-file-list-line'),
                'variant' => $variants[$index % count($variants)],
                'url' => \App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource::getUrl('module', [
                    'record' => $employee,
                    'module' => $key,
                ]),
            ];
            $index++;
        }

        return $cards;
    }

    /**
     * Compact module list for Edit accordion (no descriptions).
     *
     * @return list<array{key: string, title: string, icon: string}>
     */
    public static function accordionModulesForEmployee(?HrmsEmployee $employee): array
    {
        $modules = [];

        foreach (self::forEmployee($employee) as $item) {
            if (! ($item['available'] ?? false)) {
                continue;
            }

            $modules[] = [
                'key' => $item['key'],
                'title' => $item['title'],
                'icon' => $item['icon'],
            ];
        }

        return $modules;
    }

    /**
     * Module keys that exist as Edit Employee accordion panels.
     */
    public static function isEditAccordionModule(string $moduleKey): bool
    {
        return self::isValidKey($moduleKey);
    }

    /**
     * Map a More/module key to the View Employee accordion step-key (or null if none).
     */
    public static function viewSectionKey(string $moduleKey): ?string
    {
        $moduleKey = trim($moduleKey);
        if ($moduleKey === '' || $moduleKey === self::HOSPITAL_REGISTRATION) {
            return null;
        }

        return match ($moduleKey) {
            'education_training' => 'training',
            'training' => 'training',
            default => self::isValidKey($moduleKey) ? $moduleKey : null,
        };
    }

    /**
     * Normalize ?module= / ?section= from a request into an Edit accordion module key.
     */
    public static function editModuleKeyFromQuery(?string $raw): ?string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }

        // Allow View's training key when deep-linking into Edit.
        if ($raw === 'training') {
            $raw = 'education_training';
        }

        return self::isEditAccordionModule($raw) ? $raw : null;
    }

    /**
     * Append ?module= for View/Edit deep-links from a dedicated module page.
     */
    public static function urlWithModule(string $url, string $moduleKey): string
    {
        $moduleKey = trim($moduleKey);
        if ($moduleKey === '' || $url === '') {
            return $url;
        }

        $sep = str_contains($url, '?') ? '&' : '?';

        return $url.$sep.'module='.rawurlencode($moduleKey);
    }

    /**
     * Org-wide Employee Records hub — modules that list employees who already have data.
     *
     * @return list<string>
     */
    public static function orgWideActionKeys(): array
    {
        return [
            'posting',
            'deputation',
            'disciplinary',
            'medical_reimbursement',
            'house_requisition',
            'death_case',
            'charges',
        ];
    }

    public static function isOrgWideActionKey(string $module): bool
    {
        return in_array($module, self::orgWideActionKeys(), true);
    }

    /**
     * Eloquent relation name on {@see HrmsEmployee} used for whereHas scoping.
     */
    public static function orgWideRelation(string $module): ?string
    {
        return match ($module) {
            'posting' => 'postings',
            'deputation' => 'deputationOuts',
            'disciplinary' => 'disciplinaryActions',
            'medical_reimbursement' => 'medicalReimbursements',
            'house_requisition' => 'houseRequisitions',
            'death_case' => 'deathCases',
            'charges' => 'charges',
            default => null,
        };
    }

    /**
     * Whether the current user may see this card on the org-wide hub (no single employee yet).
     */
    public static function isOrgWideAvailable(string $module): bool
    {
        if (! self::isOrgWideActionKey($module)) {
            return false;
        }

        // Org-wide hubs are not employee-scoped; employment-type limits apply per employee later.
        return match ($module) {
            'deputation' => HrmsAdPortalAccess::canAccessDeputation(),
            'house_requisition' => HrmsAdPortalAccess::canViewHouseRequisition(),
            'medical_reimbursement' => HrmsAdPortalAccess::canViewMedicalReimbursement(),
            default => true,
        };
    }

    /**
     * Card hub for Employee Records — org-wide module lists (Sanctioned Strengths / More style).
     *
     * @return list<array{
     *     key: string,
     *     title: string,
     *     description: string,
     *     icon: string,
     *     variant: string,
     *     url: string
     * }>
     */
    public static function orgWideActionCards(): array
    {
        $variants = ['analytics', 'attendance', 'late', 'absent', 'checkout', 'leave'];
        $cards = [];
        $index = 0;

        foreach (self::orgWideActionKeys() as $key) {
            if (! self::isOrgWideAvailable($key)) {
                continue;
            }

            $def = self::definition($key);
            if ($def === null) {
                continue;
            }

            $cards[] = [
                'key' => $key,
                'title' => (string) ($def['title'] ?? $key),
                'description' => (string) ($def['description'] ?? ''),
                'icon' => (string) ($def['icon'] ?? 'ri-file-list-line'),
                'variant' => $variants[$index % count($variants)],
                'url' => \App\Filament\Pages\HrmsEmployeeRecordsModule::getUrl(['module' => $key]),
            ];
            $index++;
        }

        return $cards;
    }
}

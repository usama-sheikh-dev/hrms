<?php

declare(strict_types=1);

namespace App\Support;

final class HrmsNavttcRoleLevels
{
    public const ROLE_CHAIRMAN = 'role-1';

    public const ROLE_EXECUTIVE_DIRECTOR = 'role-2';

    public const ROLE_DIRECTOR_GENERAL = 'role-3';

    public const ROLE_DIRECTOR = 'role-4';

    public const ROLE_DEPUTY_DIRECTOR = 'role-5';

    public const ROLE_ASSISTANT_DIRECTOR = 'role-6';

    public const ROLE_ASSISTANT = 'role-7';

    public const ROLE_EMPLOYEE = 'role-8';

    /** @var list<string> */
    public const HQ_HIERARCHY_CODES = [
        self::ROLE_CHAIRMAN,
        self::ROLE_EXECUTIVE_DIRECTOR,
        self::ROLE_DIRECTOR_GENERAL,
        self::ROLE_DIRECTOR,
        self::ROLE_DEPUTY_DIRECTOR,
        self::ROLE_ASSISTANT_DIRECTOR,
        self::ROLE_ASSISTANT,
    ];

    /**
     * @return array<string, array{order: int, title: string, bps: int, category: string}>
     */
    public static function all(): array
    {
        return [
            self::ROLE_CHAIRMAN => ['order' => 1, 'title' => 'Chairman', 'bps' => 22, 'category' => 'Executive'],
            self::ROLE_EXECUTIVE_DIRECTOR => ['order' => 2, 'title' => 'Executive Director', 'bps' => 22, 'category' => 'Executive'],
            self::ROLE_DIRECTOR_GENERAL => ['order' => 3, 'title' => 'Director General', 'bps' => 20, 'category' => 'Executive'],
            self::ROLE_DIRECTOR => ['order' => 4, 'title' => 'Director', 'bps' => 19, 'category' => 'Upper Management'],
            self::ROLE_DEPUTY_DIRECTOR => ['order' => 5, 'title' => 'Deputy Director', 'bps' => 18, 'category' => 'Upper Management'],
            self::ROLE_ASSISTANT_DIRECTOR => ['order' => 6, 'title' => 'Assistant Director', 'bps' => 17, 'category' => 'Middle Management'],
            self::ROLE_ASSISTANT => ['order' => 7, 'title' => 'Assistant', 'bps' => 15, 'category' => 'Supervisory'],
            self::ROLE_EMPLOYEE => ['order' => 8, 'title' => 'Employee', 'bps' => 15, 'category' => 'Employee'],
        ];
    }

    public static function isHqHierarchy(?string $code): bool
    {
        return $code !== null && in_array($code, self::HQ_HIERARCHY_CODES, true);
    }

    /**
     * @return array{order: int, title: string, bps: int, category: string}|null
     */
    public static function get(?string $code): ?array
    {
        if (! $code) {
            return null;
        }

        return self::all()[$code] ?? null;
    }

    /**
     * One role level above (lower order number). Null when already at the top.
     */
    public static function parentRoleCode(?string $code): ?string
    {
        $role = self::get($code);
        if (! $role || $role['order'] <= 1) {
            return null;
        }

        $targetOrder = $role['order'] - 1;
        foreach (self::all() as $candidate => $meta) {
            if ($meta['order'] === $targetOrder) {
                return $candidate;
            }
        }

        return null;
    }

    public static function label(?string $code, bool $includeOrderPrefix = true, bool $includeBps = true): string
    {
        $role = self::get($code);
        if (! $role) {
            return 'Role';
        }

        if ($includeOrderPrefix) {
            $bpsSuffix = $includeBps ? sprintf(' (BPS %d)', $role['bps']) : '';

            return sprintf('Role %d · %s%s', $role['order'], $role['title'], $bpsSuffix);
        }

        if ($includeBps) {
            return sprintf('%s (BPS %d)', $role['title'], $role['bps']);
        }

        return $role['title'];
    }

    /**
     * @return array<string, string>
     */
    public static function selectOptions(bool $includeOrderPrefix = true, bool $includeBps = true): array
    {
        $options = [];
        foreach (array_keys(self::all()) as $code) {
            $options[$code] = self::label($code, $includeOrderPrefix, $includeBps);
        }

        return $options;
    }

    /**
     * Employee create/edit — organogram AD posts use Assistant Director (role-6), not Assistant (role-7).
     *
     * @return array<string, string>
     */
    public static function employeeFormSelectOptions(bool $includeOrderPrefix = true, bool $includeBps = true): array
    {
        $options = self::selectOptions($includeOrderPrefix, $includeBps);
        unset($options[self::ROLE_ASSISTANT]);

        return $options;
    }

    public static function normalizeEmployeeFormRole(?string $code): ?string
    {
        if ($code === self::ROLE_ASSISTANT) {
            return self::ROLE_ASSISTANT_DIRECTOR;
        }

        return $code;
    }

    /**
     * UI label for designation filters/lists — organogram AD posts must not show as plain "Assistant".
     */
    public static function designationDisplayName(
        \App\Models\HrmsDesignation $designation,
        ?\App\Models\HrmsEmployee $employee = null,
        bool $activeEmployeesIncludeAdPosts = false,
    ): string {
        $name = trim((string) $designation->name);

        if (preg_match('/assistant\s+director/i', $name)) {
            return $name;
        }

        $roleCode = filled($designation->roleLevelCode)
            ? (string) $designation->roleLevelCode
            : HrmsDesignationPlacement::inferRoleCodeFromName($name);

        if ($roleCode === self::ROLE_ASSISTANT_DIRECTOR) {
            return self::get(self::ROLE_ASSISTANT_DIRECTOR)['title'];
        }

        if (filled($designation->orgSubSection2Id) && strcasecmp($name, 'Assistant') === 0) {
            return self::get(self::ROLE_ASSISTANT_DIRECTOR)['title'];
        }

        if ($employee !== null) {
            if (
                $employee->roleLevelCode === self::ROLE_ASSISTANT_DIRECTOR
                || filled($employee->orgSubSection2Id)
            ) {
                if (strcasecmp($name, 'Assistant') === 0) {
                    return self::get(self::ROLE_ASSISTANT_DIRECTOR)['title'];
                }
            }
        }

        if ($activeEmployeesIncludeAdPosts && strcasecmp($name, 'Assistant') === 0) {
            return self::get(self::ROLE_ASSISTANT_DIRECTOR)['title'];
        }

        return $name;
    }

    /**
     * Generic "Assistant" (BPS 15) is too ambiguous in organogram filters — use specific titles instead.
     */
    public static function excludeFromDesignationFilter(string $designationName): bool
    {
        return strcasecmp(trim($designationName), 'Assistant') === 0;
    }

    public static function parseBpsFromLevel(?string $level): ?int
    {
        if (! filled($level)) {
            return null;
        }
        if (preg_match('/bps[\s\-–—]*(\d+)/i', $level, $m)) {
            return (int) $m[1];
        }
        if (preg_match('/^\d+$/', trim($level))) {
            return (int) trim($level);
        }

        return null;
    }

    public static function designationTitleMatchesRole(string $title, string $roleCode): bool
    {
        $t = strtolower(trim($title));

        return match ($roleCode) {
            self::ROLE_CHAIRMAN => (bool) preg_match('/chairman/', $t),
            self::ROLE_EXECUTIVE_DIRECTOR => (bool) preg_match('/executive director/', $t)
                && ! preg_match('/general|deputy|assistant/', $t),
            self::ROLE_DIRECTOR_GENERAL => (bool) preg_match('/director general|\bdg\b/', $t)
                && ! preg_match('/deputy|assistant|executive/', $t),
            self::ROLE_DIRECTOR => (bool) preg_match('/^director\b|\bdirector\s*\(/', $t)
                && ! preg_match('/general|deputy|assistant|executive/', $t),
            self::ROLE_DEPUTY_DIRECTOR => (bool) preg_match('/deputy director|dy\.?\s*director/', $t)
                || (preg_match('/\bdd\b/', $t) && ! preg_match('/assistant/', $t)),
            self::ROLE_ASSISTANT_DIRECTOR => (bool) preg_match('/assistant director/', $t)
                || (bool) preg_match('/\bad\b/', $t),
            self::ROLE_ASSISTANT => ($t === 'assistant' || str_starts_with($t, 'assistant'))
                && ! preg_match('/director|general|deputy|executive/', $t),
            self::ROLE_EMPLOYEE => true,
            default => true,
        };
    }
}

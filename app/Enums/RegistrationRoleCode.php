<?php

namespace App\Enums;

/**
 * Institute Registration system role codes (matches sys_roles.roleCode).
 * Single source of truth for role codes to avoid typos and drift.
 */
enum RegistrationRoleCode: string
{
    case INST_REG_ADMIN = 'INST_REG_ADMIN';
    case INST_REG_SUPER_ADMIN = 'INST_REG_SUPER_ADMIN';
    case INST_REG_QAB_MGR = 'INST_REG_QAB_MGR';
    case INST_REG_INST_USER = 'INST_REG_INST_USER';
    case INST_REG_CONVENOR = 'INST_REG_CONVENOR';
    case INST_REG_ASSESSOR = 'INST_REG_ASSESSOR';
    case INST_REG_COMMITTEE = 'INST_REG_COMMITTEE';

    /**
     * Resolve enum from role code string (e.g. from DB or getUserRole()).
     */
    public static function tryFromRoleCode(string $roleCode): ?self
    {
        return self::tryFrom($roleCode);
    }

    /** Admin-type roles that always see NVQS dashboard */
    public function isAdminType(): bool
    {
        return match ($this) {
            self::INST_REG_ADMIN, self::INST_REG_SUPER_ADMIN, self::INST_REG_QAB_MGR => true,
            default => false,
        };
    }

    /** Institute user (sees NVQS only when approved) */
    public function isInstituteUser(): bool
    {
        return $this === self::INST_REG_INST_USER;
    }

    /**
     * Whether this role should see the NVQS dashboard.
     * For institute user, pass approval status; for others it is ignored.
     */
    public function shouldShowNvqfDashboard(bool $isApproved = false): bool
    {
        return match ($this) {
            self::INST_REG_ADMIN, self::INST_REG_SUPER_ADMIN, self::INST_REG_QAB_MGR => true,
            self::INST_REG_INST_USER => $isApproved,
            self::INST_REG_CONVENOR, self::INST_REG_ASSESSOR, self::INST_REG_COMMITTEE => false,
        };
    }

    /**
     * Resolve from role code string and compute NVQS dashboard visibility.
     * Use this in the Dashboard page so views never see role codes.
     */
    public static function showNvqfDashboardFor(string $roleCode, bool $isApproved): bool
    {
        $role = self::tryFrom($roleCode);
        return $role?->shouldShowNvqfDashboard($isApproved) ?? false;
    }
}

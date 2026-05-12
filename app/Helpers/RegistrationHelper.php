<?php

namespace App\Helpers;

use App\Models\InstituteUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class RegistrationHelper
{
    /**
     * Get the current user's instituteUserId
     */
    public static function getInstituteUserId(): ?int
    {
        $loginId = Auth::id();
        if (! $loginId) {
            return null;
        }

        if (! Schema::hasTable('tbl_institute_users')) {
            return null;
        }

        $instituteUser = InstituteUser::where('uid', $loginId)->first();

        return $instituteUser?->instituteUserId;
    }

    /**
     * Get the InstituteUser model for current user
     */
    public static function getCurrentInstituteUser(): ?InstituteUser
    {
        $loginId = Auth::id();
        if (! $loginId) {
            return null;
        }

        if (! Schema::hasTable('tbl_institute_users')) {
            return null;
        }

        return InstituteUser::where('uid', $loginId)->first();
    }

    /**
     * Get the InstituteUser model for a specific loginId
     */
    public static function getInstituteUserByLoginId(int $loginId): ?InstituteUser
    {
        if (! Schema::hasTable('tbl_institute_users')) {
            return null;
        }

        return InstituteUser::where('uid', $loginId)->first();
    }

    /**
     * Get the instituteUserId for a specific loginId
     */
    public static function getInstituteUserIdByLoginId(int $loginId): ?int
    {
        $instituteUser = self::getInstituteUserByLoginId($loginId);

        return $instituteUser?->instituteUserId;
    }

    /**
     * Get the login ID (uid) for a specific instituteUserId
     */
    public static function getLoginIdByInstituteUserId(int $instituteUserId): ?int
    {
        if (! Schema::hasTable('tbl_institute_users')) {
            return null;
        }

        $instituteUser = InstituteUser::where('instituteUserId', $instituteUserId)->first();

        return $instituteUser ? (int) $instituteUser->uid : null;
    }
}

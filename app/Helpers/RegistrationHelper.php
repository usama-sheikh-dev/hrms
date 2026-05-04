<?php

namespace App\Helpers;

use App\Models\InstituteUser;
use Illuminate\Support\Facades\Auth;

class RegistrationHelper
{
    /**
     * Get the current user's instituteUserId
     * 
     * @return int|null
     */
    public static function getInstituteUserId(): ?int
    {
        $loginId = Auth::id();
        if (!$loginId) {
            return null;
        }
        
        $instituteUser = InstituteUser::where('uid', $loginId)->first();
        return $instituteUser?->instituteUserId;
    }
    
    /**
     * Get the InstituteUser model for current user
     * 
     * @return InstituteUser|null
     */
    public static function getCurrentInstituteUser(): ?InstituteUser
    {
        $loginId = Auth::id();
        if (!$loginId) {
            return null;
        }
        
        return InstituteUser::where('uid', $loginId)->first();
    }
    
    /**
     * Get the InstituteUser model for a specific loginId
     * 
     * @param int $loginId
     * @return InstituteUser|null
     */
    public static function getInstituteUserByLoginId(int $loginId): ?InstituteUser
    {
        return InstituteUser::where('uid', $loginId)->first();
    }
    
    /**
     * Get the instituteUserId for a specific loginId
     * 
     * @param int $loginId
     * @return int|null
     */
    public static function getInstituteUserIdByLoginId(int $loginId): ?int
    {
        $instituteUser = self::getInstituteUserByLoginId($loginId);
        return $instituteUser?->instituteUserId;
    }

    /**
     * Get the login ID (uid) for a specific instituteUserId
     *
     * @param int $instituteUserId
     * @return int|null
     */
    public static function getLoginIdByInstituteUserId(int $instituteUserId): ?int
    {
        $instituteUser = InstituteUser::where('instituteUserId', $instituteUserId)->first();
        return $instituteUser ? (int) $instituteUser->uid : null;
    }
}

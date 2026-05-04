<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailLog extends Model
{
    protected $table = 'tbl_email_logs';

    protected $fillable = [
        'userId', // Foreign key to login.loginId
        'instituteId', // Foreign key to reg_facilities_compliance.id or tbl_institute.instituteId
        'recipientEmail',
        'recipientName',
        'subject',
        'body',
        'emailType',
        'status',
        'errorMessage',
        'isBulk',
        'sentBy', // Foreign key to login.loginId
        'sentAt',
    ];

    protected $casts = [
        'userId' => 'integer',
        'instituteId' => 'integer',
        'isBulk' => 'boolean',
        'sentAt' => 'datetime',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    /**
     * Custom timestamp column names (camelCase instead of snake_case).
     */
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    /**
     * Get the recipient user (login)
     * Note: Uses 'userId' (camelCase) - maps to login.loginId
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'userId', 'loginId');
    }

    /**
     * Get the institute
     * Note: Uses 'instituteId' (camelCase)
     */
    public function institute(): BelongsTo
    {
        return $this->belongsTo(RegFacilitiesCompliance::class, 'instituteId', 'facilitieComplianceId');
    }

    /**
     * Get the admin user who sent the email
     * Note: Uses 'sentBy' (camelCase) - maps to login.loginId
     */
    public function sentBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sentBy', 'loginId');
    }

    /**
     * Scope to get sent emails
     */
    public function scopeSent($query)
    {
        return $query->where('status', 'sent');
    }

    /**
     * Scope to get failed emails
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    /**
     * Scope to get pending emails
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope to get reminder emails
     * Note: Uses 'emailType' (camelCase)
     */
    public function scopeReminders($query)
    {
        return $query->where('emailType', 'reminder');
    }

    /**
     * Scope to get custom emails
     * Note: Uses 'emailType' (camelCase)
     */
    public function scopeCustom($query)
    {
        return $query->where('emailType', 'custom');
    }
}

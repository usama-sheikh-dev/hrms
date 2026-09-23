<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsPeriodExpiryNotificationLog extends Model
{
    protected $table = 'hrms_period_expiry_notification_logs';

    protected $fillable = [
        'employeeId',
        'endDate',
        'milestoneDays',
        'periodKind',
        'audience',
        'sentAt',
    ];

    protected function casts(): array
    {
        return [
            'employeeId' => 'integer',
            'endDate' => 'date',
            'milestoneDays' => 'integer',
            'sentAt' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employeeId');
    }
}

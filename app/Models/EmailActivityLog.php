<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class EmailActivityLog extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'queue_job_uuid',
        'email_type',
        'subject',
        'from_address',
        'from_name',
        'to_address',
        'recipients_json',
        'status',
        'queued_at',
        'sent_at',
        'failed_at',
        'error_message',
        'mailable_class',
        'job_class',
        'related_type',
        'related_id',
        'institute_id',
    ];

    protected function casts(): array
    {
        return [
            'recipients_json' => 'array',
            'institute_id' => 'integer',
            'queued_at' => 'datetime',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    public function related(): MorphTo
    {
        return $this->morphTo();
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class, 'institute_id', 'instituteId');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsEmployeeDocument extends Model
{
    protected $table = 'hrms_employee_documents';

    protected $fillable = [
        'employee_id',
        'document_type',
        'file_name',
        'file_path',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'employee_id' => 'integer',
            'uploaded_by' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmsEmployee::class, 'employee_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by', 'loginId');
    }
}

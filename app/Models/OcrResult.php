<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OcrResult extends Model
{
    use HasFactory;

    protected $table = 'tbl_ocr_results';

    /**
     * The primary key for the model.
     *
     * @var string
     */
    protected $primaryKey = 'ocrResultId';

    protected $fillable = [
        'instituteUserId', // Foreign key to tbl_institute_users.instituteUserId
        'filePath',
        'documentType',
        'rawText',
        'extractedFields',
        'confidenceScores',
        'processingStatus',
        'errorMessage',
    ];

    protected $casts = [
        'instituteUserId' => 'integer',
        'extractedFields' => 'array',
        'confidenceScores' => 'array',
        'createdAt' => 'datetime',
        'updatedAt' => 'datetime',
    ];

    /**
     * Custom timestamp column names (camelCase instead of snake_case).
     */
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    /**
     * Get the institute user that owns this OCR result.
     * Note: Uses 'instituteUserId' (camelCase) - maps to tbl_institute_users.instituteUserId
     */
    public function instituteUser(): BelongsTo
    {
        return $this->belongsTo(InstituteUser::class, 'instituteUserId', 'instituteUserId');
    }

    /**
     * Check if OCR processing is completed.
     */
    public function isCompleted(): bool
    {
        return $this->processingStatus === 'completed';
    }

    /**
     * Check if OCR processing failed.
     */
    public function isFailed(): bool
    {
        return $this->processingStatus === 'failed';
    }

    /**
     * Check if OCR processing is in progress.
     */
    public function isProcessing(): bool
    {
        return $this->processingStatus === 'processing';
    }

    /**
     * Get a specific extracted field value.
     */
    public function getExtractedField(string $fieldName): ?string
    {
        return $this->extractedFields[$fieldName] ?? null;
    }

    /**
     * Get confidence score for a specific field.
     */
    public function getFieldConfidence(string $fieldName): ?float
    {
        return $this->confidenceScores[$fieldName] ?? null;
    }
}
<?php

namespace App\Rules;

use App\Services\DocumentValidationService;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class OcrFieldMatch implements Rule
{
    /**
     * The file path to validate against
     *
     * @var string
     */
    protected string $filePath;

    /**
     * The field name in OCR results
     *
     * @var string
     */
    protected string $ocrFieldName;

    /**
     * The field label for error messages
     *
     * @var string
     */
    protected string $fieldLabel;

    /**
     * Confidence threshold (0-1)
     *
     * @var float
     */
    protected float $minConfidence;

    /**
     * Create a new rule instance.
     *
     * @param string $filePath The file path that was processed by OCR
     * @param string $ocrFieldName The field name in OCR extracted fields
     * @param string|null $fieldLabel Human-readable field label
     * @param float $minConfidence Minimum confidence threshold (default: 0.7)
     */
    public function __construct(
        string $filePath,
        string $ocrFieldName,
        ?string $fieldLabel = null,
        float $minConfidence = 0.7
    ) {
        $this->filePath = $filePath;
        $this->ocrFieldName = $ocrFieldName;
        $this->fieldLabel = $fieldLabel ?? $ocrFieldName;
        $this->minConfidence = $minConfidence;
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value): bool
    {
        // If OCR is disabled, skip validation
        if (!config('ocr.enabled', true)) {
            return true;
        }

        // If value is empty, don't validate (use required rule separately)
        if (empty($value)) {
            return true;
        }

        $validationService = app(DocumentValidationService::class);
        $instituteUserId = \App\Helpers\RegistrationHelper::getInstituteUserId();

        // Find OCR result
        $ocrResult = \App\Models\OcrResult::where('filePath', $this->filePath)
            ->when($instituteUserId, fn($q) => $q->where('instituteUserId', $instituteUserId))
            ->latest()
            ->first();

        if (!$ocrResult || !$ocrResult->isCompleted()) {
            // If OCR hasn't completed, don't block validation
            return true;
        }

        $extractedFields = $ocrResult->extractedFields ?? [];
        $confidenceScores = $ocrResult->confidenceScores ?? [];
        $extractedFields = $ocrResult->extractedFields ?? [];
        $confidenceScores = $ocrResult->confidenceScores ?? [];

        // Check if field was extracted
        if (!isset($extractedFields[$this->ocrFieldName])) {
            return true; // Field not found in OCR, can't validate
        }

        $extractedValue = $extractedFields[$this->ocrFieldName];
        $confidence = $confidenceScores[$this->ocrFieldName] ?? 0;

        // Check confidence threshold
        if ($confidence < $this->minConfidence) {
            return true; // Low confidence, don't block
        }

        // Validate based on field type
        $validationResult = $this->validateField($value, $extractedValue, $this->ocrFieldName);

        return $validationResult['valid'];
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message(): string
    {
        $validationService = app(DocumentValidationService::class);
        $instituteUserId = \App\Helpers\RegistrationHelper::getInstituteUserId();

        // Get OCR result for error message
        $ocrResult = \App\Models\OcrResult::where('filePath', $this->filePath)
            ->when($instituteUserId, fn($q) => $q->where('instituteUserId', $instituteUserId))
            ->latest()
            ->first();

        if ($ocrResult && $ocrResult->isCompleted()) {
            $extractedFields = $ocrResult->extractedFields ?? [];
            $confidenceScores = $ocrResult->confidenceScores ?? [];
            
            $extractedValue = $extractedFields[$this->ocrFieldName] ?? 'N/A';
            $confidence = $confidenceScores[$this->ocrFieldName] ?? 0;

            return "The {$this->fieldLabel} does not match the value extracted from the document. " .
                   "Document shows: {$extractedValue} (Confidence: " . round($confidence * 100, 1) . "%). " .
                   "Please verify the document or correct your input.";
        }

        return "The {$this->fieldLabel} does not match the value extracted from the document. Please verify.";
    }

    /**
     * Validate a field value against extracted OCR value
     *
     * @param mixed $userValue
     * @param mixed $extractedValue
     * @param string $fieldName
     * @return array
     */
    protected function validateField($userValue, $extractedValue, string $fieldName): array
    {
        $validationService = app(DocumentValidationService::class);
        $userValueStr = (string) $userValue;
        $extractedValueStr = (string) $extractedValue;

        // Route to appropriate validation method
        if (strpos($fieldName, 'ntn_number') !== false || $fieldName === 'ntn_number') {
            return $validationService->validateNtnNumber($extractedValueStr, $userValueStr);
        } elseif (strpos($fieldName, 'registration_number') !== false || $fieldName === 'registration_number') {
            return $validationService->validateRegistrationNumber($extractedValueStr, $userValueStr);
        } elseif (strpos($fieldName, 'sales_tax_number') !== false || $fieldName === 'sales_tax_number') {
            return $validationService->validateSalesTaxNumber($extractedValueStr, $userValueStr);
        } elseif (strpos($fieldName, 'date') !== false || strpos($fieldName, '_date') !== false) {
            return $validationService->validateDate($extractedValueStr, $userValueStr);
        }

        // Default: simple string comparison
        $normalizedUser = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($userValueStr));
        $normalizedExtracted = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($extractedValueStr));

        return [
            'valid' => $normalizedUser === $normalizedExtracted,
            'message' => "Value does not match document.",
        ];
    }
}





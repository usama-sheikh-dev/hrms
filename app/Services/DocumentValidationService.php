<?php

namespace App\Services;

use App\Models\OcrResult;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;

class DocumentValidationService
{
    /**
     * Main validation method - validates document against OCR extracted data
     *
     * @param string $filePath The file path that was processed by OCR
     * @param array $userData Array of user input fields to validate
     * @param string|null $documentType Document type (optional, for field mapping)
     * @param int|null $userId User ID (optional, for filtering OCR results)
     * @return array Validation result with 'valid', 'errors', 'warnings', 'suggestions'
     */
    public function validateDocument(
        string $filePath,
        array $userData,
        ?string $documentType = null,
        ?int $instituteUserId = null
    ): array {
        // Find OCR result for this file and document type
        $ocrResult = $this->findOcrResult($filePath, $instituteUserId, $documentType);

        if (!$ocrResult || !$ocrResult->isCompleted()) {
            return [
                'valid' => true, // Don't block if OCR hasn't completed
                'errors' => [],
                'warnings' => [],
                'suggestions' => [],
                'ocr_status' => $ocrResult ? $ocrResult->processingStatus : 'not_found',
                'ocr_status' => $ocrResult ? $ocrResult->processingStatus : 'not_found',
            ];
        }

        $extractedFields = $ocrResult->extractedFields ?? [];
        $confidenceScores = $ocrResult->confidenceScores ?? [];
        $extractedFields = $ocrResult->extractedFields ?? [];
        $confidenceScores = $ocrResult->confidenceScores ?? [];
        
        $errors = [];
        $warnings = [];
        $suggestions = [];

        // Field mapping: user input field => OCR extracted field name
        $fieldMapping = $this->getFieldMapping($documentType);

        foreach ($fieldMapping as $userField => $ocrField) {
            $userValue = $userData[$userField] ?? null;
            $extractedValue = $extractedFields[$ocrField] ?? null;
            $confidence = $confidenceScores[$ocrField] ?? 0;

            // Fallback: For ntn_issue_date, if issue_date not found, try 'date' field
            if (empty($extractedValue) && $userField === 'ntn_issue_date' && $ocrField === 'issue_date') {
                $extractedValue = $extractedFields['date'] ?? null;
                $confidence = $confidenceScores['date'] ?? 0;
                if (!empty($extractedValue)) {
                    Log::info('Using fallback date field for ntn_issue_date', [
                        'userField' => $userField,
                        'fallbackField' => 'date',
                        'extractedValue' => $extractedValue,
                    ]);
                }
            }

            // Log for debugging
            Log::info('Validating field', [
                'userField' => $userField,
                'ocrField' => $ocrField,
                'userValue' => $userValue,
                'extractedValue' => $extractedValue,
                'hasExtractedValue' => !empty($extractedValue),
                'hasUserValue' => !empty($userValue),
                'documentType' => $documentType,
            ]);

            // If user provided a value but OCR didn't extract it, this is a validation failure
            // (OCR should have extracted it from the document)
            if (empty($extractedValue) && !empty($userValue)) {
                Log::warning('OCR did not extract field but user provided value - failing validation', [
                    'userField' => $userField,
                    'ocrField' => $ocrField,
                    'userValue' => $userValue,
                    'documentType' => $documentType,
                    'availableFields' => array_keys($extractedFields),
                ]);
                
                // For bank_statement, if OCR didn't extract required fields, fail validation
                if ($documentType === 'bank_statement') {
                    $errors[$userField] = [
                        'user_value' => $userValue,
                        'ocr_value' => null,
                        'confidence' => 0,
                        'message' => "Could not extract {$userField} from the document. Please ensure the document is clear and contains this information, or the extracted value does not match your input.",
                    ];
                }
                continue;
            }

            // Skip if OCR didn't extract this field and user didn't provide it either
            if (empty($extractedValue) && empty($userValue)) {
                Log::info('Skipping validation - no extracted value and no user value', [
                    'userField' => $userField,
                    'ocrField' => $ocrField,
                    'availableFields' => array_keys($extractedFields),
                ]);
                continue;
            }

            // Skip if user didn't provide this field
            if (empty($userValue)) {
                // Suggest OCR value if confidence is high
                if ($confidence >= 0.8) {
                    $suggestions[$userField] = [
                        'value' => $extractedValue,
                        'confidence' => round($confidence * 100, 1),
                        'source' => 'ocr',
                        'label' => $this->getFieldLabel($userField),
                    ];
                }
                continue;
            }

            // Validate based on field type
            $validationResult = $this->validateField($userField, $userValue, $extractedValue, $confidence);

            if (!$validationResult['valid']) {
                if ($validationResult['severity'] === 'error') {
                    $errors[$userField] = [
                        'user_value' => $userValue,
                        'ocr_value' => $extractedValue,
                        'confidence' => round($confidence * 100, 1),
                        'message' => $validationResult['message'],
                    ];
                } else {
                    $warnings[$userField] = [
                        'user_value' => $userValue,
                        'ocr_value' => $extractedValue,
                        'confidence' => round($confidence * 100, 1),
                        'message' => $validationResult['message'],
                    ];
                }
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings,
            'suggestions' => $suggestions,
            'ocr_status' => $ocrResult->processingStatus,
            'ocr_result_id' => $ocrResult->ocrResultId ?? $ocrResult->getKey(),
        ];
    }

    /**
     * Validate CNIC - Match
     *
     * @param string $extracted Extracted CNIC from OCR
     * @param string $userInput User-entered CNIC
     * @return array ['valid' => bool, 'message' => string]
     */
    public function validateCnic(string $extracted, string $userInput): array
    {
        // Normalize both values (remove dashes and spaces, keep only digits)
        $normalizedExtracted = preg_replace('/[^0-9]/', '', $extracted);
        $normalizedUser = preg_replace('/[^0-9]/', '', $userInput);
        
        // Exact match
        if ($normalizedExtracted === $normalizedUser) {
            return [
                'valid' => true,
                'message' => 'CNIC matches the document.',
            ];
        }
        
        // Check similarity
        $similarity = $this->calculateSimilarity($normalizedExtracted, $normalizedUser);
        
        if ($similarity >= 0.95) {
            return [
                'valid' => true,
                'message' => 'CNIC closely matches the document.',
            ];
        }
        
        // Format extracted for display
        $formattedExtracted = strlen($normalizedExtracted) === 13 
            ? substr($normalizedExtracted, 0, 5) . '-' . substr($normalizedExtracted, 5, 7) . '-' . substr($normalizedExtracted, 12, 1)
            : $extracted;
        
        return [
            'valid' => false,
            'message' => "CNIC mismatch. Document shows: {$formattedExtracted}, You entered: {$userInput}",
        ];
    }
    /**
     * Validate NTN Number - Format and match
     *
     * @param string $extracted Extracted NTN from OCR
     * @param string $userInput User-entered NTN
     * @return array ['valid' => bool, 'message' => string]
     */
    public function validateNtnNumber(string $extracted, string $userInput): array
    {
        // Normalize both values (remove spaces, dashes, etc.)
        $normalizedExtracted = $this->normalizeNumericValue($extracted);
        $normalizedUser = $this->normalizeNumericValue($userInput);

        // Exact match
        if ($normalizedExtracted === $normalizedUser) {
            return [
                'valid' => true,
                'message' => 'NTN number matches the document.',
            ];
        }

        // Check similarity
        $similarity = $this->calculateSimilarity($normalizedExtracted, $normalizedUser);

        if ($similarity >= 0.95) {
            return [
                'valid' => true,
                'message' => 'NTN number closely matches the document.',
            ];
        }

        return [
            'valid' => false,
            'message' => "NTN number mismatch. Document shows: {$extracted}, You entered: {$userInput}",
        ];
    }

    /**
     * Validate Registration Number - Match
     *
     * @param string $extracted Extracted registration number from OCR
     * @param string $userInput User-entered registration number
     * @return array ['valid' => bool, 'message' => string]
     */
    public function validateRegistrationNumber(string $extracted, string $userInput): array
    {
        // Normalize both values
        $normalizedExtracted = $this->normalizeNumericValue($extracted);
        $normalizedUser = $this->normalizeNumericValue($userInput);

        // Exact match
        if ($normalizedExtracted === $normalizedUser) {
            return [
                'valid' => true,
                'message' => 'Registration number matches the document.',
            ];
        }

        // Check similarity
        $similarity = $this->calculateSimilarity($normalizedExtracted, $normalizedUser);

        if ($similarity >= 0.95) {
            return [
                'valid' => true,
                'message' => 'Registration number closely matches the document.',
            ];
        }

        return [
            'valid' => false,
            'message' => "Registration number mismatch. Document shows: {$extracted}, You entered: {$userInput}",
        ];
    }

    /**
     * Validate Date - Parse and compare
     *
     * @param string $extracted Extracted date from OCR
     * @param string $userInput User-entered date
     * @return array ['valid' => bool, 'message' => string]
     */
    public function validateDate(string $extracted, string $userInput): array
    {
        try {
            // Parse extracted date
            $extractedDate = $this->parseDate($extracted);
            if (!$extractedDate) {
                return [
                    'valid' => true, // Can't validate if OCR date is unparseable
                    'message' => 'Could not parse date from document.',
                ];
            }

            // Parse user input date
            $userDate = $this->parseDate($userInput);
            if (!$userDate) {
                return [
                    'valid' => false,
                    'message' => "Invalid date format. Document shows: {$extracted}",
                ];
            }

            // Compare dates (allow 1 day difference for OCR errors)
            $diffDays = abs($extractedDate->diffInDays($userDate));

            if ($diffDays === 0) {
                return [
                    'valid' => true,
                    'message' => 'Date matches the document.',
                ];
            }

            if ($diffDays <= 1) {
                return [
                    'valid' => true,
                    'message' => 'Date closely matches the document (within 1 day).',
                ];
            }

            return [
                'valid' => false,
                'message' => "Date mismatch. Document shows: {$extractedDate->format('Y-m-d')}, You entered: {$userDate->format('Y-m-d')}",
            ];
        } catch (\Exception $e) {
            Log::warning('Date validation error', [
                'extracted' => $extracted,
                'user_input' => $userInput,
                'error' => $e->getMessage(),
            ]);

            return [
                'valid' => true, // Don't block on parsing errors
                'message' => 'Could not validate date format.',
            ];
        }
    }

    /**
     * Validate a field based on its type
     *
     * @param string $fieldName
     * @param mixed $userValue
     * @param mixed $extractedValue
     * @param float $confidence
     * @return array
     */
    protected function validateField(string $fieldName, $userValue, $extractedValue, float $confidence): array
    {
        $userValueStr = (string) $userValue;
        $extractedValueStr = (string) $extractedValue;

        // Route to appropriate validation method
        if (strpos($fieldName, 'ntn_number') !== false) {
            $result = $this->validateNtnNumber($extractedValueStr, $userValueStr);
        } elseif (strpos($fieldName, 'registration_number') !== false) {
            $result = $this->validateRegistrationNumber($extractedValueStr, $userValueStr);
        } elseif (strpos($fieldName, 'cnic') !== false) {
            $result = $this->validateCnic($extractedValueStr, $userValueStr);
        } elseif (strpos($fieldName, 'branch_name') !== false) {
            $result = $this->validateBranchName($extractedValueStr, $userValueStr);
        } elseif (strpos($fieldName, 'account_title') !== false) {
            $result = $this->validateAccountTitle($extractedValueStr, $userValueStr);
        } elseif (strpos($fieldName, 'account_number') !== false) {
            $result = $this->validateAccountNumber($extractedValueStr, $userValueStr);
        } elseif (strpos($fieldName, 'iban_number') !== false) {
            $result = $this->validateIbanNumber($extractedValueStr, $userValueStr);
        } elseif (strpos($fieldName, 'date') !== false || strpos($fieldName, '_date') !== false) {
            $result = $this->validateDate($extractedValueStr, $userValueStr);
        } else {
            // Default validation
            $normalizedExtracted = $this->normalizeValue($extractedValue);
            $normalizedUser = $this->normalizeValue($userValue);
            $similarity = $this->calculateSimilarity($normalizedExtracted, $normalizedUser);
            
            $result = [
                'valid' => $similarity >= 0.90,
                'message' => $similarity >= 0.90 
                    ? "Field matches the document."
                    : "Field mismatch. Document shows: {$extractedValueStr}, You entered: {$userValueStr}",
            ];
        }

        // Determine severity based on confidence
        $result['severity'] = $this->determineSeverity($confidence, $result['valid'] ? 1.0 : 0.5);

        return $result;
    }

    /**
     * Find OCR result for a file path
     *
     * @param string $filePath
     * @param int|null $userId
     * @return OcrResult|null
     */
    protected function findOcrResult(string $filePath, ?int $instituteUserId = null, ?string $documentType = null): ?OcrResult
    {
        $query = OcrResult::where('filePath', $filePath);
        $query = OcrResult::where('filePath', $filePath);

        if ($instituteUserId) {
            $query->where('instituteUserId', $instituteUserId);
        }

        // Filter by document type if provided (important when same file is used for multiple document types)
        if ($documentType) {
            $query->where('documentType', $documentType);
        }

        return $query->latest()->first();
    }

    /**
     * Get field mapping between user input fields and OCR extracted fields
     *
     * @param string|null $documentType
     * @return array
     */
    protected function getFieldMapping(?string $documentType = null): array
    {
        $mapping = [
            // NTN & FBR Registration fields
            'ntn_number' => 'ntn_number',
            'ntn_issue_date' => 'issue_date',
            'registration_number' => 'registration_number',
            'registration_date' => 'registration_date',
            
            // Firm Registration fields
            'firm_registration_number' => 'registration_number',
            'firm_registration_date' => 'registration_date',
        ];

        // Document-type specific mappings can be added here
        if ($documentType === 'ntn_certificate') {
            $mapping['ntn_number'] = 'ntn_number';
            $mapping['ntn_issue_date'] = 'issue_date';
            // Fallback: if issue_date not found, try 'date' field (some OCR extracts generic date)
            // This will be handled in validation loop
        }

        if ($documentType === 'principal_cnic_front') {
            $mapping['cnic'] = 'cnic';
        }

        if ($documentType === 'lease_agreement') {
            $mapping['lessor_cnic'] = 'cnic';
        }

        if ($documentType === 'signatory_cnic_copy_front') {
            $mapping['signatory_cnic'] = 'cnic';
        }

        if ($documentType === 'bank_statement') {
            $mapping['iban_number'] = 'iban_number';
        }

        return $mapping;
    }

    /**
     * Normalize a numeric value (remove spaces, dashes, etc.)
     *
     * @param mixed $value
     * @return string
     */
    protected function normalizeNumericValue($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        // Remove all non-numeric characters
        return preg_replace('/[^0-9]/', '', (string) $value);
    }

    /**
     * Normalize a value for comparison (remove spaces, convert to lowercase, etc.)
     *
     * @param mixed $value
     * @return string|null
     */
    protected function normalizeValue($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        // Convert to string and trim
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        // Remove all spaces and special characters for comparison
        $normalized = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($value));

        return $normalized ?: null;
    }

    /**
     * Calculate similarity between two strings
     *
     * @param string $str1
     * @param string $str2
     * @return float Similarity score (0-1)
     */
    protected function calculateSimilarity(string $str1, string $str2): float
    {
        if ($str1 === $str2) {
            return 1.0;
        }

        $maxLength = max(strlen($str1), strlen($str2));
        if ($maxLength === 0) {
            return 0.0;
        }

        $distance = levenshtein($str1, $str2);
        return 1 - ($distance / $maxLength);
    }

    /**
     * Parse a date string into Carbon instance
     *
     * @param string $dateString
     * @return Carbon|null
     */
    protected function parseDate(string $dateString): ?Carbon
    {
        if (empty($dateString)) {
            return null;
        }

        // Common date formats
        $formats = [
            'Y-m-d',
            'd-m-Y',
            'd/m/Y',
            'Y/m/d',
            'd M Y',
            'd F Y',
            'Y-m-d H:i:s',
            'd-m-Y H:i:s',
        ];

        foreach ($formats as $format) {
            try {
                $date = Carbon::createFromFormat($format, trim($dateString));
                if ($date) {
                    return $date;
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        // Try Carbon's flexible parser
        try {
            return Carbon::parse($dateString);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Determine severity based on confidence
     *
     * @param float $confidence
     * @param float $similarity
     * @return string 'error' or 'warning'
     */
    protected function determineSeverity(float $confidence, float $similarity): string
    {
        // High confidence + low similarity = error
        if ($confidence >= 0.8 && $similarity < 0.9) {
            return 'error';
        }

        // Medium confidence + low similarity = warning
        if ($confidence >= 0.6 && $similarity < 0.9) {
            return 'warning';
        }

        // Low confidence = warning regardless
        return 'warning';
    }

    /**
     * Get human-readable label for a field
     *
     * @param string $fieldName
     * @return string
     */
    protected function getFieldLabel(string $fieldName): string
    {
        $labels = [
            'ntn_number' => 'NTN Number',
            'sales_tax_number' => 'Sales Tax Number',
            'ntn_issue_date' => 'NTN Issue Date',
            'registration_number' => 'Registration Number',
            'registration_date' => 'Registration Date',
            'firm_registration_number' => 'Firm Registration Number',
            'firm_registration_date' => 'Firm Registration Date',
        ];

        return $labels[$fieldName] ?? Str::title(str_replace('_', ' ', $fieldName));
    }

    /**
     * Check if OCR validation should be enforced (strict mode)
     *
     * @return bool
     */
    public function isStrictMode(): bool
    {
        return config('ocr.strict_validation', true);
    }

    /**
     * Get suggestions from OCR for empty fields
     *
     * @param string $filePath
     * @param array $emptyFields Array of field names that are empty in user input
     * @param int|null $instituteUserId
     * @return array
     */
    public function getSuggestions(string $filePath, array $emptyFields, ?int $instituteUserId = null): array
    {
        $ocrResult = $this->findOcrResult($filePath, $instituteUserId);

        if (!$ocrResult || !$ocrResult->isCompleted()) {
            return [];
        }

        $extractedFields = $ocrResult->extractedFields ?? [];
        $confidenceScores = $ocrResult->confidenceScores ?? [];
        $extractedFields = $ocrResult->extractedFields ?? [];
        $confidenceScores = $ocrResult->confidenceScores ?? [];
        $fieldMapping = $this->getFieldMapping();
        
        $suggestions = [];

        foreach ($emptyFields as $userField) {
            $ocrField = $fieldMapping[$userField] ?? null;
            
            if (!$ocrField || !isset($extractedFields[$ocrField])) {
                continue;
            }

            $confidence = $confidenceScores[$ocrField] ?? 0;
            
            // Only suggest if confidence is high enough
            if ($confidence >= 0.7) {
                $suggestions[$userField] = [
                    'value' => $extractedFields[$ocrField],
                    'confidence' => round($confidence * 100, 1),
                    'source' => 'ocr',
                    'label' => $this->getFieldLabel($userField),
                ];
            }
        }

        return $suggestions;
    }

    /**
     * Validate Branch Name - String comparison with similarity
     *
     * @param string $extracted Extracted branch name from OCR
     * @param string $userInput User-entered branch name
     * @return array ['valid' => bool, 'message' => string]
     */
    public function validateBranchName(string $extracted, string $userInput): array
    {
        // Normalize both values (trim, lowercase)
        $normalizedExtracted = strtolower(trim($extracted));
        $normalizedUser = strtolower(trim($userInput));

        // Exact match
        if ($normalizedExtracted === $normalizedUser) {
            return [
                'valid' => true,
                'message' => 'Branch name matches the document.',
            ];
        }

        // Check similarity
        $similarity = $this->calculateSimilarity($normalizedExtracted, $normalizedUser);

        if ($similarity >= 0.85) {
            return [
                'valid' => true,
                'message' => 'Branch name closely matches the document.',
            ];
        }

        return [
            'valid' => false,
            'message' => "Branch name mismatch. Document shows: {$extracted}, You entered: {$userInput}",
        ];
    }

    /**
     * Validate Account Title - String comparison with similarity
     *
     * @param string $extracted Extracted account title from OCR
     * @param string $userInput User-entered account title
     * @return array ['valid' => bool, 'message' => string]
     */
    public function validateAccountTitle(string $extracted, string $userInput): array
    {
        // Normalize both values (trim, lowercase)
        $normalizedExtracted = strtolower(trim($extracted));
        $normalizedUser = strtolower(trim($userInput));

        // Exact match
        if ($normalizedExtracted === $normalizedUser) {
            return [
                'valid' => true,
                'message' => 'Account title matches the document.',
            ];
        }

        // Check similarity
        $similarity = $this->calculateSimilarity($normalizedExtracted, $normalizedUser);

        if ($similarity >= 0.85) {
            return [
                'valid' => true,
                'message' => 'Account title closely matches the document.',
            ];
        }

        return [
            'valid' => false,
            'message' => "Account title mismatch. Document shows: {$extracted}, You entered: {$userInput}",
        ];
    }

    /**
     * Validate Account Number - Numeric comparison
     *
     * @param string $extracted Extracted account number from OCR
     * @param string $userInput User-entered account number
     * @return array ['valid' => bool, 'message' => string]
     */
    public function validateAccountNumber(string $extracted, string $userInput): array
    {
        // Normalize both values (remove all non-digits)
        $normalizedExtracted = $this->normalizeNumericValue($extracted);
        $normalizedUser = $this->normalizeNumericValue($userInput);

        // Exact match
        if ($normalizedExtracted === $normalizedUser) {
            return [
                'valid' => true,
                'message' => 'Account number matches the document.',
            ];
        }

        // Check similarity
        $similarity = $this->calculateSimilarity($normalizedExtracted, $normalizedUser);

        if ($similarity >= 0.95) {
            return [
                'valid' => true,
                'message' => 'Account number closely matches the document.',
            ];
        }

        return [
            'valid' => false,
            'message' => "Account number mismatch. Document shows: {$extracted}, You entered: {$userInput}",
        ];
    }

    /**
     * Validate IBAN Number - Format and comparison
     *
     * @param string $extracted Extracted IBAN from OCR
     * @param string $userInput User-entered IBAN
     * @return array ['valid' => bool, 'message' => string]
     */
    public function validateIbanNumber(string $extracted, string $userInput): array
    {
        // Normalize both values (remove spaces, convert to uppercase)
        $normalizedExtracted = strtoupper(preg_replace('/\s+/', '', $extracted));
        $normalizedUser = strtoupper(preg_replace('/\s+/', '', $userInput));

        // Exact match
        if ($normalizedExtracted === $normalizedUser) {
            return [
                'valid' => true,
                'message' => 'IBAN number matches the document.',
            ];
        }

        // Check similarity
        $similarity = $this->calculateSimilarity($normalizedExtracted, $normalizedUser);

        if ($similarity >= 0.95) {
            return [
                'valid' => true,
                'message' => 'IBAN number closely matches the document.',
            ];
        }

        return [
            'valid' => false,
            'message' => "IBAN number mismatch. Document shows: {$extracted}, You entered: {$userInput}",
        ];
    }

    /**
     * Normalize value for comparison based on field type
     * Helper method for logging/debugging
     */
    protected function normalizeValueForComparison(string $fieldName, $value): string
    {
        if (strpos($fieldName, 'account_number') !== false) {
            return $this->normalizeNumericValue($value);
        } elseif (strpos($fieldName, 'iban_number') !== false) {
            return strtoupper(preg_replace('/\s+/', '', (string) $value));
        } elseif (strpos($fieldName, 'cnic') !== false) {
            return preg_replace('/[^0-9]/', '', (string) $value);
        } else {
            return strtolower(trim((string) $value));
        }
    }
}

<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class DocumentFieldExtractor
{

    /**
     * Extract CNIC number from text
     *
     * @param string $text OCR extracted text
     * @return array|null ['value' => string, 'confidence' => float] or null
     */
    public function extractCnic(string $text): ?array
    {
        $patterns = config('ocr_extraction.patterns.cnic', []);
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $value = $matches[1] ?? ($matches[0] ?? null);
                
                // Normalize CNIC: remove spaces, ensure format is XXXXX-XXXXXXX-X
                $normalized = preg_replace('/[-\s]/', '', $value);
                
                if ($normalized && preg_match('/^\d{13}$/', $normalized)) {
                    // Format as XXXXX-XXXXXXX-X
                    $formatted = substr($normalized, 0, 5) . '-' . substr($normalized, 5, 7) . '-' . substr($normalized, 12, 1);
                    
                    // Calculate confidence based on pattern type
                    $confidence = (strpos($pattern, 'CNIC') !== false || 
                                strpos($pattern, 'National ID') !== false || 
                                strpos($pattern, 'Identity Card') !== false)
                        ? 0.95 
                        : 0.85;
                    
                    return [
                        'value' => $formatted,
                        'confidence' => $confidence,
                        'method' => 'regex',
                    ];
                }
            }
        }
        
        return null;
    }

    /**
     * Extract Branch Name from text
     *
     * @param string $text OCR extracted text
     * @return array|null ['value' => string, 'confidence' => float] or null
     */
    public function extractBranchName(string $text): ?array
    {
        $patterns = config('ocr_extraction.patterns.branch_name', []);
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $value = trim($matches[1] ?? ($matches[0] ?? ''));
                
                if (!empty($value) && strlen($value) >= 3 && strlen($value) <= 255) {
                    $confidence = (strpos($pattern, 'Branch') !== false) ? 0.9 : 0.75;
                    
                    return [
                        'value' => $value,
                        'confidence' => $confidence,
                        'method' => 'regex',
                    ];
                }
            }
        }
        
        return null;
    }

    /**
     * Extract Account Title from text
     *
     * @param string $text OCR extracted text
     * @return array|null ['value' => string, 'confidence' => float] or null
     */
    public function extractAccountTitle(string $text): ?array
    {
        $patterns = config('ocr_extraction.patterns.account_title', []);
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $value = trim($matches[1] ?? ($matches[0] ?? ''));
                
                if (!empty($value) && strlen($value) >= 3 && strlen($value) <= 255) {
                    $confidence = (strpos($pattern, 'Account') !== false || strpos($pattern, 'Title') !== false) ? 0.9 : 0.75;
                    
                    return [
                        'value' => $value,
                        'confidence' => $confidence,
                        'method' => 'regex',
                    ];
                }
            }
        }
        
        return null;
    }

    /**
     * Extract Account Number from text
     *
     * @param string $text OCR extracted text
     * @return array|null ['value' => string, 'confidence' => float] or null
     */
    public function extractAccountNumber(string $text): ?array
    {
        $patterns = config('ocr_extraction.patterns.account_number', []);
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $value = $matches[1] ?? ($matches[0] ?? null);
                
                // Normalize: remove spaces and non-digits
                $normalized = preg_replace('/[^0-9]/', '', $value);
                
                if ($normalized && strlen($normalized) >= 8 && strlen($normalized) <= 20) {
                    $confidence = (strpos($pattern, 'Account') !== false) ? 0.95 : 0.85;
                    
                    return [
                        'value' => $normalized,
                        'confidence' => $confidence,
                        'method' => 'regex',
                    ];
                }
            }
        }
        
        return null;
    }

    /**
     * Extract IBAN Number from text
     *
     * @param string $text OCR extracted text
     * @return array|null ['value' => string, 'confidence' => float] or null
     */
    public function extractIbanNumber(string $text): ?array
    {
        $patterns = config('ocr_extraction.patterns.iban_number', []);
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $value = $matches[1] ?? ($matches[0] ?? null);
                
                // Normalize: remove spaces, convert to uppercase
                $normalized = strtoupper(preg_replace('/\s+/', '', $value));
                
                // Validate IBAN format: PK + 2 digits + 4 alphanumeric + 16 digits = 24 characters
                if ($normalized && preg_match('/^PK\d{2}[A-Z0-9]{4}\d{16}$/', $normalized)) {
                    $confidence = (strpos($pattern, 'IBAN') !== false) ? 0.95 : 0.85;
                    
                    return [
                        'value' => $normalized,
                        'confidence' => $confidence,
                        'method' => 'regex',
                    ];
                }
            }
        }
        
        return null;
    }

    /**
     * Extract NTN number from text
     *
     * @param string $text OCR extracted text
     * @return array|null ['value' => string, 'confidence' => float] or null
     */
    public function extractNtnNumber(string $text): ?array
    {
        $patterns = config('ocr_extraction.patterns.ntn_number', []);
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $value = $matches[1] ?? ($matches[0] ?? null);
                
                if ($value && preg_match('/^\d{7}-\d{1}$/', $value)) {
                    // Calculate confidence based on pattern type
                    $confidence = strpos($pattern, 'NTN') !== false || strpos($pattern, 'Tax') !== false 
                        ? 0.95 
                        : 0.85;
                    
                    return [
                        'value' => $value,
                        'confidence' => $confidence,
                        'method' => 'regex',
                    ];
                }
            }
        }
        
        return null;
    }

    /**
     * Extract registration number from text
     *
     * @param string $text OCR extracted text
     * @param string|null $documentType Type of document for context
     * @return array|null ['value' => string, 'confidence' => float] or null
     */
    public function extractRegistrationNumber(string $text, ?string $documentType = null): ?array
    {
        $patterns = config('ocr_extraction.patterns.registration_number', []);
        
        // Adjust patterns based on document type
        if ($documentType === 'certificate_of_incorporation') {
            // SECP format for companies
            $patterns = array_merge([
                '/SECP[-\s]*([A-Z0-9\-]+)/i',
            ], $patterns);
        }
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $value = trim($matches[1] ?? ($matches[0] ?? ''));
                
                if (!empty($value) && strlen($value) >= 3) {
                    // Calculate confidence
                    $confidence = strpos($pattern, 'Registration') !== false || strpos($pattern, 'Reg') !== false
                        ? 0.9
                        : 0.75;
                    
                    return [
                        'value' => $value,
                        'confidence' => $confidence,
                        'method' => 'regex',
                    ];
                }
            }
        }
        
        return null;
    }

    /**
     * Extract dates from text
     *
     * @param string $text OCR extracted text
     * @return array Array of ['value' => string, 'confidence' => float, 'format' => string]
     */
    public function extractDates(string $text): array
    {
        $dates = [];
        $patterns = config('ocr_extraction.patterns.dates', []);
        
        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $text, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) {
                    try {
                        $dateValue = $this->parseDateMatch($match, $pattern);
                        
                        if ($dateValue) {
                            // Check if date is reasonable (not too far in past/future)
                            $parsed = Carbon::parse($dateValue);
                            $now = Carbon::now();
                            
                            // Valid date range: 1900 to 10 years from now
                            if ($parsed->year >= 1900 && $parsed->year <= $now->year + 10) {
                                $dates[] = [
                                    'value' => $dateValue,
                                    'confidence' => 0.85,
                                    'format' => $this->detectDateFormat($dateValue),
                                    'parsed' => $parsed->format('Y-m-d'),
                                ];
                            }
                        }
                    } catch (\Exception $e) {
                        // Skip invalid dates
                        continue;
                    }
                }
            }
        }
        
        // Remove duplicates and sort by confidence
        $dates = $this->deduplicateDates($dates);
        
        return $dates;
    }

    /**
     * Extract specific date field (issue date, registration date, etc.)
     *
     * @param string $text OCR extracted text
     * @param string $dateType Type of date (issue_date, registration_date, etc.)
     * @return array|null ['value' => string, 'confidence' => float] or null
     */
    public function extractSpecificDate(string $text, string $dateType): ?array
    {
        $patterns = config("ocr_extraction.patterns.{$dateType}", []);
        
        if (empty($patterns)) {
            return null;
        }
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $dateValue = $matches[1] ?? null;
                
                if ($dateValue) {
                    try {
                        $parsed = Carbon::parse($dateValue);
                        
                        // Validate date range
                        $now = Carbon::now();
                        if ($parsed->year >= 1900 && $parsed->year <= $now->year + 10) {
                            return [
                                'value' => $parsed->format('d-m-Y'), // Format as DD-MM-YYYY
                                'confidence' => 0.9,
                                'parsed' => $parsed->format('Y-m-d'),
                                'method' => 'regex',
                            ];
                        }
                    } catch (\Exception $e) {
                        continue;
                    }
                }
            }
        }
        
        return null;
    }

    /**
     * Detect document type from text and file path
     *
     * @param string $text OCR extracted text
     * @param string|null $filePath File path (optional)
     * @return string|null Detected document type or null
     */
    public function detectDocumentType(string $text, ?string $filePath = null): ?string
    {
        $documentTypes = config('ocr_extraction.document_types', []);
        $textLower = strtolower($text);
        $filePathLower = $filePath ? strtolower($filePath) : '';
        
        $scores = [];
        
        foreach ($documentTypes as $type => $config) {
            $score = 0;
            
            // Check keywords in text
            foreach ($config['keywords'] ?? [] as $keyword) {
                if (strpos($textLower, strtolower($keyword)) !== false) {
                    $score += 2;
                }
            }
            
            // Check keywords in file path
            if ($filePath) {
                foreach ($config['file_keywords'] ?? [] as $keyword) {
                    if (strpos($filePathLower, strtolower($keyword)) !== false) {
                        $score += 3; // File path keywords are more reliable
                    }
                }
            }
            
            if ($score > 0) {
                $scores[$type] = $score;
            }
        }
        
        if (empty($scores)) {
            return null;
        }
        
        // Return document type with highest score
        arsort($scores);
        return array_key_first($scores);
    }

    /**
     * Extract all relevant fields from text
     *
     * @param string $text OCR extracted text
     * @param string|null $documentType Document type (optional, will be detected if not provided)
     * @param string|null $filePath File path for document type detection
     * @return array ['fields' => array, 'confidence_scores' => array]
     */
    public function extractAllFields(string $text, ?string $documentType = null, ?string $filePath = null): array
    {
        // Detect document type if not provided
        if (!$documentType) {
            $documentType = $this->detectDocumentType($text, $filePath);
        }
        
        $extractedFields = [];
        $confidenceScores = [];
        
        // Extract CNIC number
        $cnic = $this->extractCnic($text);
        if ($cnic) {
            $extractedFields['cnic'] = $cnic['value'];
            $confidenceScores['cnic'] = $cnic['confidence'];
        }
        
        // Extract NTN number
        $ntn = $this->extractNtnNumber($text);
        if ($ntn) {
            $extractedFields['ntn_number'] = $ntn['value'];
            $confidenceScores['ntn_number'] = $ntn['confidence'];
        }
        
        // Extract registration number
        $regNumber = $this->extractRegistrationNumber($text, $documentType);
        if ($regNumber) {
            $extractedFields['registration_number'] = $regNumber['value'];
            $confidenceScores['registration_number'] = $regNumber['confidence'];
        }
        
        // Extract dates based on document type
        if ($documentType === 'ntn_certificate') {
            $issueDate = $this->extractSpecificDate($text, 'issue_date');
            if ($issueDate) {
                $extractedFields['issue_date'] = $issueDate['value'];
                $confidenceScores['issue_date'] = $issueDate['confidence'];
            }
        } elseif ($documentType === 'registration_certificate' || $documentType === 'certificate_of_incorporation') {
            $regDate = $this->extractSpecificDate($text, 'registration_date');
            if ($regDate) {
                $extractedFields['registration_date'] = $regDate['value'];
                $confidenceScores['registration_date'] = $regDate['confidence'];
            }
        } elseif ($documentType === 'lease_agreement') {
            $startDate = $this->extractSpecificDate($text, 'lease_start_date');
            if ($startDate) {
                $extractedFields['lease_start_date'] = $startDate['value'];
                $confidenceScores['lease_start_date'] = $startDate['confidence'];
            }
            
            $endDate = $this->extractSpecificDate($text, 'lease_end_date');
            if ($endDate) {
                $extractedFields['lease_end_date'] = $endDate['value'];
                $confidenceScores['lease_end_date'] = $endDate['confidence'];
            }
        } elseif ($documentType === 'bank_statement') {
            // Extract bank fields
            $branchName = $this->extractBranchName($text);
            if ($branchName) {
                $extractedFields['branch_name'] = $branchName['value'];
                $confidenceScores['branch_name'] = $branchName['confidence'];
            }

            $accountTitle = $this->extractAccountTitle($text);
            if ($accountTitle) {
                $extractedFields['account_title'] = $accountTitle['value'];
                $confidenceScores['account_title'] = $accountTitle['confidence'];
            }

            $accountNumber = $this->extractAccountNumber($text);
            if ($accountNumber) {
                $extractedFields['account_number'] = $accountNumber['value'];
                $confidenceScores['account_number'] = $accountNumber['confidence'];
            }

            $ibanNumber = $this->extractIbanNumber($text);
            if ($ibanNumber) {
                $extractedFields['iban_number'] = $ibanNumber['value'];
                $confidenceScores['iban_number'] = $ibanNumber['confidence'];
            }
        }
        
        // Extract any other dates found
        $dates = $this->extractDates($text);
        if (!empty($dates) && !isset($extractedFields['issue_date']) && !isset($extractedFields['registration_date'])) {
            // Use the first valid date found
            $firstDate = $dates[0];
            $extractedFields['date'] = $firstDate['value'];
            $confidenceScores['date'] = $firstDate['confidence'];
        }
        
        return [
            'fields' => $extractedFields,
            'confidence_scores' => $confidenceScores,
            'document_type' => $documentType,
        ];
    }

    /**
     * Parse date match from regex
     *
     * @param array $match Regex match array
     * @param string $pattern Pattern used
     * @return string|null Formatted date string or null
     */
    protected function parseDateMatch(array $match, string $pattern): ?string
    {
        try {
            // Handle DD-MM-YYYY or DD/MM/YYYY
            if (count($match) >= 4 && is_numeric($match[1]) && is_numeric($match[2]) && is_numeric($match[3])) {
                $day = (int)$match[1];
                $month = (int)$match[2];
                $year = (int)$match[3];
                
                // Check if year is 2 digits (assume 20XX)
                if ($year < 100) {
                    $year += 2000;
                }
                
                // Check if it's actually YYYY-MM-DD format
                if ($year > 31 && $day <= 31 && $month <= 12) {
                    // Could be YYYY-MM-DD, swap if needed
                    if ($year > 1900 && $day <= 12) {
                        // Likely YYYY-MM-DD
                        return sprintf('%04d-%02d-%02d', $year, $month, $day);
                    } else {
                        // Likely DD-MM-YYYY
                        return sprintf('%02d-%02d-%04d', $day, $month, $year);
                    }
                }
                
                // Validate and format
                if ($day >= 1 && $day <= 31 && $month >= 1 && $month <= 12 && $year >= 1900) {
                    return sprintf('%02d-%02d-%04d', $day, $month, $year);
                }
            }
            
            // Handle month name formats
            if (count($match) >= 4) {
                $monthNames = [
                    'january' => 1, 'february' => 2, 'march' => 3, 'april' => 4,
                    'may' => 5, 'june' => 6, 'july' => 7, 'august' => 8,
                    'september' => 9, 'october' => 10, 'november' => 11, 'december' => 12,
                ];
                
                $monthName = strtolower($match[2] ?? $match[1] ?? '');
                if (isset($monthNames[$monthName])) {
                    $day = (int)($match[1] ?? $match[2] ?? 1);
                    $year = (int)($match[3] ?? $match[2] ?? date('Y'));
                    
                    if ($year < 100) {
                        $year += 2000;
                    }
                    
                    return sprintf('%02d-%02d-%04d', $day, $monthNames[$monthName], $year);
                }
            }
        } catch (\Exception $e) {
            Log::warning('Date parsing error', ['match' => $match, 'error' => $e->getMessage()]);
        }
        
        return null;
    }

    /**
     * Detect date format from string
     *
     * @param string $dateString Date string
     * @return string Format description
     */
    protected function detectDateFormat(string $dateString): string
    {
        if (preg_match('/^\d{2}-\d{2}-\d{4}$/', $dateString)) {
            return 'DD-MM-YYYY';
        } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateString)) {
            return 'YYYY-MM-DD';
        } elseif (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $dateString)) {
            return 'DD/MM/YYYY';
        }
        
        return 'unknown';
    }

    /**
     * Remove duplicate dates and keep highest confidence
     *
     * @param array $dates Array of date arrays
     * @return array Deduplicated dates
     */
    protected function deduplicateDates(array $dates): array
    {
        $unique = [];
        
        foreach ($dates as $date) {
            $key = $date['parsed'] ?? $date['value'];
            
            if (!isset($unique[$key]) || $unique[$key]['confidence'] < $date['confidence']) {
                $unique[$key] = $date;
            }
        }
        
        // Sort by confidence descending
        usort($unique, fn($a, $b) => $b['confidence'] <=> $a['confidence']);
        
        return array_values($unique);
    }
}
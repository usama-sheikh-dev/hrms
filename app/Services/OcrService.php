<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Exception;

class OcrService
{
    /**
     * OCR service base URL
     */
    protected string $baseUrl;

    /**
     * Request timeout in seconds
     */
    protected int $timeout;

    /**
     * Minimum confidence threshold
     */
    protected float $minConfidence;

    /**
     * Whether OCR is enabled
     */
    protected bool $enabled;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('ocr.service_url', env('OCR_SERVICE_URL', 'http://localhost:8001')), '/');
        $this->timeout = config('ocr.timeout', env('OCR_SERVICE_TIMEOUT', 60));
        $this->minConfidence = config('ocr.min_confidence', env('OCR_MIN_CONFIDENCE', 0.7));
        $this->enabled = config('ocr.enabled', env('OCR_ENABLED', true));
    }

    /**
     * Process a document through OCR service
     *
     * @param UploadedFile|string $file UploadedFile instance or file path
     * @param array $options Additional options (languages, preprocess)
     * @return array OCR response data
     * @throws Exception
     */
    public function processDocument($file, array $options = []): array
    {
        if (!$this->enabled) {
            throw new Exception('OCR service is disabled');
        }

        // Handle file path or UploadedFile
        if (is_string($file)) {
            $filePath = $file;
            $fileName = basename($filePath);
            
            // Check if it's an absolute path (file exists) or storage path
            if (file_exists($filePath)) {
                // Absolute file path
                $fileContent = file_get_contents($filePath);
                $mimeType = mime_content_type($filePath) ?: 'application/octet-stream';
            } else {
                // Storage path
                $fileContent = Storage::disk('public')->get($filePath);
                $mimeType = Storage::disk('public')->mimeType($filePath) ?: 'application/octet-stream';
            }
        } else {
            $filePath = $file->getRealPath();
            $fileName = $file->getClientOriginalName();
            $fileContent = file_get_contents($filePath);
            $mimeType = $file->getMimeType();
        }

        $languages = $options['languages'] ?? config('ocr.default_languages', ['en', 'ur']);
        $preprocess = $options['preprocess'] ?? config('ocr.default_preprocess', true);

        try {
            $response = Http::timeout($this->timeout)
                ->attach('file', $fileContent, $fileName)
                ->post("{$this->baseUrl}/ocr", [
                    'languages' => is_array($languages) ? implode(',', $languages) : $languages,
                    'preprocess' => $preprocess,
                ]);

            if ($response->failed()) {
                $errorMessage = $response->json('detail') ?? $response->body() ?? 'Unknown error';
                Log::error('OCR API error', [
                    'status' => $response->status(),
                    'error' => $errorMessage,
                    'file' => $fileName,
                ]);
                throw new Exception("OCR API error: {$errorMessage}", $response->status());
            }

            $data = $response->json();

            if (!$data || !isset($data['success']) || !$data['success']) {
                $message = $data['message'] ?? 'OCR processing failed';
                throw new Exception($message);
            }

            return $this->parseOcrResponse($data);

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('OCR service connection error', [
                'error' => $e->getMessage(),
                'url' => $this->baseUrl,
            ]);
            throw new Exception('Cannot connect to OCR service. Please ensure the service is running.', 0, $e);
        } catch (\Illuminate\Http\Client\RequestException $e) {
            Log::error('OCR service request error', [
                'error' => $e->getMessage(),
                'file' => $fileName,
            ]);
            throw new Exception('OCR service request failed: ' . $e->getMessage(), 0, $e);
        } catch (Exception $e) {
            Log::error('OCR processing error', [
                'error' => $e->getMessage(),
                'file' => $fileName,
            ]);
            throw $e;
        }
    }

    /**
     * Check if OCR service is available
     *
     * @return bool
     */
    public function getHealthStatus(): bool
    {
        if (!$this->enabled) {
            return false;
        }

        try {
            $response = Http::timeout(5)
                ->get("{$this->baseUrl}/health");

            return $response->successful() && $response->json('status') === 'healthy';
        } catch (Exception $e) {
            Log::warning('OCR health check failed', [
                'error' => $e->getMessage(),
                'url' => $this->baseUrl,
            ]);
            return false;
        }
    }

    /**
     * Parse OCR API response into structured format
     *
     * @param array $response Raw API response
     * @return array Parsed response
     */
    public function parseOcrResponse(array $response): array
    {
        $parsed = [
            'success' => $response['success'] ?? false,
            'message' => $response['message'] ?? '',
            'total_pages' => $response['total_pages'] ?? 0,
            'processing_time' => $response['processing_time_seconds'] ?? 0,
            'pages' => [],
            'full_text' => '',
            'text_lines' => [],
            'metadata' => $response['metadata'] ?? [],
        ];

        // Process each page
        $allTextLines = [];
        $fullTextParts = [];

        foreach ($response['pages'] ?? [] as $page) {
            $pageData = [
                'page_number' => $page['page_number'] ?? 1,
                'full_text' => $page['full_text'] ?? '',
                'language' => $page['language'] ?? null,
                'text_lines' => [],
            ];

            // Process text lines
            foreach ($page['text_lines'] ?? [] as $line) {
                $confidence = $line['confidence'] ?? 0;

                // Filter by minimum confidence
                if ($confidence >= $this->minConfidence) {
                    $textLine = [
                        'text' => $line['text'] ?? '',
                        'confidence' => $confidence,
                        'bounding_box' => $line['bounding_box'] ?? null,
                    ];

                    $pageData['text_lines'][] = $textLine;
                    $allTextLines[] = $textLine;
                }
            }

            $parsed['pages'][] = $pageData;
            $fullTextParts[] = $pageData['full_text'];
        }

        // Combine full text from all pages
        $parsed['full_text'] = implode("\n\n", $fullTextParts);
        $parsed['text_lines'] = $allTextLines;

        return $parsed;
    }

    /**
     * Check if OCR service is enabled
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /**
     * Get the base URL of OCR service
     *
     * @return string
     */
    public function getBaseUrl(): string
     {
        return $this->baseUrl;
    }

    /**
     * Get minimum confidence threshold
     *
     * @return float
     */
    public function getMinConfidence(): float
    {
        return $this->minConfidence;
    }
}
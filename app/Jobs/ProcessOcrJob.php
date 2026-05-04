<?php

namespace App\Jobs;

use App\Helpers\RegistrationHelper;
use App\Models\OcrResult;
use App\Services\DocumentFieldExtractor;
use App\Services\OcrService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Exception;

class ProcessOcrJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     */
    public int $backoff = 30;

    /**
     * Institute User ID who uploaded the file
     * Note: This is instituteUserId (tbl_institute_users.instituteUserId), not loginId
     */
    public int $instituteUserId;

    /**
     * File path in storage
     */
    public string $filePath;

    /**
     * Document type (optional, will be detected if not provided)
     */
    public ?string $documentType;

    /**
     * OCR processing options
     */
    public array $options;

    /**
     * Create a new job instance.
     * 
     * @param int $instituteUserId The instituteUserId (tbl_institute_users.instituteUserId)
     * @param string $filePath File path in storage
     * @param string|null $documentType Document type
     * @param array $options OCR processing options
     */
    public function __construct(
        int $instituteUserId,
        string $filePath,
        ?string $documentType = null,
        array $options = []
    ) {
        $this->instituteUserId = $instituteUserId;
        $this->filePath = $filePath;
        $this->documentType = $documentType;
        $this->options = $options;
        
        // Set the queue connection for this job
        $this->onConnection('ocr');
    }

    /**
     * Execute the job.
     */
    public function handle(OcrService $ocrService, DocumentFieldExtractor $extractor): void
    {
        $ocrResult = null;

        try {
            // Check if file exists
            if (!Storage::disk('public')->exists($this->filePath)) {
                throw new Exception("File not found: {$this->filePath}");
            }

            // Find existing OCR result or create new one
            // Include documentType in unique key so same file can have different OCR results for different document types
            $ocrResult = OcrResult::firstOrCreate(
                [
                    'instituteUserId' => $this->instituteUserId,
                    'filePath' => $this->filePath,
                    'documentType' => $this->documentType,
                ],
                [
                    'processingStatus' => 'pending',
                ]
            );

            // Skip processing if already completed (unless we're forcing reprocess)
            // Note: FileHandlerService should prevent dispatching if already completed,
            // but this is a safety check
            if ($ocrResult->isCompleted() && !($this->options['force_reprocess'] ?? false)) {
                Log::info('OCR already completed for file, skipping processing', [
                    'institute_user_id' => $this->instituteUserId,
                    'file_path' => $this->filePath,
                    'ocr_result_id' => $ocrResult->ocrResultId,
                ]);
                return; // Exit early, don't reprocess
            }

            // Update status to processing
            $ocrResult->update([
                'processingStatus' => 'processing',
                'errorMessage' => null,
            ]);

            Log::info('Processing OCR job', [
                'institute_user_id' => $this->instituteUserId,
                'file_path' => $this->filePath,
                'ocr_result_id' => $ocrResult->ocrResultId,
            ]);

            // Get file from storage
            $fileContent = Storage::disk('public')->get($this->filePath);
            $fileName = basename($this->filePath);
            $tempPath = storage_path('app/temp/' . uniqid() . '_' . $fileName);
            
            // Create temp directory if it doesn't exist
            $tempDir = dirname($tempPath);
            if (!is_dir($tempDir)) {
                mkdir($tempDir, 0755, true);
            }

            // Write file to temp location
            file_put_contents($tempPath, $fileContent);

            try {
                // Process document through OCR service
                $ocrResponse = $ocrService->processDocument($tempPath, $this->options);

                // Extract full text from all pages
                $fullText = $ocrResponse['full_text'] ?? '';
                
                if (empty($fullText)) {
                    // Fallback: combine text from all pages
                    $fullText = implode("\n\n", array_map(function ($page) {
                        return $page['full_text'] ?? '';
                    }, $ocrResponse['pages'] ?? []));
                }

                // Detect document type if not provided
                $detectedDocumentType = $this->documentType;
                if (!$detectedDocumentType) {
                    $detectedDocumentType = $extractor->detectDocumentType($fullText, $this->filePath);
                }

                // Extract fields from OCR text
                $extractionResult = $extractor->extractAllFields($fullText, $detectedDocumentType, $this->filePath);

                // Update OCR result with extracted data
                $ocrResult->update([
                    'documentType' => $detectedDocumentType,
                    'rawText' => $fullText,
                    'extractedFields' => $extractionResult['fields'] ?? [],
                    'confidenceScores' => $extractionResult['confidence_scores'] ?? [],
                    'processingStatus' => 'completed',
                    'errorMessage' => null,
                ]);

                Log::info('OCR processing completed', [
                    'ocr_result_id' => $ocrResult->ocrResultId,
                    'document_type' => $detectedDocumentType,
                    'fields_extracted' => count($extractionResult['fields'] ?? []),
                ]);

            } finally {
                // Clean up temp file
                if (file_exists($tempPath)) {
                    @unlink($tempPath);
                }
            }

        } catch (Exception $e) {
            Log::error('OCR processing failed', [
                'institute_user_id' => $this->instituteUserId,
                'file_path' => $this->filePath,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Update OCR result with error
            if ($ocrResult) {
                $ocrResult->update([
                    'processingStatus' => 'failed',
                    'errorMessage' => $e->getMessage(),
                ]);
            } else {
                // Create failed record if it doesn't exist
                OcrResult::create([
                    'instituteUserId' => $this->instituteUserId,
                    'filePath' => $this->filePath,
                    'documentType' => $this->documentType,
                    'processingStatus' => 'failed',
                    'errorMessage' => $e->getMessage(),
                ]);
            }

            // Re-throw to trigger retry mechanism
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(?Exception $exception): void
    {
        Log::error('OCR job failed after all retries', [
            'institute_user_id' => $this->instituteUserId,
            'file_path' => $this->filePath,
            'error' => $exception?->getMessage(),
        ]);

        // Update OCR result status
        $ocrResult = OcrResult::where('instituteUserId', $this->instituteUserId)
            ->where('filePath', $this->filePath)
            ->first();

        if ($ocrResult) {
            $ocrResult->update([
                'processingStatus' => 'failed',
                'errorMessage' => $exception?->getMessage() ?? 'Job failed after maximum retries',
            ]);
        }

        // Also save to tbl_ocrjobs_failed table manually
        try {
            DB::table('tbl_ocrjobs_failed')->insert([
                'uuid' => (string) \Illuminate\Support\Str::uuid(),
                'connection' => 'ocr',
                'queue' => config('queue.connections.ocr.queue', 'default'),
                'payload' => json_encode([
                    'uuid' => (string) \Illuminate\Support\Str::uuid(),
                    'displayName' => static::class,
                    'job' => 'Illuminate\Queue\CallQueuedHandler@call',
                    'maxTries' => $this->tries,
                    'maxExceptions' => null,
                    'failOnTimeout' => false,
                    'backoff' => $this->backoff,
                    'timeout' => null,
                    'retryUntil' => null,
                    'data' => [
                        'commandName' => static::class,
                        'command' => serialize($this),
                    ],
                ]),
                'exception' => $exception ? (string) $exception : 'Job failed after maximum retries',
                'failedAt' => now(),
            ]);
        } catch (\Exception $e) {
            Log::warning('Failed to save to tbl_ocrjobs_failed table', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}
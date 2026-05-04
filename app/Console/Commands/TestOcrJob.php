<?php

namespace App\Console\Commands;

use App\Jobs\ProcessOcrJob;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class TestOcrJob extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ocr:test 
                            {file : Path to the file to test}
                            {--user-id= : User ID to use (defaults to first user or creates test user)}
                            {--document-type= : Document type (optional)}
                            {--sync : Run job synchronously instead of queuing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test OCR job processing with a file';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $filePath = $this->argument('file');
        $userId = $this->option('user-id');
        $documentType = $this->option('document-type');
        $sync = $this->option('sync');

        // Validate file exists
        if (!file_exists($filePath)) {
            $this->error("File not found: {$filePath}");
            return Command::FAILURE;
        }

        // Get or create user
        if ($userId) {
            $user = User::find($userId);
            if (!$user) {
                $this->error("User not found with ID: {$userId}");
                return Command::FAILURE;
            }
        } else {
            // Get first user or create test user
            $user = User::first();
            if (!$user) {
                $user = User::create([
                    'name' => 'Test User',
                    'email' => 'test@example.com',
                    'password' => bcrypt('password'),
                ]);
                $this->info("Created test user with ID: {$user->id}");
            } else {
                $this->info("Using existing user with ID: {$user->id}");
            }
        }

        // Copy file to storage for testing
        $fileName = basename($filePath);
        $storagePath = 'institute-registration/test/' . uniqid() . '_' . $fileName;
        
        $this->info("Copying file to storage: {$storagePath}");
        Storage::disk('public')->put($storagePath, file_get_contents($filePath));

        $this->info("Dispatching OCR job...");
        $this->info("  User ID: {$user->id}");
        $this->info("  File Path: {$storagePath}");
        $this->info("  Document Type: " . ($documentType ?: 'auto-detect'));
        $this->info("  Mode: " . ($sync ? 'Synchronous' : 'Queued'));

        // Dispatch job
        $job = new ProcessOcrJob($user->id, $storagePath, $documentType);

        if ($sync) {
            // Run synchronously
            $this->info("Running job synchronously...");
            try {
                $job->handle(
                    app(\App\Services\OcrService::class),
                    app(\App\Services\DocumentFieldExtractor::class)
                );
                $this->info("✓ Job completed successfully!");
                
                // Show results
                $ocrResult = \App\Models\OcrResult::where('userId', $user->id)
                    ->where('filePath', $storagePath)
                    ->first();
                
                if ($ocrResult) {
                    $this->info("\nOCR Result:");
                    $this->info("  Status: {$ocrResult->processingStatus}");
                    $this->info("  Document Type: {$ocrResult->documentType}");
                    $this->info("  Extracted Fields: " . count($ocrResult->extractedFields ?? []));
                    
                    if ($ocrResult->extractedFields) {
                        $this->info("\nExtracted Fields:");
                        foreach ($ocrResult->extractedFields as $field => $value) {
                            $this->info("  {$field}: {$value}");
                        }
                    }
                    
                    if ($ocrResult->errorMessage) {
                        $this->warn("  Error: {$ocrResult->errorMessage}");
                    }
                }
            } catch (\Exception $e) {
                $this->error("Job failed: " . $e->getMessage());
                return Command::FAILURE;
            }
        } else {
            // Queue job
            dispatch($job);
            $this->info("✓ Job dispatched to queue!");
            $this->info("Run 'php artisan queue:work' to process the job.");
        }

        return Command::SUCCESS;
    }
}



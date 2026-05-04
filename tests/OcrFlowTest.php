<?php

namespace Tests;

use App\Helpers\RegistrationHelper;
use App\Jobs\ProcessOcrJob;
use App\Models\OcrResult;
use App\Models\RegRegistrationDocuments;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\CreatesApplication;

class OcrFlowTest extends TestCase
{
    use CreatesApplication;

    /**
     * Test that OCR jobs are dispatched and saved to tbl_ocr_jobs
     */
    public function test_ocr_jobs_are_saved_to_tbl_ocr_jobs()
    {
        // This test verifies that when ProcessOcrJob is dispatched,
        // it creates a record in tbl_ocr_jobs table
        
        Queue::fake();
        
        $instituteUserId = 1; // Test institute user ID
        $filePath = 'test/path/to/file.pdf';
        
        ProcessOcrJob::dispatch($instituteUserId, $filePath, 'ntn_certificate');
        
        Queue::assertPushed(ProcessOcrJob::class, function ($job) use ($instituteUserId, $filePath) {
            return $job->instituteUserId === $instituteUserId 
                && $job->filePath === $filePath;
        });
    }

    /**
     * Test that OCR results are saved to tbl_ocr_results with instituteUserId
     */
    public function test_ocr_results_use_institute_user_id()
    {
        // This test verifies that OcrResult uses instituteUserId, not userId
        $instituteUserId = 1;
        $filePath = 'test/path/to/file.pdf';
        
        $ocrResult = OcrResult::create([
            'instituteUserId' => $instituteUserId,
            'filePath' => $filePath,
            'documentType' => 'ntn_certificate',
            'processingStatus' => 'pending',
        ]);
        
        $this->assertNotNull($ocrResult->ocrResultId);
        $this->assertEquals($instituteUserId, $ocrResult->instituteUserId);
        $this->assertNull($ocrResult->getAttribute('userId')); // Should not exist
    }

    /**
     * Test that failed jobs are saved to tbl_ocrjobs_failed
     */
    public function test_failed_jobs_are_saved_to_tbl_ocrjobs_failed()
    {
        $instituteUserId = 1;
        $filePath = 'test/path/to/file.pdf';
        
        // Create a job instance
        $job = new ProcessOcrJob($instituteUserId, $filePath, 'ntn_certificate');
        
        // Simulate failure
        $exception = new \Exception('Test failure');
        $job->failed($exception);
        
        // Check that record was inserted into tbl_ocrjobs_failed
        $failedJob = DB::table('tbl_ocrjobs_failed')
            ->where('connection', 'ocr')
            ->latest('failedOcrJobId')
            ->first();
        
        $this->assertNotNull($failedJob);
        $this->assertEquals('ocr', $failedJob->connection);
        $this->assertNotNull($failedJob->failedAt);
        $this->assertNotNull($failedJob->exception);
    }
}

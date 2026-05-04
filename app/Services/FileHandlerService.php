<?php

namespace App\Services;

use App\Jobs\ProcessOcrJob;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileHandlerService
{
    /**
     * Image file extensions
     */
    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];

    /**
     * Document file extensions
     */
    private const DOCUMENT_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'dwg', 'txt', 'mp4', 'avi'];

    /**
     * Base path for institute registration files
     */
    private const BASE_PATH = 'institute-registration';

    /**
     * Upload a file and organize it by type (images/documents)
     *
     * @param UploadedFile|string|null $file The uploaded file (or string path to preserve)
     * @param string $section The section name (e.g., 'firm-registration', 'bank-details')
     * @param string|null $subDirectory Optional subdirectory within the section
     * @param string|null $existingPath Existing file path to retain if no new file is uploaded
     * @return string|null The stored file path or existing path
     */
    public function uploadFile(
        $file,
        string $section,
        ?string $subDirectory = null,
        ?string $existingPath = null
    ): ?string {
        // If file is a string (existing path), return it
        if (is_string($file)) {
            return $file;
        }
        
        // If no new file is uploaded, return existing path
        if (!$file || !$file instanceof UploadedFile) {
            return $existingPath;
        }

        // Security: Validate actual file content MIME type matches extension
        // This prevents MIME spoofing attacks (e.g., .php file renamed to .jpg)
        if (!$this->validateFileContent($file)) {
            throw new \InvalidArgumentException('File content does not match the expected file type. Possible security threat detected.');
        }

        // Determine file type and organize accordingly
        $fileExtension = strtolower($file->getClientOriginalExtension());
        $fileType = $this->getFileType($fileExtension);

        // Build the storage path
        $pathParts = [self::BASE_PATH, $section];
        
        if ($subDirectory) {
            $pathParts[] = $subDirectory;
        }
        
        $pathParts[] = $fileType; // 'images' or 'documents'
        
        $storagePath = implode('/', $pathParts);

        // Get the original filename and sanitize it
        $originalName = $file->getClientOriginalName();
        $sanitizedName = $this->sanitizeFileName($originalName);
        
        // Add timestamp prefix to avoid collisions while keeping readable name
        $timestamp = now()->format('YmdHis');
        $finalFileName = $timestamp . '_' . $sanitizedName;
        
        // Store the file with the sanitized original name
        $storedPath = $file->storeAs($storagePath, $finalFileName, 'public');

        return $storedPath;
    }

    /**
     * Upload a file with OCR processing (immediate or delayed)
     *
     * @param UploadedFile|string|null $file The uploaded file (or string path to preserve)
     * @param string $section The section name (e.g., 'firm-registration', 'bank-details')
     * @param string|null $subDirectory Optional subdirectory within the section
     * @param string|null $existingPath Existing file path to retain if no new file is uploaded
     * @param bool $triggerOcrImmediately Whether to trigger OCR immediately (true) or after save (false)
     * @param string|null $documentType Optional document type hint for OCR
     * @param bool $forceReprocess Force OCR reprocessing even if already processed
     * @return string|null The stored file path or existing path
     */
    public function uploadFileWithOcr(
        $file,
        string $section,
        ?string $subDirectory = null,
        ?string $existingPath = null,
        bool $triggerOcrImmediately = false,
        ?string $documentType = null,
        bool $forceReprocess = false
    ): ?string {
        // If file is a string (existing path), return it
        if (is_string($file)) {
            return $file;
        }
        
        // If no new file is uploaded, return existing path
        if (!$file || !$file instanceof UploadedFile) {
            return $existingPath;
        }

        // Security: Validate actual file content MIME type matches extension
        // This prevents MIME spoofing attacks (e.g., .php file renamed to .jpg)
        if (!$this->validateFileContent($file)) {
            throw new \InvalidArgumentException('File content does not match the expected file type. Possible security threat detected.');
        }

        // Determine file type and organize accordingly
        $fileExtension = strtolower($file->getClientOriginalExtension());
        $fileType = $this->getFileType($fileExtension);

        // Build the storage path
        $pathParts = [self::BASE_PATH, $section];
        
        if ($subDirectory) {
            $pathParts[] = $subDirectory;
        }
        
        $pathParts[] = $fileType; // 'images' or 'documents'
        
        $storagePath = implode('/', $pathParts);

        // Get the original filename and sanitize it
        $originalName = $file->getClientOriginalName();
        $sanitizedName = $this->sanitizeFileName($originalName);
        
        // Add timestamp prefix to avoid collisions while keeping readable name
        $timestamp = now()->format('YmdHis');
        $finalFileName = $timestamp . '_' . $sanitizedName;
        
        // Store the file with the sanitized original name
        $storedPath = $file->storeAs($storagePath, $finalFileName, 'public');

        // Trigger OCR based on timing preference
        // Only trigger if file is new or forceReprocess is true
        if ($triggerOcrImmediately) {
            // Trigger OCR immediately (will check if already processed unless forceReprocess)
            $this->dispatchOcrJob($storedPath, $file, $documentType, $forceReprocess);
        }
        // If triggerOcrImmediately is false, OCR will be triggered after save (handled in save method)

        return $storedPath;
    }

    /**
     * Upload multiple files for a section
     *
     * @param array $fileFields Array of ['field_name' => UploadedFile] or ['field_name' => ['file' => UploadedFile, 'subDirectory' => 'optional']]
     * @param string $section The section name
     * @param array $existingData Existing data array to check for existing file paths
     * @return array Array of ['field_name' => 'stored_path']
     */
    public function uploadMultipleFiles(
        array $fileFields,
        string $section,
        array $existingData = []
    ): array {
        $uploadedPaths = [];

        foreach ($fileFields as $field => $config) {
            $file = null;
            $subDirectory = null;

            // Handle different input formats
            if ($config instanceof UploadedFile) {
                $file = $config;
            } elseif (is_array($config)) {
                $file = $config['file'] ?? null;
                $subDirectory = $config['subDirectory'] ?? null;
            }

            $existingPath = $existingData[$field] ?? null;

            $uploadedPaths[$field] = $this->uploadFile(
                $file,
                $section,
                $subDirectory,
                $existingPath
            );
        }

        return $uploadedPaths;
    }

    /**
     * Get the file type based on extension
     *
     * @param string $extension File extension
     * @return string 'images' or 'documents'
     */
    private function getFileType(string $extension): string
    {
        if (in_array($extension, self::IMAGE_EXTENSIONS)) {
            return 'images';
        }

        return 'documents';
    }

    /**
     * Get the public URL for a file
     *
     * @param string|null $filePath The file path stored in database
     * @return string|null The public URL or null if file doesn't exist
     */
    public function getFileUrl(?string $filePath): ?string
    {
        if (!$filePath) {
            return null;
        }

        if (!Storage::disk('public')->exists($filePath)) {
            return null;
        }

        return Storage::disk('public')->url($filePath);
    }

    /**
     * Check if a file exists
     *
     * @param string|null $filePath The file path stored in database
     * @return bool
     */
    public function fileExists(?string $filePath): bool
    {
        if (!$filePath) {
            return false;
        }

        return Storage::disk('public')->exists($filePath);
    }

    /**
     * Delete a file
     *
     * @param string|null $filePath The file path stored in database
     * @return bool
     */
    public function deleteFile(?string $filePath): bool
    {
        if (!$filePath || !$this->fileExists($filePath)) {
            return false;
        }

        return Storage::disk('public')->delete($filePath);
    }

    /**
     * Get file response for viewing/downloading
     *
     * @param string|null $filePath The file path stored in database
     * @param string $disposition 'inline' for viewing, 'attachment' for downloading
     * @return \Illuminate\Http\Response|null
     */
    public function getFileResponse(?string $filePath, string $disposition = 'inline')
    {
        if (!$filePath || !$this->fileExists($filePath)) {
            return null;
        }

        $fullPath = Storage::disk('public')->path($filePath);
        $fileName = basename($filePath);
        $mimeType = Storage::disk('public')->mimeType($filePath) ?? 'application/octet-stream';

        return response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => $disposition . '; filename="' . $fileName . '"',
        ]);
    }

    /**
     * Check if OCR has already been processed for a file
     *
     * @param string $filePath The stored file path
     * @param int|null $loginId Login ID (optional) - Note: OcrResult uses 'uid' (loginId)
     * @return bool
     */
    public function hasOcrResult(string $filePath, ?int $loginId = null): bool
    {
        $query = \App\Models\OcrResult::where('filePath', $filePath);
        
        if ($loginId) {
            $query->where('uid', $loginId); // Note: OcrResult uses 'uid' (loginId)
        }
        
        $ocrResult = $query->latest()->first();
        
        // Return true if OCR exists and is completed
        return $ocrResult && $ocrResult->isCompleted();
    }

    /**
     * Dispatch OCR job for a file if it's OCR-processable and not already processed
     *
     * @param string $filePath The stored file path
     * @param UploadedFile|null $file The uploaded file (optional, for determining document type)
     * @param string|null $documentType Optional document type hint
     * @param bool $forceReprocess Force reprocessing even if OCR already exists
     * @return bool True if job was dispatched, false otherwise
     */
    public function dispatchOcrJob(string $filePath, ?UploadedFile $file = null, ?string $documentType = null, bool $forceReprocess = false): bool
    {
        // Check if OCR is enabled
        if (!config('ocr.enabled', true) || !config('ocr.auto_dispatch', true)) {
            return false;
        }

        // Check if file type is OCR-processable
        if (!$this->isOcrProcessable($filePath, $file)) {
            return false;
        }

        try {
            $userId = Auth::id();
            
            if (!$userId) {
                Log::warning('Cannot dispatch OCR job: User not authenticated', [
                    'file_path' => $filePath,
                ]);
                return false;
            }

            // Check if OCR already exists (unless forcing reprocess)
            // Note: $userId here is loginId (from Auth::id())
            if (!$forceReprocess && $this->hasOcrResult($filePath, $userId)) {
                Log::info('OCR already processed for file, skipping', [
                    'login_id' => $userId,
                    'file_path' => $filePath,
                ]);
                return false;
            }

            // Determine document type from file path if not provided
            if (!$documentType) {
                $documentType = $this->detectDocumentTypeFromPath($filePath);
            }

            // Dispatch OCR job
            ProcessOcrJob::dispatch($userId, $filePath, $documentType);

            Log::info('OCR job dispatched', [
                'login_id' => $userId, // Note: This is loginId (from Auth::id())
                'file_path' => $filePath,
                'document_type' => $documentType,
                'force_reprocess' => $forceReprocess,
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to dispatch OCR job', [
                'file_path' => $filePath,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Check if a file is OCR-processable
     *
     * @param string $filePath
     * @param UploadedFile|null $file
     * @return bool
     */
    protected function isOcrProcessable(string $filePath, ?UploadedFile $file = null): bool
    {
        // Get file extension
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        
        if ($file) {
            $extension = strtolower($file->getClientOriginalExtension());
        }

        // OCR can process: PDF, images (jpg, jpeg, png), and some document formats
        $ocrProcessableExtensions = [
            'pdf', 'jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp',
            'doc', 'docx', 'txt'
        ];

        return in_array($extension, $ocrProcessableExtensions);
    }

    /**
     * Validate that the actual file content MIME type matches the file extension
     * This prevents MIME spoofing attacks (e.g., .php file renamed to .jpg)
     *
     * @param UploadedFile $file
     * @return bool
     */
    private function validateFileContent(UploadedFile $file): bool
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = $file->getMimeType();
        
        // Map of allowed extensions to their valid MIME types
        $allowedMimeTypes = [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'bmp' => ['image/bmp', 'image/x-ms-bmp'],
            'webp' => ['image/webp'],
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'xls' => ['application/vnd.ms-excel'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            'dwg' => ['application/acad', 'application/x-dwg', 'image/vnd.dwg'],
            'txt' => ['text/plain'],
            // Videos (used in CCTV sample footage)
            'mp4' => ['video/mp4'],
            'avi' => ['video/x-msvideo', 'video/avi'],
        ];
        
        // If extension not in our allowed list, reject
        if (!isset($allowedMimeTypes[$extension])) {
            Log::warning('File upload rejected: Unknown extension', [
                'extension' => $extension,
                'mime_type' => $mimeType,
                'filename' => $file->getClientOriginalName(),
            ]);
            return false;
        }
        
        // Check if MIME type matches expected types for this extension
        if (!in_array($mimeType, $allowedMimeTypes[$extension], true)) {
            Log::warning('File upload rejected: MIME type mismatch', [
                'extension' => $extension,
                'expected_mime_types' => $allowedMimeTypes[$extension],
                'actual_mime_type' => $mimeType,
                'filename' => $file->getClientOriginalName(),
            ]);
            return false;
        }
        
        return true;
    }

    /**
     * Sanitize filename to remove special characters and spaces
     *
     * @param string $fileName
     * @return string
     */
    private function sanitizeFileName(string $fileName): string
    {
        // Get the file name and extension
        $pathInfo = pathinfo($fileName);
        $name = $pathInfo['filename'];
        $extension = $pathInfo['extension'] ?? '';
        
        // Remove special characters and replace spaces with underscores
        $name = preg_replace('/[^a-zA-Z0-9_-]/', '_', $name);
        $name = preg_replace('/_+/', '_', $name); // Remove multiple underscores
        $name = trim($name, '_'); // Remove leading/trailing underscores
        
        // Limit filename length to 100 characters
        $name = substr($name, 0, 100);
        
        return $name . ($extension ? '.' . $extension : '');
    }
    
    /**
     * Detect document type from file path
     *
     * @param string $filePath
     * @return string|null
     */
    protected function detectDocumentTypeFromPath(string $filePath): ?string
    {
        // Map file path patterns to document types
        $patterns = [
            'ntn.*certificate' => 'ntn_certificate',
            'sales.*tax.*certificate' => 'sales_tax_certificate',
            'registration.*certificate' => 'registration_certificate',
            'certificate.*incorporation' => 'incorporation_certificate',
            'memorandum' => 'memorandum_of_association',
            'articles' => 'articles_of_association',
            'partnership.*deed' => 'partnership_deed',
            'tax.*clearance' => 'tax_clearance_certificate',
            'income.*tax' => 'income_tax_returns',
        ];

        $lowerPath = strtolower($filePath);

        foreach ($patterns as $pattern => $documentType) {
            if (preg_match('/' . $pattern . '/', $lowerPath)) {
                return $documentType;
            }
        }

        return null; // Auto-detect will be used
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\FileHandlerService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class FileViewController extends Controller
{
    protected FileHandlerService $fileHandlerService;

    public function __construct(FileHandlerService $fileHandlerService)
    {
        $this->fileHandlerService = $fileHandlerService;
    }

    /**
     * View a file (inline display)
     *
     * @param Request $request
     * @return BinaryFileResponse
     */
    public function view(Request $request): BinaryFileResponse
    {
        $path = $request->query('path');
        
        if (!$path) {
            abort(404, 'File path not provided');
        }

        // Decode the path if it's URL encoded
        $path = urldecode($path);
        
        // Remove any leading slashes or storage/ prefix that might cause issues
        $path = ltrim($path, '/');
        $path = preg_replace('#^storage/#', '', $path);
        
        // Also remove 'institute-registration/' if it's duplicated (some paths might have it)
        $path = preg_replace('#^institute-registration/institute-registration/#', 'institute-registration/', $path);

        // Security: Ensure the file exists and user has access
        if (!Storage::disk('public')->exists($path)) {
            $fullPath = Storage::disk('public')->path($path);
            $fileExistsOnDisk = file_exists($fullPath);
            
            // Log for debugging
            \Log::warning('File not found in storage', [
                'requested_path' => $request->query('path'),
                'decoded_path' => $path,
                'storage_path' => $fullPath,
                'file_exists_on_disk' => $fileExistsOnDisk,
                'user_id' => Auth::id(),
            ]);
            
            // If file exists on disk but not in Storage, try to serve it directly
            if ($fileExistsOnDisk && file_exists($fullPath)) {
                $fileName = basename($path);
                $mimeType = mime_content_type($fullPath) ?? 'application/octet-stream';
                return response()->file($fullPath, [
                    'Content-Type' => $mimeType,
                    'Content-Disposition' => 'inline; filename="' . $fileName . '"',
                ]);
            }
            
            abort(404, 'File not found: ' . basename($path));
        }

        // Optional: Add authorization check here if needed
        // For now, we'll allow viewing if the file exists
        // You can add user-specific checks if required

        $fullPath = Storage::disk('public')->path($path);
        
        // Double check the file actually exists on disk
        if (!file_exists($fullPath)) {
            \Log::error('File path exists in Storage but not on disk', [
                'storage_path' => $path,
                'full_path' => $fullPath,
            ]);
            abort(404, 'File not found on disk');
        }
        
        $fileName = basename($path);
        $mimeType = Storage::disk('public')->mimeType($path) ?? 'application/octet-stream';

        return response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . $fileName . '"',
        ]);
    }

    /**
     * Download a file (attachment)
     *
     * @param Request $request
     * @return BinaryFileResponse
     */
    public function download(Request $request): BinaryFileResponse
    {
        $path = $request->query('path');
        
        if (!$path) {
            abort(404, 'File path not provided');
        }

        // Decode the path if it's URL encoded
        $path = urldecode($path);
        
        // Remove any leading slashes or storage/ prefix that might cause issues
        $path = ltrim($path, '/');
        $path = preg_replace('#^storage/#', '', $path);

        // Security: Ensure the file exists and user has access
        if (!Storage::disk('public')->exists($path)) {
            // Log for debugging
            \Log::warning('File not found in storage for download', [
                'requested_path' => $request->query('path'),
                'decoded_path' => $path,
                'storage_path' => Storage::disk('public')->path($path),
                'user_id' => Auth::id(),
            ]);
            abort(404, 'File not found: ' . basename($path));
        }

        // Optional: Add authorization check here if needed
        // For now, we'll allow downloading if the file exists
        // You can add user-specific checks if required

        $fullPath = Storage::disk('public')->path($path);
        
        // Double check the file actually exists on disk
        if (!file_exists($fullPath)) {
            \Log::error('File path exists in Storage but not on disk (download)', [
                'storage_path' => $path,
                'full_path' => $fullPath,
            ]);
            abort(404, 'File not found on disk');
        }
        
        $fileName = basename($path);
        
        // Remove timestamp prefix if present (format: YmdHis_originalname.ext)
        if (preg_match('/^\d{14}_(.+)$/', $fileName, $matches)) {
            $fileName = $matches[1];
        }

        return response()->download($fullPath, $fileName);
    }
}


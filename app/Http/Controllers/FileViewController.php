<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Hrms;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FileViewController extends BaseController
{
    public function view(Request $request): BinaryFileResponse
    {
        $path = $this->resolveStoragePath($request);

        if (! Storage::disk('public')->exists($path)) {
            $fullPath = Storage::disk('public')->path($path);

            if (! file_exists($fullPath)) {
                abort(404, 'File not found: '.basename($path));
            }

            return $this->inlineFileResponse($fullPath, basename($path));
        }

        $fullPath = Storage::disk('public')->path($path);

        if (! file_exists($fullPath)) {
            abort(404, 'File not found on disk');
        }

        return $this->inlineFileResponse($fullPath, basename($path));
    }

    public function download(Request $request): BinaryFileResponse
    {
        if (! Hrms::canDownloadStoredFiles(Auth::user())) {
            abort(403, 'Downloading files is not allowed for your role.');
        }

        $path = $this->resolveStoragePath($request);

        if (! Storage::disk('public')->exists($path)) {
            abort(404, 'File not found: '.basename($path));
        }

        $fullPath = Storage::disk('public')->path($path);

        if (! file_exists($fullPath)) {
            abort(404, 'File not found on disk');
        }

        $fileName = basename($path);

        if (preg_match('/^\d{14}_(.+)$/', $fileName, $matches)) {
            $fileName = $matches[1];
        }

        return response()->download($fullPath, $fileName);
    }

    private function resolveStoragePath(Request $request): string
    {
        $path = $request->query('path');

        if (! is_string($path) || $path === '') {
            abort(404, 'File path not provided');
        }

        $path = urldecode($path);
        $path = ltrim($path, '/');
        $path = preg_replace('#^storage/#', '', $path) ?? $path;

        return $path;
    }

    private function inlineFileResponse(string $fullPath, string $fileName): BinaryFileResponse
    {
        $mimeType = mime_content_type($fullPath) ?: 'application/octet-stream';

        return response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="'.$fileName.'"',
        ]);
    }
}

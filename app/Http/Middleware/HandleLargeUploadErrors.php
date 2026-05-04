<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Http\Exceptions\PostTooLargeException;

class HandleLargeUploadErrors
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        try {
            return $next($request);
        } catch (PostTooLargeException $e) {
            // Check if this is an AJAX request
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'File upload size limit exceeded.',
                    'errors' => [
                        '__form' => [
                            'The total size of uploaded files exceeds the server limit. ' .
                            'Please reduce file sizes or upload files separately. ' .
                            'Maximum allowed: 50MB total. ' .
                            'Individual file limits: Building Approval Certificate (5MB), ' .
                            'Approved Layout Plan (10MB), Fire Safety Certificate (2MB), ' .
                            'Building Insurance (2MB), Structural Safety Certificate (2MB).'
                        ],
                    ],
                ], 413);
            }
            
            // For non-AJAX requests, redirect back with error
            return redirect()->back()
                ->withErrors([
                    '__form' => 'The total size of uploaded files exceeds the server limit. Please reduce file sizes.'
                ])
                ->withInput();
        }
    }
}

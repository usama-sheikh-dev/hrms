<?php

return [
    /*
    |--------------------------------------------------------------------------
    | OCR Service Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the Python OCR microservice integration.
    |
    */

    'service_url' => env('OCR_SERVICE_URL', 'http://localhost:8001'),
    
    'timeout' => env('OCR_SERVICE_TIMEOUT', 60),
    
    'enabled' => env('OCR_ENABLED', true),
    
    'min_confidence' => env('OCR_MIN_CONFIDENCE', 0.7),
    
    'default_languages' => ['en', 'ur'],
    
    'default_preprocess' => true,
    
    /*
    |--------------------------------------------------------------------------
    | Strict Validation
    |--------------------------------------------------------------------------
    |
    | When enabled, form submission will be blocked if OCR extracted data
    | does not match user input. When disabled, mismatches will only show warnings.
    |
    */
    
    'strict_validation' => env('OCR_STRICT_VALIDATION', true),
    
    /*
    |--------------------------------------------------------------------------
    | Auto-dispatch OCR Jobs
    |--------------------------------------------------------------------------
    |
    | When enabled, OCR jobs will be automatically dispatched after file upload.
    | When disabled, OCR jobs must be manually triggered.
    |
    */
    
    'auto_dispatch' => env('OCR_AUTO_DISPATCH', true),
];
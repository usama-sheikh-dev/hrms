<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VisitRecommendationResponseController extends Controller
{
    public function show(string $token): Response
    {
        abort(503, 'Visit recommendation handling is not configured.');
    }

    public function submitAuthenticated(Request $request): Response
    {
        abort(503, 'Visit recommendation handling is not configured.');
    }
}

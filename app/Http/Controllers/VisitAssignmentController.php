<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VisitAssignmentController extends Controller
{
    public function assign(Request $request): JsonResponse
    {
        return response()->json(['message' => 'Visit assignment endpoint is not available.'], 503);
    }

    public function checkVisitCap(Request $request): JsonResponse
    {
        return response()->json(['message' => 'Visit cap check is not available.'], 503);
    }

    public function sendInvitations(Request $request): JsonResponse
    {
        return response()->json(['message' => 'Send invitations is not available.'], 503);
    }
}

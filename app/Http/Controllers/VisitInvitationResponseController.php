<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VisitInvitationResponseController extends Controller
{
    public function show(string $invitation): Response
    {
        abort(503, 'Visit invitation handling is not configured.');
    }

    public function respond(Request $request, string $invitation): RedirectResponse
    {
        abort(503, 'Visit invitation handling is not configured.');
    }
}

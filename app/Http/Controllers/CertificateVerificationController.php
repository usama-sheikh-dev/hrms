<?php

namespace App\Http\Controllers;

use App\Models\Institute;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CertificateVerificationController extends Controller
{
    /**
     * Public NAVTTC certificate verification (QR / registration code).
     */
    public function show(Request $request, string $regNo): View
    {
        $regNo = rawurldecode($regNo);

        $institute = Institute::query()
            ->where('instituteCode', $regNo)
            ->first();

        return view('certificate.verify', [
            'regNo' => $regNo,
            'institute' => $institute,
            'verified' => $institute !== null,
        ]);
    }
}

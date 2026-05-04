<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class QRCodeController extends Controller
{
    public function QRCodeInstructions()
    {
        return view('QR_code.qr_instructions');
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NvqfDashboardController extends Controller
{
    public function index()
    {
        // Load JSON data from public directory
        $jsonPath = public_path('data/nvqf-dashboard-data.json');
        
        if (file_exists($jsonPath)) {
            $dashboardData = json_decode(file_get_contents($jsonPath), true);
        } else {
            // Return empty structure if file doesn't exist yet
            $dashboardData = [];
        }
        
        return view('pages.dashboards.nvqf-dashboard', compact('dashboardData'));
    }
}


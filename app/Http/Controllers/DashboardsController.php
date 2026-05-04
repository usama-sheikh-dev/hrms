<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardsController extends Controller
{
    /**
     * Main dashboard - NVQS Dashboard
     * Original dashboard backed up as indexBackup()
     */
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

    public function registrationSystemDashboard()
    {
        // Load JSON data from public directory
        $jsonPath = public_path('data/nvqf-dashboard-data.json');
        
        if (file_exists($jsonPath)) {
            $dashboardData = json_decode(file_get_contents($jsonPath), true);
        } else {
            // Return empty structure if file doesn't exist yet
            $dashboardData = [];
        }
        
        return view('pages.dashboards.registration-system-dashboard', compact('dashboardData'));
    }

    /**
     * Backup of original index dashboard
     * Access via /index-original or /index-backup
     */
    public function indexBackup()
    {
        // return view('layouts.components.header');
        return view('pages.dashboards.index');
    }

    public function index2()
    {
        return view('pages.dashboards.index2');
    }

    public function index3()
    {
        return view('pages.dashboards.index3');
    }

    public function index4()
    {
        return view('pages.dashboards.index4');
    }

    public function index5()
    {
        return view('pages.dashboards.index5');
    }

    public function index6()
    {
        return view('pages.dashboards.index6');
    }

    public function index7()
    {
        return view('pages.dashboards.index7');
    }

    public function index8()
    {
        return view('pages.dashboards.index8');
    }

    public function index9()
    {
        return view('pages.dashboards.index9');
    }

    public function index10()
    {
        return view('pages.dashboards.index10');
    }

    public function index11()
    {
        return view('pages.dashboards.index11');
    }

    public function index12()
    {
        return view('pages.dashboards.index12');
    }

    public function index13()
    {
        return view('pages.dashboards.index13');
    }

    public function index14()
    {
        return view('pages.dashboards.index14');
    }

    public function index15()
    {
        return view('pages.dashboards.index15');
    }

    public function index16()
    {
        return view('pages.dashboards.index16');
    }
    
}

@extends('layouts.master')

@section('styles')
    @vite('resources/assets/scss/pages/nvqf-dashboard.scss')
@endsection

@section('content')

    <!-- Start::app-content -->
    <div class="main-content app-content">
        <div class="container-fluid">

            <!-- Start::page-header -->
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2">
                <div>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item">
                            <a href="javascript:void(0);">
                                Dashboards
                            </a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">NVQS Registry</li>
                    </ol>
                </div>
            </div>
            <!-- End::page-header -->

            <!-- Welcome Banner -->
            <div class="box main-dashboard-banner overflow-hidden mb-4">
                <div class="box-body p-6">
                    <div class="grid grid-cols-12 justify-between">
                        <div class="xxl:col-span-12 col-span-12">
                            <h4 class="mb-2 font-medium text-white">Welcome to NVQS Registration and Assessment System</h4>
                            <p class="mb-0 text-white">{{ config('app.tagline', 'Human Resources Management System') }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="box mb-4">
                <div class="box-body">
                    <div class="grid grid-cols-12 gap-4 items-end">
                        <!-- Province Filter -->
                        <div class="xl:col-span-2 col-span-6">
                            <label class="form-label">Province</label>
                            <select id="filter-province" class="form-select">
                                <option value="all">All Provinces</option>
                            </select>
                        </div>
                        
                        <!-- Year Filter -->
                        <div class="xl:col-span-2 col-span-6">
                            <label class="form-label">Year</label>
                            <select id="filter-year" class="form-select">
                                <option value="all">All Years</option>
                            </select>
                        </div>
                        
                        <!-- Stream Filter -->
                        <div class="xl:col-span-2 col-span-6">
                            <label class="form-label">Stream</label>
                            <select id="filter-stream" class="form-select">
                                <option value="all">All QABs</option>
                                <option value="cbta">CBT&A</option>
                                <option value="rpl">RPL</option>
                            </select>
                        </div>
                        
                        <!-- Date -->
                        <div class="xl:col-span-3 col-span-6">
                            <label class="form-label">Date</label>
                            <input type="text" id="filter-daterange" class="form-control" placeholder="Select date">
                        </div>
                        
                        <!-- Buttons -->
                        <div class="xl:col-span-3 col-span-12 flex gap-2">
                            <button id="btn-apply-filter" class="ti-btn ti-btn-primary" style="display: none;">
                                <i class="ri-filter-3-line me-1"></i> Apply
                            </button>
                            <button id="btn-reset-filter" class="ti-btn ti-btn-light">
                                <i class="ri-refresh-line me-1"></i> Reset
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div id="filter-loading-overlay" class="fixed inset-0 z-[9999] hidden flex items-center justify-center bg-black/30" style="display: none;">
                <div class="rounded-lg bg-white dark:bg-bodybg px-6 py-4 shadow-xl border border-defaultborder dark:border-defaultborder/20 flex items-center gap-3">
                    <i class="ri-loader-4-line animate-spin text-lg text-primary"></i>
                    <span class="text-sm font-medium text-defaulttextcolor dark:text-defaulttextcolor/90">Updating dashboard...</span>
                </div>
            </div>

            <!-- Top Summary Cards Row: QAB's, Institutes, Enrollment, Assessors, Qualifications, Competencies -->
            <div class="grid grid-cols-12 gap-x-6 mb-4 dashboard-row" data-row-id="row-top-summary">
                <!-- Card 1: QAB's -->
                <div class="xxl:col-span-2 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-qabs">
                    <div class="box overflow-hidden relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-body p-0">
                            <div class="bg-success/10 rounded-lg p-4 flex flex-col items-center justify-center text-center">
                                <div class="mb-3">
                                    <i class="ri-building-3-line text-success text-4xl"></i>
                                </div>
                                <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" id="card-qabs">13</h4>
                                <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">QAB's</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Institutes -->
                <div class="xxl:col-span-2 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-institutes">
                    <div class="box overflow-hidden relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-body p-0">
                            <div class="bg-info/10 rounded-lg p-4 flex flex-col items-center justify-center text-center">
                                <div class="mb-3">
                                    <i class="ri-building-line text-info text-4xl"></i>
                                </div>
                                <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" id="card-institutes">2,115</h4>
                                <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Institutes</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Enrollment -->
                <div class="xxl:col-span-2 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-enrollment">
                    <div class="box overflow-hidden relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-body p-0">
                            <div class="bg-warning rounded-lg p-4 flex flex-col items-center justify-center text-center">
                                <div class="mb-3">
                                    <i class="ri-user-line text-white text-4xl"></i>
                                </div>
                                <h4 class="font-semibold text-2xl mb-1 text-white" id="card-enrollment">647,754</h4>
                                <p class="text-white/80 text-sm mb-0">Enrollment</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 4: Assessors -->
                <div class="xxl:col-span-2 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-assessors">
                    <div class="box overflow-hidden relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-body p-0">
                            <div class="bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 rounded-lg p-4 flex flex-col items-center justify-center text-center">
                                <div class="mb-3">
                                    <i class="ri-id-card-line text-defaulttextcolor dark:text-defaulttextcolor/70 text-4xl"></i>
                                </div>
                                <h4 class="font-semibold text-2xl mb-1 text-defaulttextcolor dark:text-defaulttextcolor/70" id="card-assessors">3,199</h4>
                                <p class="text-textmuted dark:text-textmuted/50 text-sm mb-0">Assessors</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 5: Qualifications -->
                <div class="xxl:col-span-2 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-qualifications">
                    <div class="box overflow-hidden relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-body p-0">
                            <div class="bg-danger rounded-lg p-4 flex flex-col items-center justify-center text-center">
                                <div class="mb-3">
                                    <i class="ri-book-open-line text-white text-4xl"></i>
                                </div>
                                <h4 class="font-semibold text-2xl mb-1 text-white" id="card-qualifications">414</h4>
                                <p class="text-white/80 text-sm mb-0">Qualifications</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 6: Competencies -->
                <div class="xxl:col-span-2 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-competencies">
                    <div class="box overflow-hidden relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-body p-0">
                            <div class="bg-primary rounded-lg p-4 flex flex-col items-center justify-center text-center">
                                <div class="mb-3">
                                    <i class="ri-file-list-3-line text-white text-4xl"></i>
                                </div>
                                <h4 class="font-semibold text-2xl mb-1 text-white" id="card-competencies">1,796</h4>
                                <p class="text-white/80 text-sm mb-0">Competencies</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Summary Statistics Cards Row 1: Year Wise Enrollment, Institute Province Wise, CBT&A -->
            <div class="grid grid-cols-12 gap-x-6 mb-4 dashboard-row" data-row-id="row-1">
                <!-- Card 1: Year Wise Enrollment Line Chart -->
                <div class="xxl:col-span-4 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-year-wise-enrollment">
                    <div class="box overflow-hidden main-content-card relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-header justify-between">
                            <div class="box-title">Year Wise Enrollment</div>
                        </div>
                        <div class="box-body">
                            <div id="year-wise-enrollment-chart" style="min-height: 300px;"></div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Institute Province Wise Bar Chart -->
                <div class="xxl:col-span-4 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-institute-province">
                    <div class="box overflow-hidden main-content-card relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-header justify-between">
                            <div class="box-title">Institute Province Wise</div>
                        </div>
                        <div class="box-body">
                            <div id="institute-province-chart" style="min-height: 250px;"></div>
                            <div class="text-center mt-2 text-textmuted dark:text-textmuted/50 text-sm">
                                Institutes Total: <span id="institute-province-total" class="font-medium">2,454</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 3: CBT&A with Gender Breakdown -->
                <div class="xxl:col-span-4 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-cbta">
                    <div class="box overflow-hidden main-content-card relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-header justify-between">
                            <div class="box-title flex items-center gap-2">
                                CBT&A
                                <i class="ri-pencil-line text-textmuted"></i>
                            </div>
                        </div>
                        <div class="box-body">
                            <h4 class="font-semibold text-2xl mb-4" id="cbta-total">517,099</h4>
                            
                            <!-- Male -->
                            <div class="mb-3">
                                <div class="flex items-center justify-between mb-1">
                                    <div class="flex items-center gap-2">
                                        <i class="ri-men-line text-primary"></i>
                                        <span class="text-sm font-medium">Male</span>
                                    </div>
                                    <span class="text-sm font-medium" id="cbta-male">265,253</span>
                                </div>
                                <div class="progress progress-sm" role="progressbar">
                                    <div class="progress-bar bg-success" id="cbta-male-progress" style="width: 0%"></div>
                                </div>
                            </div>
                            
                            <!-- Female -->
                            <div class="mb-3">
                                <div class="flex items-center justify-between mb-1">
                                    <div class="flex items-center gap-2">
                                        <i class="ri-women-line text-danger"></i>
                                        <span class="text-sm font-medium">Female</span>
                                    </div>
                                    <span class="text-sm font-medium" id="cbta-female">251,799</span>
                                </div>
                                <div class="progress progress-sm" role="progressbar">
                                    <div class="progress-bar bg-danger" id="cbta-female-progress" style="width: 0%"></div>
                                </div>
                            </div>
                            
                            <!-- Trans -->
                            <div class="flex items-center gap-2">
                                <div class="bg-danger/10 rounded p-1">
                                    <i class="ri-group-line text-danger"></i>
                                </div>
                                <span class="text-sm font-medium" id="cbta-trans">47</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ISCED Wise Enrollment and Assessors Row -->
            <div class="grid grid-cols-12 gap-x-6 mb-4">
                <!-- ISCED Wise Enrollment Bar Chart -->
                <div class="xxl:col-span-6 xl:col-span-6 lg:col-span-6 md:col-span-12 col-span-12">
                    <div class="box overflow-hidden main-content-card">
                        <div class="box-header justify-between">
                            <div class="box-title">ISCED Wise Enrollment</div>
                        </div>
                        <div class="box-body">
                            <div id="isced-detailed-chart" style="min-height: 350px;"></div>
                        </div>
                    </div>
                </div>

                <!-- Assessors by Province Column Chart -->
                <div class="xxl:col-span-6 xl:col-span-6 lg:col-span-6 md:col-span-12 col-span-12 dashboard-card" data-card-id="card-assessors-province">
                    <div class="box overflow-hidden main-content-card relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-header justify-between">
                            <div class="box-title">Assessors</div>
                        </div>
                        <div class="box-body">
                            <div id="assessors-province-chart" style="min-height: 350px;"></div>
                            <div class="flex flex-wrap justify-center gap-3 mt-4 text-xs">
                                <div class="flex items-center gap-1">
                                    <div class="w-3 h-3 bg-[#1e40af] rounded"></div>
                                    <span>AJK</span>
                                </div>
                                <div class="flex items-center gap-1">
                                    <div class="w-3 h-3 bg-[#1e40af] rounded"></div>
                                    <span>Baluchistan</span>
                                </div>
                                <div class="flex items-center gap-1">
                                    <div class="w-3 h-3 bg-[#3b82f6] rounded"></div>
                                    <span>GB</span>
                                </div>
                                <div class="flex items-center gap-1">
                                    <div class="w-3 h-3 bg-[#60a5fa] rounded"></div>
                                    <span>ICT</span>
                                </div>
                                <div class="flex items-center gap-1">
                                    <div class="w-3 h-3 bg-[#2563eb] rounded"></div>
                                    <span>KP</span>
                                </div>
                                <div class="flex items-center gap-1">
                                    <div class="w-3 h-3 bg-[#ff8e6f] rounded"></div>
                                    <span>Punjab</span>
                                </div>
                                <div class="flex items-center gap-1">
                                    <div class="w-3 h-3 bg-[#10b981] rounded"></div>
                                    <span>Sindh</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Summary Statistics Cards Row 2: Enrollment Distribution, CBT Assessment, RPL Assessment -->
            <div class="grid grid-cols-12 gap-x-6 mb-4 dashboard-row" data-row-id="row-2">
                <!-- Card 1: Enrollment Distribution Donut Chart -->
                <div class="xxl:col-span-4 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-enrollment-distribution">
                    <div class="box overflow-hidden main-content-card relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-header justify-between">
                            <div class="box-title" id="enrollment-distribution-title">CBT&A(0) / RPL(0)</div>
                        </div>
                        <div class="box-body">
                            <div id="enrollment-distribution-chart" style="min-height: 300px;"></div>
                            <div class="flex justify-center gap-4 mt-4">
                                <div class="flex items-center gap-2">
                                    <div class="w-4 h-4 bg-success rounded"></div>
                                    <span class="text-sm font-medium">CBT&A</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div class="w-4 h-4 bg-warning rounded"></div>
                                    <span class="text-sm font-medium">RPL</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: CBT Assessment Pie Charts -->
                <div class="xxl:col-span-4 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-cbt-assessment">
                    <div class="box overflow-hidden main-content-card relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-header justify-between">
                            <div class="box-title">CBT Assessment</div>
                        </div>
                        <div class="box-body">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <div class="text-center mb-2 text-sm font-medium">Assessment Status</div>
                                    <div id="cbt-assessment-status-chart" style="min-height: 200px;"></div>
                                </div>
                                <div>
                                    <div class="text-center mb-2 text-sm font-medium">Certificate Status</div>
                                    <div id="cbt-certificate-status-chart" style="min-height: 200px;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 3: RPL Assessment Pie Charts -->
                <div class="xxl:col-span-4 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-rpl-assessment">
                    <div class="box overflow-hidden main-content-card relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-header justify-between">
                            <div class="box-title flex items-center gap-2">
                                RPL Assessment
                                <i class="ri-sword-line text-textmuted"></i>
                            </div>
                        </div>
                        <div class="box-body">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <div class="text-center mb-2 text-sm font-medium">Assessment Status</div>
                                    <div id="rpl-assessment-status-chart" style="min-height: 200px;"></div>
                                </div>
                                <div>
                                    <div class="text-center mb-2 text-sm font-medium">Certificate Status</div>
                                    <div id="rpl-certificate-status-chart" style="min-height: 200px;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Additional Statistics Cards Row (Instructors, Dropout, CBT&A Status, RPL Status) - Row 4 -->
            <div class="grid grid-cols-12 gap-x-6 mb-4 dashboard-row" data-row-id="row-4">
                <!-- Card: Instructors -->
                <div class="xxl:col-span-3 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-instructors-stat">
                    <div class="box overflow-hidden h-full relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-body p-0 h-full">
                            <div class="bg-primary rounded-lg p-4 flex items-center justify-between h-full min-h-[120px]">
                                <div class="flex items-center gap-3">
                                    <div class="bg-white/20 rounded-lg p-2">
                                        <i class="ri-user-line text-white text-2xl"></i>
                                    </div>
                                    <div>
                                        <h4 class="text-white font-semibold text-2xl mb-0" id="card-instructors">7,565</h4>
                                        <p class="text-white/80 text-sm mb-0">Instructors</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card: Dropout -->
                <div class="xxl:col-span-3 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-dropout-stat">
                    <div class="box overflow-hidden h-full relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-body p-0 h-full">
                            <div class="bg-danger rounded-lg p-4 h-full min-h-[120px] flex flex-col justify-between">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <div class="bg-white/20 rounded-lg p-2">
                                            <i class="ri-user-unfollow-line text-white text-2xl"></i>
                                        </div>
                                        <div>
                                            <h4 class="text-white font-semibold text-2xl mb-0" id="card-dropout">14,351</h4>
                                            <p class="text-white/80 text-sm mb-0">Dropout</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-4 text-white/90 text-sm">
                                    <div class="flex items-center gap-1">
                                        <i class="ri-men-line"></i>
                                        <span id="dropout-male">9,179</span>
                                    </div>
                                    <span>-</span>
                                    <div class="flex items-center gap-1">
                                        <i class="ri-women-line"></i>
                                        <span id="dropout-female">5,167</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card: CBT&A Status -->
                <div class="xxl:col-span-3 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-cbta-status">
                    <div class="box overflow-hidden h-full relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-body p-0 h-full">
                            <div class="p-4 h-full min-h-[120px] flex flex-col justify-center">
                                <div class="flex flex-col gap-2">
                                    <div class="bg-success rounded-lg px-3 py-2 flex items-center gap-2">
                                        <i class="ri-checkbox-circle-line text-white"></i>
                                        <span class="text-white font-medium">Cmp:<span id="cbta-completed">348,873</span></span>
                                    </div>
                                    <div class="bg-danger rounded-lg px-3 py-2 flex items-center gap-2">
                                        <i class="ri-close-circle-line text-white"></i>
                                        <span class="text-white font-medium">NYC:<span id="cbta-nyc">5,890</span></span>
                                    </div>
                                    <div class="bg-warning rounded-lg px-3 py-2 flex items-center gap-2">
                                        <span class="text-white font-medium">Ab:<span id="cbta-abandoned">19,670</span></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card: RPL Status -->
                <div class="xxl:col-span-3 xl:col-span-4 lg:col-span-4 md:col-span-6 col-span-12 dashboard-card" data-card-id="card-rpl-status">
                    <div class="box overflow-hidden h-full relative">
                        <div class="card-drag-handle absolute top-2 right-2 cursor-move opacity-0 hover:opacity-100 transition-opacity z-10 bg-white dark:bg-bodybg rounded p-1 shadow-sm">
                            <i class="ri-drag-move-2-line text-textmuted text-lg"></i>
                        </div>
                        <div class="box-body p-0 h-full">
                            <div class="p-4 h-full min-h-[120px] flex flex-col justify-center">
                                <div class="flex flex-col gap-2">
                                    <div class="bg-success rounded-lg px-3 py-2 flex items-center gap-2">
                                        <i class="ri-checkbox-circle-line text-white"></i>
                                        <span class="text-white font-medium">Cmp:<span id="rpl-completed">91,906</span></span>
                                    </div>
                                    <div class="bg-danger rounded-lg px-3 py-2 flex items-center gap-2">
                                        <i class="ri-close-circle-line text-white"></i>
                                        <span class="text-white font-medium">NYC:<span id="rpl-nyc">4,322</span></span>
                                    </div>
                                    <div class="bg-warning rounded-lg px-3 py-2 flex items-center gap-2">
                                        <span class="text-white font-medium">Ab:<span id="rpl-abandoned">11,642</span></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Row 1: Male%, Female%, and Age Distribution -->
            <div class="grid grid-cols-12 gap-x-6 mb-4">
                <!-- Male% Pie Chart -->
                <div class="xxl:col-span-4 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">Male%</div>
                        </div>
                        <div class="box-body">
                            <div id="male-completion-chart" style="min-height: 250px;"></div>
                        </div>
                    </div>
                </div>

                <!-- Female% Pie Chart -->
                <div class="xxl:col-span-4 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">Female%</div>
                        </div>
                        <div class="box-body">
                            <div id="female-completion-chart" style="min-height: 250px;"></div>
                        </div>
                    </div>
                </div>

                <!-- Age Distribution Pie -->
                <div class="xxl:col-span-4 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">Age wise enrolment%</div>
                        </div>
                        <div class="box-body">
                            <div id="age-distribution-chart"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Data Tables Row -->
            <div class="grid grid-cols-12 gap-x-6 mb-4">
                <!-- Gender Wise Table -->
                <div class="xxl:col-span-6 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">Gender Wise by Province</div>
                            <div class="ti-dropdown hs-dropdown">
                                <a href="javascript:void(0);" 
                                   class="ti-btn ti-btn-light ti-btn-sm text-textmuted ti-dropdown-toggle hs-dropdown-toggle">
                                    Export <i class="ri-arrow-down-s-line"></i>
                                </a>
                                <ul class="ti-dropdown-menu hs-dropdown-menu hidden">
                                    <li><a class="ti-dropdown-item" href="javascript:void(0);">CSV</a></li>
                                    <li><a class="ti-dropdown-item" href="javascript:void(0);">Excel</a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="box-body p-0">
                            <div class="table-responsive">
                                <table class="ti-custom-table ti-custom-table-head text-nowrap">
                                    <thead>
                                        <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                            <th scope="col" class="text-start">Province</th>
                                            <th scope="col" class="text-center">Male</th>
                                            <th scope="col" class="text-center">Female</th>
                                            <th scope="col" class="text-center">Trans</th>
                                        </tr>
                                    </thead>
                                    <tbody id="gender-wise-table-body">
                                        <!-- Populated by JavaScript -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Stream Wise Table -->
                <div class="xxl:col-span-6 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">Stream Wise by Province</div>
                            <div class="ti-dropdown hs-dropdown">
                                <a href="javascript:void(0);" 
                                   class="ti-btn ti-btn-light ti-btn-sm text-textmuted ti-dropdown-toggle hs-dropdown-toggle">
                                    Export <i class="ri-arrow-down-s-line"></i>
                                </a>
                                <ul class="ti-dropdown-menu hs-dropdown-menu hidden">
                                    <li><a class="ti-dropdown-item" href="javascript:void(0);">CSV</a></li>
                                    <li><a class="ti-dropdown-item" href="javascript:void(0);">Excel</a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="box-body p-0">
                            <div class="table-responsive">
                                <table class="ti-custom-table ti-custom-table-head text-nowrap">
                                    <thead>
                                        <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                            <th scope="col" class="text-start">Province</th>
                                            <th scope="col" class="text-center">CBT&A</th>
                                            <th scope="col" class="text-center">RPL</th>
                                        </tr>
                                    </thead>
                                    <tbody id="stream-wise-table-body">
                                        <!-- Populated by JavaScript -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Row 2: Top 15 Horizontal Bars -->
            <div class="grid grid-cols-12 gap-x-6 mb-4">
                <!-- District Top 15 -->
                <div class="xxl:col-span-4 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">District Wise Enrollment (Top 15)</div>
                        </div>
                        <div class="box-body">
                            <div id="district-top15-chart"></div>
                        </div>
                    </div>
                </div>

                <!-- CBT Qualification Top 15 -->
                <div class="xxl:col-span-4 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">CBT Qualification (Top 15)</div>
                        </div>
                        <div class="box-body">
                            <div id="cbt-qualification-top15-chart"></div>
                        </div>
                    </div>
                </div>

                <!-- RPL Qualification Top 15 -->
                <div class="xxl:col-span-4 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">RPL Qualification (Top 15)</div>
                        </div>
                        <div class="box-body">
                            <div id="rpl-qualification-top15-chart"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Row 3: Status 30 Days Area Charts -->
            <div class="grid grid-cols-12 gap-x-6 mb-4">
                <!-- CBT Enrollment Status -->
                <div class="xxl:col-span-3 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">CBT Enrollment Status (last 30 days)</div>
                        </div>
                        <div class="box-body">
                            <div id="cbt-enrollment-status-chart"></div>
                        </div>
                    </div>
                </div>

                <!-- RPL Enrollment Status -->
                <div class="xxl:col-span-3 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">Enrollment RPL Status (last 30 days)</div>
                        </div>
                        <div class="box-body">
                            <div id="rpl-enrollment-status-chart"></div>
                        </div>
                    </div>
                </div>

                <!-- Modular Assessment Status -->
                <div class="xxl:col-span-3 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">Modular Assessment Status (last 30 days)</div>
                        </div>
                        <div class="box-body">
                            <div id="modular-assessment-status-chart"></div>
                        </div>
                    </div>
                </div>

                <!-- Intg Assessment Status -->
                <div class="xxl:col-span-3 col-span-12">
                    <div class="box">
                        <div class="box-header justify-between">
                            <div class="box-title">Intg Assessment Status (last 30 days)</div>
                        </div>
                        <div class="box-body">
                            <div id="intg-assessment-status-chart"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="mt-4 mb-4">
                <footer class="text-center py-4 border-t border-defaultborder dark:border-defaultborder/10">
                    <p class="text-textmuted dark:text-textmuted/50 mb-0">
                        Copyright © {{ date('Y') }}, NVQS Registry All rights reserved. 
                        <a href="/admin/login" class="text-primary hover:underline">User Login</a>
                    </p>
                </footer>
            </div>

        </div>
    </div>
    <!-- End::app-content -->

    <!-- Embed JSON Data -->
    <script>
        window.nvqfDashboardData = @json($dashboardData ?? []);
    </script>

@endsection

@section('scripts')
    
    <!-- Apex Charts JS -->
    <script src="{{asset('build/assets/libs/apexcharts/apexcharts.min.js')}}"></script>

    <!-- SortableJS for Drag and Drop -->
    <script src="{{asset('build/assets/libs/sortablejs/sortable.min.js')}}"></script>

    <!-- NVQS Dashboard JS -->
    @vite('resources/assets/js/nvqf-dashboard.js')
    
@endsection


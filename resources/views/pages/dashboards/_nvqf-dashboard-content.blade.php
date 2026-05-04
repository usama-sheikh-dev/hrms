{{-- 
    NVQS dashboard body content extracted from `pages/dashboards/nvqf-dashboard.blade.php`.
  This partial is included by the Filament dashboard view so `/admin/dashboard` can render NVQS
  without using `@extends('layouts.master')`.
--}}

{{-- Start of extracted NVQS dashboard body --}}

{{-- Top Summary Cards Row: QAB's, Institutes, Enrollment, Assessors, Qualifications, Competencies --}}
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

{{-- NOTE: This partial currently includes only the top summary row.
   If you need the full NVQS dashboard inside Filament, we should move the
   remaining content blocks from `nvqf-dashboard.blade.php` into this partial as well. --}}

{{-- End of extracted NVQS dashboard body --}}



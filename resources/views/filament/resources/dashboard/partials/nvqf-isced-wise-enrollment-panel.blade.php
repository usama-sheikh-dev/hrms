{{-- ISCED Wise Enrollment — same header pattern as Institute Registration Trends (registration-dashboard Row-2) --}}
<div class="box overflow-hidden cedefop-bar-stack h-full flex flex-col min-h-0">
    <div class="box-header justify-between flex-wrap gap-y-2 shrink-0">
        <div class="box-title flex items-center gap-2 mb-0">
            <i class="ri-line-chart-line text-primary"></i>
            ISCED Wise Enrollment
        </div>
        <div class="flex gap-1 items-center shrink-0">
            <button type="button" id="isced-view-chart" class="ti-btn ti-btn-sm ti-btn-primary" aria-pressed="true" data-view="chart">
                <i class="ri-bar-chart-horizontal-line me-1"></i> Chart
            </button>
            <button type="button" id="isced-view-table" class="ti-btn ti-btn-sm ti-btn-light" aria-pressed="false" data-view="table">
                <i class="ri-table-line me-1"></i> Table
            </button>
        </div>
    </div>
    <div class="box-body cedefop-bar-stack-body flex-1 min-h-0">
        <div class="cedefop-bar-block !pt-0 !border-b-0 !pb-0">
            <div id="isced-chart-view" class="isced-view">
                <div id="isced-detailed-chart" class="cedefop-bar-chart" style="min-height: 280px;"></div>
            </div>
            <div id="isced-table-view" class="isced-view hidden" style="max-height: 566px; overflow: auto;">
                <div class="flex justify-end mb-2">
                    <div class="ti-dropdown hs-dropdown">
                        <a href="javascript:void(0);" class="ti-btn ti-btn-light ti-btn-sm text-textmuted ti-dropdown-toggle hs-dropdown-toggle">Export <i class="ri-arrow-down-s-line"></i></a>
                        <ul class="ti-dropdown-menu hs-dropdown-menu hidden">
                            <li><a class="ti-dropdown-item nvqf-export-table" href="javascript:void(0);" data-table-id="isced-table" data-filename="isced-wise-enrollment" data-format="csv">CSV</a></li>
                            <li><a class="ti-dropdown-item nvqf-export-table" href="javascript:void(0);" data-table-id="isced-table" data-filename="isced-wise-enrollment" data-format="xls">Excel</a></li>
                        </ul>
                    </div>
                </div>
                <div class="table-responsive">
                    <table id="isced-table" class="ti-custom-table ti-custom-table-head text-nowrap">
                        <thead>
                            <tr class="border-b border-defaultborder dark:border-defaultborder/10">
                                <th scope="col" class="text-start">Category</th>
                                <th scope="col" class="text-center">Enrollment</th>
                            </tr>
                        </thead>
                        <tbody id="isced-table-body"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

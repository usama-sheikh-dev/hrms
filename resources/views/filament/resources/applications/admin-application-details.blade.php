<div id="admin-application-details-root" class="main-content app-content"
     x-data="{
        sections: @js($this->sections),
        openKey: @js(($this->sections[0]['key'] ?? null)),
        toggle(key) { 
            this.openKey = (this.openKey === key) ? null : key; 
        }
     }"
>
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-4">
            <div>
                <nav>
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                        @if($breadcrumbFrom === 'initiated')
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.initiated-applications') }}">Initiated Applications</a></li>
                        @elseif($breadcrumbFrom === 'institutes')
                            <li class="breadcrumb-item"><a href="{{ \App\Filament\Resources\Institutes\InstituteResource::getUrl('index') }}">Institutes</a></li>
                        @else
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.applications') }}">Applications</a></li>
                        @endif
                        <li class="breadcrumb-item active" aria-current="page">Application Details</li>
                    </ol>
                </nav>
            </div>
        </div>

        <!-- Summary Card -->
        <div class="grid grid-cols-12 gap-x-6 mb-4">
            <div class="col-span-12">
                <div class="box bg-gradient-to-r from-primary/10 to-primary/5 border-primary/20">
                    <div class="box-body p-4">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-full bg-primary/20 flex items-center justify-center">
                                <i class="ri-file-list-3-line text-primary text-2xl"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-lg mb-1">Complete Application Overview</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Application Sections -->
        <div class="grid grid-cols-12 gap-x-6">
            <div class="col-span-12">
                <div class="box">
                    <div class="box-header border-b border-defaultborder dark:border-defaultborder/10 pb-3 mb-4">
                        <div class="box-title text-lg font-semibold">Application Sections</div>
                        <p class="text-sm text-muted mb-0 mt-1">Click on any section to view details</p>
                    </div>
                    <div class="box-body">
                        <div class="space-y-4">
                            <template x-for="(section, index) in sections" :key="section.key">
                                <div class="border border-defaultborder dark:border-defaultborder/10 rounded-lg overflow-hidden shadow-sm hover:shadow-md transition-shadow duration-200 bg-white dark:bg-bodybg">
                                    <!-- Section Header -->
                                    <button
                                        type="button"
                                        class="w-full flex items-center justify-between p-4 text-left hover:bg-defaultbackground dark:hover:bg-bodybg transition-colors duration-150"
                                        @click="toggle(section.key)"
                                    >
                                        <div class="flex items-center gap-3 flex-1">
                                            <div class="w-10 h-10 rounded-lg bg-primary/10 dark:bg-primary/20 flex items-center justify-center flex-shrink-0">
                                                <span class="text-primary font-semibold text-sm" x-text="index + 1"></span>
                                            </div>
                                            <div class="flex-1">
                                                <h3 class="font-semibold text-base text-defaulttextcolor dark:text-white mb-0" x-text="section.title"></h3>
                                                <template x-if="section.type === 'table' && section.rows && section.rows.length > 0">
                                                    <p class="text-xs text-muted mt-1 mb-0" x-text="`${section.rows.length} record(s)`"></p>
                                                </template>
                                                <template x-if="section.type === 'fields' && section.fields && section.fields.length > 0">
                                                    <p class="text-xs text-muted mt-1 mb-0" x-text="`${section.fields.length} field(s)`"></p>
                                                </template>
                                                <template x-if="section.type === 'visit_recommendations' && section.summary">
                                                    <p class="text-xs text-muted mt-1 mb-0" x-text="section.summary"></p>
                                                </template>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs text-muted hidden sm:inline-block" x-show="openKey !== section.key">Click to expand</span>
                                            <i class="ri-arrow-down-s-line text-xl text-muted transition-transform duration-300"
                                               :class="openKey === section.key ? 'rotate-180' : ''"></i>
                                        </div>
                                    </button>

                                    <!-- Section Content -->
                                    <div x-show="openKey === section.key" 
                                         x-collapse
                                         class="border-t border-defaultborder dark:border-defaultborder/10 bg-defaultbackground dark:bg-bodybg">
                                        <div class="p-5">
                                            <!-- NAVTTC visit recommendations (structured batches + items) -->
                                            <template x-if="section.type === 'visit_recommendations'">
                                                <div class="space-y-6">
                                                    <template x-if="!section.batches || section.batches.length === 0">
                                                        <p class="text-sm text-muted mb-0" x-text="section.empty_message || 'No records.'"></p>
                                                    </template>
                                                    <template x-for="(batch, bidx) in (section.batches || [])" :key="'vrec-batch-' + bidx">
                                                        <div class="rounded-xl border border-defaultborder dark:border-defaultborder/10 bg-white dark:bg-bodybg overflow-hidden shadow-sm">
                                                            <div class="vrec-batch-header relative overflow-hidden border-b border-defaultborder/80 dark:border-defaultborder/20 bg-gradient-to-br from-defaultbackground/80 via-white to-defaultbackground/40 dark:from-bodybg dark:via-bodybg dark:to-defaultbackground/20 px-5 py-5">
                                                                <div class="relative flex w-full min-w-0 items-start gap-4">
                                                                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-defaultborder/90 dark:border-defaultborder/40 bg-white dark:bg-bodybg text-defaulttextcolor/80 dark:text-white/75 shadow-sm">
                                                                        <i class="ri-mail-send-line text-2xl leading-none"></i>
                                                                    </div>
                                                                    <div class="min-w-0 flex-1 pt-0.5">
                                                                        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 mb-1">
                                                                            <h4 class="text-lg sm:text-xl font-semibold text-defaulttextcolor dark:text-white tracking-tight mb-0 min-w-0">
                                                                                Recommendation<span x-show="(section.batches || []).length > 1" class="text-primary" x-text="' #' + (bidx + 1)"></span>
                                                                            </h4>
                                                                            <span
                                                                                class="inline-flex shrink-0 items-center gap-1 whitespace-nowrap rounded-md border px-2 py-0.5 text-[10px] sm:text-[11px] font-medium leading-tight shadow-none"
                                                                                :class="batch.batch_status === 'Completed' ? 'border-success/30 bg-success/10 text-success dark:bg-success/15' : (String(batch.batch_status || '').includes('expired') ? 'border-warning/40 bg-warning/10 text-warning dark:bg-warning/15' : 'border-info/30 bg-info/10 text-info dark:bg-info/15')"
                                                                            >
                                                                                <i class="text-xs leading-none opacity-90" :class="batch.batch_status === 'Completed' ? 'ri-checkbox-circle-fill' : (String(batch.batch_status || '').includes('expired') ? 'ri-time-fill' : 'ri-hourglass-line')"></i>
                                                                                <span x-text="batch.batch_status"></span>
                                                                            </span>
                                                                        </div>
                                                                        <p class="text-xs text-muted leading-relaxed mb-0 max-w-md" x-show="(section.batches || []).length <= 1">
                                                                            NAVTTC emailed these recommendations for the institute to address. Below are each item and when they were sent and answered.
                                                                        </p>
                                                                        <p class="text-xs text-muted leading-relaxed mb-0 max-w-md" x-show="(section.batches || []).length > 1">
                                                                            This batch was emailed to the institute; dates below show when it was sent and when their responses were received.
                                                                        </p>
                                                                    </div>
                                                                </div>
                                                                <div class="relative mt-5 grid gap-3 sm:grid-cols-2">
                                                                    <div class="flex gap-3 rounded-xl border border-defaultborder/70 dark:border-defaultborder/25 bg-white/80 dark:bg-bodybg/90 p-4 shadow-sm backdrop-blur-[2px]">
                                                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-defaultborder/80 dark:border-defaultborder/35 bg-defaultbackground/60 dark:bg-bodybg text-defaulttextcolor/70 dark:text-white/65">
                                                                            <i class="ri-calendar-schedule-line text-xl"></i>
                                                                        </div>
                                                                        <dl class="m-0 min-w-0 flex-1">
                                                                            <dt class="text-[11px] font-bold uppercase tracking-wide text-muted mb-1">Recommendation sent</dt>
                                                                            <dd class="mb-0 text-base font-semibold text-defaulttextcolor dark:text-white tabular-nums" x-text="batch.sent_at || '—'"></dd>
                                                                        </dl>
                                                                    </div>
                                                                    <div class="flex gap-3 rounded-xl border border-defaultborder/70 dark:border-defaultborder/25 bg-white/80 dark:bg-bodybg/90 p-4 shadow-sm backdrop-blur-[2px]">
                                                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-defaultborder/80 dark:border-defaultborder/35 bg-defaultbackground/60 dark:bg-bodybg text-defaulttextcolor/70 dark:text-white/65">
                                                                            <i class="ri-reply-line text-xl"></i>
                                                                        </div>
                                                                        <dl class="m-0 min-w-0 flex-1">
                                                                            <dt class="text-[11px] font-bold uppercase tracking-wide text-muted mb-1">Institute responded</dt>
                                                                            <dd class="mb-0 text-base font-semibold text-defaulttextcolor dark:text-white tabular-nums" x-text="batch.response_received_at || '—'"></dd>
                                                                        </dl>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="p-4">
                                                                <p class="text-xs font-semibold text-muted uppercase tracking-wide mb-3">Recommendations in this request</p>
                                                                <div class="overflow-x-auto -mx-4 px-4 sm:mx-0 sm:px-0">
                                                                    <div class="inline-block min-w-full align-middle">
                                                                        <div class="overflow-hidden rounded-lg border border-defaultborder dark:border-defaultborder/10">
                                                                            <table class="min-w-full divide-y divide-defaultborder dark:divide-defaultborder/10">
                                                                                <thead class="bg-defaultbackground dark:bg-bodybg">
                                                                                    <tr>
                                                                                        <th scope="col" class="px-3 py-3 text-left text-xs font-semibold text-muted uppercase tracking-wider border-b border-defaultborder dark:border-defaultborder/10 w-12">#</th>
                                                                                        <th scope="col" class="px-3 py-3 text-left text-xs font-semibold text-muted uppercase tracking-wider border-b border-defaultborder dark:border-defaultborder/10 min-w-[200px]">Instruction (what NAVTTC asked)</th>
                                                                                        <th scope="col" class="px-3 py-3 text-left text-xs font-semibold text-muted uppercase tracking-wider border-b border-defaultborder dark:border-defaultborder/10 whitespace-nowrap">Expected</th>
                                                                                        <th scope="col" class="px-3 py-3 text-left text-xs font-semibold text-muted uppercase tracking-wider border-b border-defaultborder dark:border-defaultborder/10 min-w-[180px]">Institute response</th>
                                                                                        <th scope="col" class="px-3 py-3 text-left text-xs font-semibold text-muted uppercase tracking-wider border-b border-defaultborder dark:border-defaultborder/10 whitespace-nowrap">Response at</th>
                                                                                    </tr>
                                                                                </thead>
                                                                                <tbody class="bg-white dark:bg-bodybg divide-y divide-defaultborder dark:divide-defaultborder/10">
                                                                                    <template x-if="!(batch.items || []).length">
                                                                                        <tr>
                                                                                            <td colspan="5" class="px-3 py-6 text-center text-sm text-muted">No items in this request.</td>
                                                                                        </tr>
                                                                                    </template>
                                                                                    <template x-for="(item, iidx) in (batch.items || [])" :key="'vrec-item-' + bidx + '-' + iidx">
                                                                                        <tr class="align-top hover:bg-defaultbackground/50 dark:hover:bg-bodybg transition-colors">
                                                                                            <td class="px-3 py-3 text-sm font-semibold text-primary" x-text="item.index"></td>
                                                                                            <td class="px-3 py-3 text-sm text-defaulttextcolor dark:text-white/90 whitespace-pre-wrap break-words max-w-md lg:max-w-lg" x-text="item.instruction"></td>
                                                                                            <td class="px-3 py-3 text-sm text-defaulttextcolor dark:text-white/90 whitespace-nowrap" x-text="item.expected_type"></td>
                                                                                            <td class="px-3 py-3 text-sm text-defaulttextcolor dark:text-white/90 break-words min-w-0">
                                                                                                <span x-html="item.response_html"></span>
                                                                                            </td>
                                                                                            <td class="px-3 py-3 text-sm text-defaulttextcolor dark:text-white/90 whitespace-nowrap" x-text="item.responded_at || '—'"></td>
                                                                                        </tr>
                                                                                    </template>
                                                                                </tbody>
                                                                            </table>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>

                                            <!-- Fields Display -->
                                            <template x-if="section.type === 'fields'">
                                                <div class="grid grid-cols-12 gap-4">
                                                    <template x-for="field in (section.fields || [])" :key="field.label">
                                                        <div class="col-span-12 md:col-span-6 lg:col-span-4">
                                                            <div class="bg-white dark:bg-bodybg rounded-lg p-3 border border-defaultborder dark:border-defaultborder/10 h-full flex flex-col">
                                                                <dt class="text-xs font-semibold text-muted uppercase tracking-wide mb-2 flex-shrink-0">
                                                                    <i class="ri-information-line text-primary mr-1"></i>
                                                                    <span x-text="field.label"></span>
                                                                </dt>
                                                                <dd class="text-sm font-medium text-defaulttextcolor dark:text-white/90 break-words overflow-hidden min-w-0 flex-1">
                                                                    <template x-if="field.value && (String(field.value).includes('<a') || String(field.value).includes('<'))">
                                                                        <span x-html="field.value" class="block break-words overflow-wrap-anywhere"></span>
                                                                    </template>
                                                                    <template x-if="!field.value || (!String(field.value).includes('<a') && !String(field.value).includes('<'))">
                                                                        <span class="block break-words overflow-wrap-anywhere">
                                                                            <span x-text="(field.value === null || field.value === undefined || field.value === '') ? '—' : String(field.value)"></span>
                                                                        </span>
                                                                    </template>
                                                                </dd>
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>

                                            <!-- Table Display -->
                                            <template x-if="section.type === 'table'">
                                                <div class="overflow-x-auto -mx-5 px-5">
                                                    <div class="inline-block min-w-full align-middle">
                                                        <div class="overflow-hidden rounded-lg border border-defaultborder dark:border-defaultborder/10">
                                                            <table class="min-w-full divide-y divide-defaultborder dark:divide-defaultborder/10">
                                                                <thead class="bg-defaultbackground dark:bg-bodybg">
                                                                    <tr>
                                                                        <template x-for="(col, colIndex) in (section.columns || [])" :key="colIndex">
                                                                            <th class="px-4 py-3 text-left text-xs font-semibold text-muted uppercase tracking-wider border-b border-defaultborder dark:border-defaultborder/10">
                                                                                <div class="flex items-center gap-2">
                                                                                    <i class="ri-table-line text-primary"></i>
                                                                                    <span x-text="col"></span>
                                                                                </div>
                                                                            </th>
                                                                        </template>
                                                                    </tr>
                                                                </thead>
                                                                <tbody class="bg-white dark:bg-bodybg divide-y divide-defaultborder dark:divide-defaultborder/10">
                                                                    <template x-if="!(section.rows || []).length">
                                                                        <tr>
                                                                            <td class="px-4 py-8 text-center text-muted" :colspan="(section.columns || []).length || 1">
                                                                                <div class="flex flex-col items-center gap-2">
                                                                                    <i class="ri-inbox-line text-3xl text-muted"></i>
                                                                                    <span class="text-sm">No records available</span>
                                                                                </div>
                                                                            </td>
                                                                        </tr>
                                                                    </template>
                                                                    <template x-if="(section.rows || []).length > 0">
                                                                        <template x-for="(row, idx) in (section.rows || [])" :key="idx">
                                                                            <tr class="hover:bg-defaultbackground dark:hover:bg-bodybg transition-colors duration-150">
                                                                                <template x-for="(cell, cidx) in row" :key="cidx">
                                                                                    <td class="px-4 py-3 text-sm text-defaulttextcolor dark:text-white/80 whitespace-nowrap border-b border-defaultborder dark:border-defaultborder/10 last:border-b-0">
                                                                                        <span x-text="(cell === null || cell === undefined || cell === '') ? '—' : String(cell)"></span>
                                                                                    </td>
                                                                                </template>
                                                                            </tr>
                                                                        </template>
                                                                    </template>
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <style>
    /* Custom styles for better file link appearance */
    .main-content a.text-primary {
        display: inline-block;
        align-items: center;
        gap: 0.375rem;
        padding: 0.375rem 0.75rem;
        border-radius: 0.375rem;
        background-color: rgba(59, 130, 246, 0.1);
        transition: all 0.2s;
        font-weight: 500;
        word-break: break-word;
        overflow-wrap: anywhere;
        max-width: 100%;
        line-height: 1.4;
    }
    
    .main-content a.text-primary:hover {
        background-color: rgba(59, 130, 246, 0.2);
        text-decoration: none;
        transform: translateY(-1px);
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }
    
    .main-content a.text-primary::before {
        content: '📄';
        font-size: 0.875rem;
        margin-right: 0.25rem;
    }
    
    .dark .main-content a.text-primary {
        background-color: rgba(59, 130, 246, 0.15);
    }
    
    .dark .main-content a.text-primary:hover {
        background-color: rgba(59, 130, 246, 0.25);
    }
    
    /* Ensure field value containers handle overflow */
    .main-content dd {
        word-break: break-word;
        overflow-wrap: anywhere;
        hyphens: auto;
    }
        
        /* Smooth collapse animation */
        [x-collapse] {
            transition: all 0.3s ease-in-out;
        }
        
        /* Table row hover effect */
        table tbody tr:hover {
            background-color: rgba(var(--defaultbackground-rgb), 0.5);
        }
        
        /* Dark mode adjustments */
        .dark table tbody tr:hover {
            background-color: rgba(255, 255, 255, 0.02);
        }

    /* Visit recommendation file preview (opens x-media-preview-modal) */
    .main-content button.vrec-file-preview.text-primary {
        display: inline-block;
        padding: 0.375rem 0.75rem;
        border-radius: 0.375rem;
        background-color: rgba(59, 130, 246, 0.1);
        transition: all 0.2s;
        font-weight: 500;
        line-height: 1.4;
    }
    .main-content button.vrec-file-preview.text-primary:hover {
        background-color: rgba(59, 130, 246, 0.2);
        text-decoration: none;
        transform: translateY(-1px);
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }
    .main-content button.vrec-file-preview.text-primary::before {
        content: '📄';
        font-size: 0.875rem;
        margin-right: 0.25rem;
    }
    .dark .main-content button.vrec-file-preview.text-primary {
        background-color: rgba(59, 130, 246, 0.15);
    }
    .dark .main-content button.vrec-file-preview.text-primary:hover {
        background-color: rgba(59, 130, 246, 0.25);
    }
    </style>

    <x-media-preview-modal />
    <script>
        (function () {
            var root = document.getElementById('admin-application-details-root');
            if (!root) return;
            root.addEventListener('click', function (e) {
                var btn = e.target.closest('[data-open-media-preview]');
                if (!btn) return;
                e.preventDefault();
                var path = btn.getAttribute('data-preview-path');
                var title = btn.getAttribute('data-preview-title') || 'Preview';
                if (path && typeof window.openMediaPreview === 'function') {
                    window.openMediaPreview(title, path);
                }
            });
        })();
    </script>
</div>

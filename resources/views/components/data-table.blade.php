@props([
    'title' => 'Data List',
    'searchPlaceholder' => 'Search...',
    'searchModel' => 'tableSearch',
    'recordsPerPageModel' => 'tableRecordsPerPage',
    'showCreateButton' => false,
    'createButtonText' => 'Create New',
    'createButtonUrl' => '#',
    'canCreate' => true,
])

<style>
    /* Standardized table row heights */
    .data-table-component thead tr {
        padding-top: 2px !important;
        padding-bottom: 2px !important;
    }
    
    .data-table-component thead th {
        padding-top: 0.7rem !important;
        padding-bottom: 0.7rem !important;
    }
    
    .data-table-component tbody tr {
        padding-top: 2px !important;
        padding-bottom: 2px !important;
    }
    
    .data-table-component tbody td {
        padding-top: 2px !important;
        padding-bottom: 2px !important;
    }
    
    .data-table-component tbody tr {
        cursor: pointer;
    }
    
    /* Responsive table wrapper */
    .data-table-wrapper {
        overflow-x: auto;
        overflow-y: visible;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
        scrollbar-color: rgba(156, 163, 175, 0.5) transparent;
    }
    
    .data-table-wrapper::-webkit-scrollbar {
        height: 8px;
    }
    
    .data-table-wrapper::-webkit-scrollbar-track {
        background: transparent;
        border-radius: 4px;
    }
    
    .data-table-wrapper::-webkit-scrollbar-thumb {
        background-color: rgba(156, 163, 175, 0.5);
        border-radius: 4px;
    }
    
    .data-table-wrapper::-webkit-scrollbar-thumb:hover {
        background-color: rgba(156, 163, 175, 0.7);
    }
    
    /* Ensure table maintains minimum width */
    .data-table-component {
        min-width: 100%;
        width: max-content;
    }
</style>

<div class="grid grid-cols-12 gap-6">
    <div class="col-span-12">
        <div class="box">
            <div class="box-header flex items-center justify-between">
                {{-- Title --}}
                <h5 class="box-title mb-0">{{ $title }}</h5>
                
                {{-- Search --}}
                <div class="relative w-1/2 max-w-[300px]">
                    <input 
                        type="search" 
                        wire:model.live.debounce.300ms="{{ $searchModel }}"
                        class="form-control pr-12 w-full"
                        placeholder="{{ $searchPlaceholder }}"
                        style="padding: 0.6rem 0.75rem !important;"
                    >
                </div>
            </div>
            <div class="box-body space-y-2">
                {{-- Custom Table with Horizontal Scroll --}}
                <div class="data-table-wrapper table-bordered">
                    <table class="ti-custom-table ti-striped-table ti-custom-table-hover data-table-component">
                        <thead class="bg-gray-100 dark:bg-gray-800">
                            {{ $tableHeaders }}
                        </thead>
                        <tbody>
                            {{ $tableBody }}
                        </tbody>
                    </table>
                </div>
                
                {{-- Pagination --}}
                {{ $pagination }}
            </div>
        </div>
    </div>
</div>


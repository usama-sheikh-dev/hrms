@props([
    'paginator' => null,
    'recordsPerPageModel' => 'tableRecordsPerPage',
])

@php
    $hasPages = $paginator && method_exists($paginator, 'hasPages') && $paginator->hasPages();
    $total = $paginator ? ($paginator->total() ?? 0) : 0;
@endphp

@if($hasPages || $total > 0)
    <div {{ $attributes->class(['flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mt-4 pt-4 border-t border-defaultborder dark:border-defaultborder/10', 'hrms-ref-table-pagination']) }}>
        {{-- Left Side: Showing X-Y of Z rows --}}
        <div class="text-sm text-textmuted shrink-0">
            @php
                $first = $paginator ? ($paginator->firstItem() ?? 0) : 0;
                $last = $paginator ? ($paginator->lastItem() ?? 0) : 0;
            @endphp
            Showing {{ $first }} to {{ $last }} of {{ $total }} rows
        </div>
        
        {{-- Right Side: Pagination Controls (wrap on small screens, scroll if needed) --}}
        <div class="flex flex-wrap items-center gap-2 min-w-0 overflow-x-auto overflow-y-hidden pb-1 -mb-1">
            {{-- Page Size Dropdown --}}
            <select wire:model.live="{{ $recordsPerPageModel }}" class="ti-form-select" style="width: auto; height: 2rem; padding: 0.25rem 2rem 0.25rem 0.5rem; font-size: 0.875rem; line-height: 1.5rem;">
                <option value="5">5</option>
                <option value="10">10</option>
                <option value="15">15</option>
                <option value="20">20</option>
                <option value="30">30</option>
                <option value="50">50</option>
                <option value="60">60</option>
            </select>
            
            {{-- First Button --}}
            @php
                $pageName = $paginator && method_exists($paginator, 'getPageName') ? $paginator->getPageName() : 'page';
                $onFirstPage = $paginator && method_exists($paginator, 'onFirstPage') ? $paginator->onFirstPage() : true;
            @endphp
            @if($onFirstPage)
                <button type="button" class="ti-btn ti-btn-sm bg-light text-textmuted" disabled>
                    <i class="ri-skip-back-line"></i>
                </button>
            @else
                <button type="button" wire:click="gotoPage(1, '{{ $pageName }}')" class="ti-btn ti-btn-sm ti-btn-primary">
                    <i class="ri-skip-back-line"></i>
                </button>
            @endif
            
            {{-- Previous Button --}}
            @if($onFirstPage)
                <button type="button" class="ti-btn ti-btn-sm bg-light text-textmuted" disabled>
                    <i class="ri-arrow-left-s-line"></i>
                </button>
            @else
                <button type="button" wire:click="previousPage('{{ $pageName }}')" class="ti-btn ti-btn-sm ti-btn-primary">
                    <i class="ri-arrow-left-s-line"></i>
                </button>
            @endif
            
            {{-- Page Numbers --}}
            @if($paginator && method_exists($paginator, 'currentPage'))
                @php
                    $currentPage = $paginator->currentPage();
                    $lastPage = $paginator->lastPage();
                    $startPage = max(1, $currentPage - 2);
                    $endPage = min($lastPage, $currentPage + 2);
                    $pageName = method_exists($paginator, 'getPageName') ? $paginator->getPageName() : 'page';
                @endphp
                
                @if($startPage > 1)
                    <button type="button" wire:click="gotoPage(1, '{{ $pageName }}')" class="ti-btn ti-btn-sm bg-light">
                        1
                    </button>
                    @if($startPage > 2)
                        <span class="px-2 text-textmuted">...</span>
                    @endif
                @endif
                
                @for($page = $startPage; $page <= $endPage; $page++)
                    @if($page == $currentPage)
                        <button type="button" class="ti-btn ti-btn-sm ti-btn-primary" disabled>
                            {{ $page }}
                        </button>
                    @else
                        <button type="button" wire:click="gotoPage({{ $page }}, '{{ $pageName }}')" class="ti-btn ti-btn-sm bg-light">
                            {{ $page }}
                        </button>
                    @endif
                @endfor
                
                @if($endPage < $lastPage)
                    @if($endPage < $lastPage - 1)
                        <span class="px-2 text-textmuted">...</span>
                    @endif
                    <button type="button" wire:click="gotoPage({{ $lastPage }}, '{{ $pageName }}')" class="ti-btn ti-btn-sm bg-light">
                        {{ $lastPage }}
                    </button>
                @endif
                
                {{-- Next Button --}}
                @if(method_exists($paginator, 'hasMorePages') && $paginator->hasMorePages())
                    <button type="button" wire:click="nextPage('{{ $pageName }}')" class="ti-btn ti-btn-sm ti-btn-primary">
                        <i class="ri-arrow-right-s-line"></i>
                    </button>
                @else
                    <button type="button" class="ti-btn ti-btn-sm bg-light text-textmuted" disabled>
                        <i class="ri-arrow-right-s-line"></i>
                    </button>
                @endif
                
                {{-- Last Button --}}
                @if(method_exists($paginator, 'hasMorePages') && $paginator->hasMorePages())
                    <button type="button" wire:click="gotoPage({{ $lastPage }}, '{{ $pageName }}')" class="ti-btn ti-btn-sm ti-btn-primary">
                        <i class="ri-skip-forward-line"></i>
                    </button>
                @else
                    <button type="button" class="ti-btn ti-btn-sm bg-light text-textmuted" disabled>
                        <i class="ri-skip-forward-line"></i>
                    </button>
                @endif
            @endif
        </div>
    </div>
@endif


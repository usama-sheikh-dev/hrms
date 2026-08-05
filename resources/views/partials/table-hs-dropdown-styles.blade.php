{{-- Global styles: Preline action menus inside scrollable admin tables (Livewire + filament-master) --}}
<style>
    /* Custom Actions menus: force visible while open (theme uses opacity-0 until hs-dropdown-open). */
    [data-table-actions-dropdown][data-table-actions-open] > .hs-dropdown-menu,
    [data-table-actions-dropdown][data-table-actions-open] > .ti-dropdown-menu,
    .table-actions-dropdown-menu--fixed {
        display: block !important;
        opacity: 1 !important;
        visibility: visible !important;
        z-index: 1100 !important;
        pointer-events: auto !important;
    }

    table tbody .hs-dropdown-menu {
        z-index: 1055 !important;
    }

    .table-bordered.overflow-auto {
        overflow-x: auto !important;
        overflow-y: visible !important;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
        scrollbar-color: rgba(156, 163, 175, 0.5) transparent;
        width: 100%;
    }

    .table-bordered.overflow-auto tbody {
        position: relative;
    }

    .table-bordered.overflow-auto table {
        min-width: 100%;
        width: 100%;
    }

    .table-bordered.overflow-auto::-webkit-scrollbar {
        height: 8px;
    }

    .table-bordered.overflow-auto::-webkit-scrollbar-thumb {
        background-color: rgba(156, 163, 175, 0.5);
        border-radius: 4px;
    }

    table tbody td:has(> .hs-dropdown) {
        position: relative;
        z-index: 2;
    }

    table tbody tr:has(.hs-dropdown-toggle[aria-expanded="true"]) {
        position: relative;
        z-index: 25;
    }

    @media (max-width: 768px) {
        .table-bordered.overflow-auto {
            -webkit-overflow-scrolling: touch;
        }

        .table-bordered.overflow-auto table {
            min-width: 800px;
        }

        .table-bordered.overflow-auto th,
        .table-bordered.overflow-auto td {
            padding: 0.5rem 0.75rem !important;
            font-size: 0.875rem;
        }
    }

    @media (max-width: 640px) {
        .table-bordered.overflow-auto table {
            min-width: 700px;
        }

        .table-bordered.overflow-auto th,
        .table-bordered.overflow-auto td {
            padding: 0.4rem 0.5rem !important;
            font-size: 0.8125rem;
        }
    }
</style>

{{-- Employee ESS — own house requisition records --}}
<div class="fi-hrms-shell hrms-ui-ref">
    <div class="main-content app-content">
        <div class="container-fluid">
            <x-reusable-page-breadcrumb :current="__('My house requisition')">
                <x-slot name="actions">
                    @if(filled($createUrl ?? null))
                        <a href="{{ $createUrl }}" class="ti-btn ti-btn-primary btn-wave">
                            <i class="ri-add-line me-1"></i>{{ __('Add / update requisition') }}
                        </a>
                    @endif
                </x-slot>
            </x-reusable-page-breadcrumb>

            <div class="grid grid-cols-12 gap-6">
                <x-hrms.list-data-panel :title="__('My house requisition records')" class="col-span-12">
                    <table class="ti-custom-table ti-striped-table ti-custom-table-hover mb-0 w-full">
                        <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                            <tr>
                                <th class="text-start">{{ __('Accommodation type') }}</th>
                                <th class="text-start">{{ __('Address') }}</th>
                                <th class="text-start">{{ __('Owner') }}</th>
                                <th class="text-start">{{ __('Recorded') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($records as $row)
                                <tr>
                                    <td class="text-sm">{{ $row['type'] ?? '—' }}</td>
                                    <td class="text-sm">{{ $row['address'] ?? '—' }}</td>
                                    <td class="text-sm">{{ $row['owner'] ?? '—' }}</td>
                                    <td class="text-sm text-textmuted">{{ $row['recordedAt'] ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4">
                                        <p class="text-muted mb-0">
                                            {{ __('No house requisition on file yet.') }}
                                        </p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-hrms.list-data-panel>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>

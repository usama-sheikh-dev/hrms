@props([
    'employee' => null,
    'records',
    'periodSubtitle' => '',
])

<div
    class="fixed inset-0 z-[200] flex items-center justify-center bg-black/50 p-4"
    wire:keydown.escape.window="$wire.closeEmployeeDetail()"
    wire:click="closeEmployeeDetail"
>
    <div
        class="w-full max-w-3xl rounded-xl border border-slate-200 bg-white shadow-xl overflow-hidden"
        wire:click.stop
    >
        <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4">
            <div>
                <h3 class="text-lg font-semibold text-slate-900 mb-1">{{ __('Attendance details') }}</h3>
                @if($employee)
                    <p class="text-sm text-slate-600 mb-0">
                        {{ trim($employee->firstName.' '.$employee->lastName) }}
                        <span class="text-textmuted">({{ $employee->employeeCode }})</span>
                    </p>
                @endif
                @if(filled($periodSubtitle))
                    <p class="text-xs text-textmuted mb-0 mt-1">{{ $periodSubtitle }}</p>
                @endif
            </div>
            <button
                type="button"
                class="ti-btn ti-btn-sm ti-btn-secondary btn-wave"
                wire:click="closeEmployeeDetail"
                aria-label="{{ __('Close') }}"
            >
                <i class="ri-close-line"></i>
            </button>
        </div>

        <div class="max-h-[60vh] overflow-auto">
            <table class="ti-custom-table ti-striped-table data-table-component mb-0 w-full">
                <thead class="bg-slate-50 border-b border-slate-100 sticky top-0">
                    <tr>
                        <th class="px-4 py-3 text-start">{{ __('Day') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('Check in') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('Check out') }}</th>
                        <th class="px-4 py-3 text-start">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $row)
                        <tr wire:key="att-detail-{{ $row->id }}" class="border-t border-slate-100">
                            <td class="px-4 py-3 tabular-nums">
                                {{ $row->attendanceDate?->format('D, d M Y') ?? $row->attendanceDate }}
                            </td>
                            <td class="px-4 py-3 tabular-nums">
                                {{ $row->checkInTime ? substr((string) $row->checkInTime, 0, 5) : '—' }}
                            </td>
                            <td class="px-4 py-3 tabular-nums">
                                {{ $row->checkOutTime ? substr((string) $row->checkOutTime, 0, 5) : '—' }}
                            </td>
                            <td class="px-4 py-3">
                                @include('filament.pages.hrms-reports.partials.status-badge', ['status' => $row->status])
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-slate-500">
                                {{ __('No attendance records for this period.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex justify-end border-t border-slate-100 px-5 py-4">
            <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeDetail">
                {{ __('Close') }}
            </button>
        </div>
    </div>
</div>

<?php

namespace App\Support;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;

/**
 * Sample markup for the developer component catalog preview panel.
 */
final class ComponentCatalogPreview
{
    /**
     * @return array{0: string, 1: bool} [html, usedDynamicFallback]
     */
    public static function render(string $dot): array
    {
        try {
            $specific = match ($dot) {
                'alert' => Blade::render(
                    '<x-alert type="info" message="Sample informational alert (catalog preview)." :dismissible="false" />'
                ),

                'field-info-icon' => Blade::render(
                    '<span class="inline-flex items-center gap-1">Label <x-field-info-icon text="Tooltip help text for the catalog preview." /></span>'
                ),

                'info-tooltip' => Blade::render(
                    '<span class="inline-flex items-center gap-1">Quality <x-info-tooltip dataSource="users" dateFilter="created_at" parameters="active=1" notes="Catalog preview only." /></span>'
                ),

                'reusable-text-field' => Blade::render(
                    '<div class="grid grid-cols-12 gap-4"><x-reusable-text-field label="Sample field" placeholder="Type here…" col-span="col-span-12" /></div>'
                ),

                'reusable-contact-number' => Blade::render(
                    '<div class="grid grid-cols-12 gap-4"><x-reusable-contact-number label="Contact number" col-span="col-span-12" /></div>'
                ),

                'reusable-cnic-field' => Blade::render(
                    '<div class="grid grid-cols-12 gap-4"><x-reusable-cnic-field label="CNIC" col-span="col-span-12" /></div>'
                ),

                'reusable-date-picker' => Blade::render(
                    '<div class="grid grid-cols-12 gap-4"><x-reusable-date-picker label="Date" placeholder="dd-mm-yyyy" col-span="col-span-12" /></div>'
                ),

                'reusable-checkbox-field' => Blade::render(
                    '<div class="grid grid-cols-12 gap-4"><x-reusable-checkbox-field label="I agree to the terms" col-span="col-span-12" /></div>'
                ),

                'reusable-dropdown' => Blade::render(
                    '<div class="grid grid-cols-12 gap-4"><x-reusable-dropdown label="District" placeholder="Choose…" :options="$options" col-span="col-span-12" /></div>',
                    [
                        'options' => [
                            ['id' => 1, 'name' => 'Option A'],
                            ['id' => 2, 'name' => 'Option B'],
                        ],
                    ]
                ),

                'reusable-multiselect-dropdown' => Blade::render(
                    '<div class="grid grid-cols-12 gap-4"><x-reusable-multiselect-dropdown label="Skills" placeholder="Select…" :options="$options" col-span="col-span-12" /></div>',
                    [
                        'options' => [
                            ['id' => 1, 'name' => 'Reading'],
                            ['id' => 2, 'name' => 'Writing'],
                        ],
                    ]
                ),

                'reusable-radio-group' => Blade::render(
                    '<div class="grid grid-cols-12 gap-4"><x-reusable-radio-group label="Level" :options="$options" col-span="col-span-12" /></div>',
                    [
                        'options' => [
                            ['value' => 'a', 'label' => 'Beginner'],
                            ['value' => 'b', 'label' => 'Advanced'],
                        ],
                    ]
                ),

                'reusable-file-upload' => Blade::render(
                    '<div class="grid grid-cols-12 gap-4"><x-reusable-file-upload label="Attachment" helpText="Preview only — uploads use Livewire on real forms." col-span="col-span-12" /></div>'
                ),

                'reusable-file-picker' => Blade::render(
                    '<div class="grid grid-cols-12 gap-4"><x-reusable-file-picker label="Profile photo" helpText="Catalog preview." col-span="col-span-12" /></div>'
                ),

                'reusable-save-button' => Blade::render(
                    <<<'BLADE'
<div x-data="{ isSaving: false }" class="flex flex-wrap gap-2 items-center">
    <x-reusable-save-button text="Save & Next" />
    <span class="text-xs text-muted">Alpine <code>isSaving</code> is false in this demo.</span>
</div>
BLADE
                ),

                'reusable-livewire-save-button' => Blade::render(
                    '<div class="flex flex-wrap gap-2 items-center"><x-reusable-livewire-save-button wireTarget="mount" text="Submit" type="button" /><span class="text-xs text-muted">Uses <code>wire:target=&quot;mount&quot;</code> for the loading state demo.</span></div>'
                ),

                'reusable-form-alert' => Blade::render(
                    <<<'BLADE'
<div class="w-full max-w-xl" x-data="{ alertMessage: 'Saved successfully (preview).', alertType: 'success', alertTitle: 'Done' }">
    <x-reusable-form-alert />
</div>
BLADE
                ),

                'reusable-loading-modal' => self::modalShell(
                    Blade::render('<x-reusable-loading-modal defaultMessage="Loading preview…" />'),
                    'Full-screen overlay; hidden until your JS shows this element.'
                ),

                'data-table' => Blade::render(
                    <<<'BLADE'
<x-data-table title="Catalog sample" :showCreateButton="false" searchModel="catalogTableSearch" recordsPerPageModel="catalogTableRecordsPerPage">
    <x-slot name="tableHeaders">
        <tr><th>Name</th><th>Status</th></tr>
    </x-slot>
    <x-slot name="tableBody">
        <tr><td>Example institute</td><td><span class="badge bg-success/10">Active</span></td></tr>
        <tr><td>Another row</td><td><span class="badge bg-warning/10">Pending</span></td></tr>
    </x-slot>
    <x-slot name="pagination"></x-slot>
</x-data-table>
BLADE
                ),

                'table-pagination' => Blade::render(
                    '<x-table-pagination :paginator="$p" recordsPerPageModel="catalogPaginationPerPage" />',
                    [
                        'p' => new LengthAwarePaginator(
                            collect(range(1, 10))->values()->all(),
                            47,
                            10,
                            2,
                            ['path' => url()->current()]
                        ),
                    ]
                ),

                'certificate-print-preparing-modal' => self::modalShell(
                    Blade::render('<x-certificate-print-preparing-modal />'),
                    'Shown while a certificate PDF is prepared.'
                ),

                'preparing-download-modal' => self::modalShell(
                    Blade::render('<x-preparing-download-modal />'),
                    'Shown while a download is being prepared.'
                ),

                'reusable-confirmation-modal' => self::modalShell(
                    Blade::render('<x-reusable-confirmation-modal />'),
                    'Confirm/cancel flows use browser events in the real app.'
                ),

                'score-preview-submission-modal' => self::modalShell(
                    Blade::render('<x-score-preview-submission-modal />'),
                    'Opened via JS before submitting scores.'
                ),

                'media-preview-modal' => self::modalShell(
                    Blade::render('<x-media-preview-modal />'),
                    'Call <code>window.openMediaPreview(title, urlOrPath, options)</code> to open.'
                ),

                'ocr-processing-modal' => self::modalShell(
                    Blade::render('<x-ocr-processing-modal />'),
                    'OCR verification overlay (normally driven by live events).'
                ),

                'score-preview-panel' => '<div class="alert alert-light border mb-0"><p class="mb-1 small"><strong>Note:</strong> This component only renders for users with the <code>user</code> role and valid <code>previewData</code>.</p><p class="mb-0 small text-muted">No visual output here for admins by design.</p></div>',

                default => null,
            };

            if ($specific !== null) {
                return [$specific, false];
            }

            return self::dynamicFallback($dot);
        } catch (\Throwable $e) {
            return [
                '<div class="alert alert-warning mb-0"><strong>Preview error.</strong> '.e($e->getMessage()).'</div>',
                true,
            ];
        }
    }

    /**
     * @return array{0: string, 1: true}
     */
    protected static function dynamicFallback(string $dot): array
    {
        try {
            return [
                Blade::render('<x-dynamic-component :component="$name" />', ['name' => $dot]),
                true,
            ];
        } catch (\Throwable $e) {
            return [
                '<div class="alert alert-secondary mb-0"><strong>No default preview.</strong> '.e($e->getMessage()).'</div>',
                true,
            ];
        }
    }

    protected static function modalShell(string $inner, string $hint): string
    {
        $tpl = '<div class="relative rounded border border-dashed border-defaultborder bg-bodybg/40 p-3" style="min-height: 12rem;">'
            .'<p class="small text-muted mb-2">{{ $hint }}</p>'
            .'<div class="relative overflow-auto rounded bg-white p-2" style="max-height: 28rem;">'
            .'{!! $inner !!}'
            .'</div></div>';

        return Blade::render($tpl, ['inner' => $inner, 'hint' => $hint]);
    }
}

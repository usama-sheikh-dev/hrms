<?php

namespace App\Filament\Pages;

use App\Support\ComponentCatalogPreview;
use Filament\Pages\Page;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Livewire\WithPagination;

class ComponentCatalog extends Page
{
    use WithPagination;

    protected static ?string $title = 'Reusable components';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.component-catalog';

    protected static ?string $slug = 'developer/components';

    /** @var array<int, array{dot: string, path: string, usage: string, label: string}> */
    public array $components = [];

    public ?string $selected = null;

    /** Wire models used only by the data-table preview */
    public string $catalogTableSearch = '';

    public string $catalogTableRecordsPerPage = '10';

    /** Wire model for table-pagination preview */
    public string $catalogPaginationPerPage = '10';

    public function mount(): void
    {
        $this->components = $this->scanComponents();
        $this->selected = $this->components[0]['dot'] ?? null;
    }

    public function getPreviewHtmlProperty(): string
    {
        if ($this->selected === null || $this->selected === '') {
            return '<p class="text-muted mb-0">Select a component above.</p>';
        }

        [$html] = ComponentCatalogPreview::render($this->selected);

        return $html;
    }

    public function getSelectedUsageProperty(): ?string
    {
        foreach ($this->components as $row) {
            if (($row['dot'] ?? null) === $this->selected) {
                return $row['usage'] ?? null;
            }
        }

        return null;
    }

    public function getSelectedPathProperty(): ?string
    {
        foreach ($this->components as $row) {
            if (($row['dot'] ?? null) === $this->selected) {
                return $row['path'] ?? null;
            }
        }

        return null;
    }

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public static function canAccess(): bool
    {
        return auth()->check() && auth()->user()->hasRole('admin');
    }

    /**
     * @return array<int, array{dot: string, path: string, usage: string, label: string}>
     */
    protected function scanComponents(): array
    {
        $dir = resource_path('views/components');
        if (! is_dir($dir)) {
            return [];
        }

        $out = [];
        foreach (File::allFiles($dir) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $full = $file->getPathname();
            $relative = Str::after($full, $dir.DIRECTORY_SEPARATOR);
            $relative = str_replace(['\\', '/'], '/', $relative);
            $baseName = preg_replace('/\.blade\.php$/', '', $relative);
            $segments = explode('/', $baseName);
            $dotPath = implode('.', $segments);
            $usage = '<x-'.$dotPath.' />';

            $out[] = [
                'dot' => $dotPath,
                'path' => 'resources/views/components/'.$relative,
                'usage' => $usage,
                'label' => Str::headline(str_replace(['/', '-', '_'], ' ', $baseName)),
            ];
        }

        usort($out, fn ($a, $b) => strcmp($a['usage'], $b['usage']));

        return $out;
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsKnowledgeHub\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsKnowledgeHub\Concerns\ManagesHrmsKnowledgeArticleFiles;
use App\Filament\Resources\HrmsKnowledgeHub\HrmsKnowledgeHubResource;
use App\Models\HrmsKnowledgeArticle;
use App\Support\HrmsKnowledgeHubCatalog;
use App\Support\HrmsPageAlert;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Validation\Rule;
use Livewire\WithFileUploads;

class EditHrmsKnowledgeArticle extends EditRecord
{
    use InteractsWithHrmsFilamentTheme;
    use ManagesHrmsKnowledgeArticleFiles;
    use WithFileUploads;

    protected static string $resource = HrmsKnowledgeHubResource::class;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.knowledge-hub.edit-hrms-knowledge-article';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $this->data['category'] = (string) ($this->record->category ?? '');
        $this->data['title'] = (string) ($this->record->title ?? '');
        $this->data['summary'] = (string) ($this->record->summary ?? '');
        $this->data['body'] = (string) ($this->record->body ?? '');
        $this->data['status'] = (string) ($this->record->status ?? 'draft');
        $this->data['sortOrder'] = (int) ($this->record->sortOrder ?? 0);
        $this->removedKnowledgeFileIds = [];
        $this->clearKnowledgeFileUploads();
    }

    public function form(Schema $schema): Schema
    {
        // Fields render in custom Blade (same pattern as employee / org-unit create).
        return $schema
            ->components([
                View::make('filament.resources.hrms.knowledge-hub.knowledge-article-form-fields'),
            ])
            ->columns(1);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->columns(1);
    }

    /**
     * @return array<string>
     */
    public function getPageClasses(): array
    {
        return array_merge(parent::getPageClasses(), ['hrms-knowledge-article-form']);
    }

    protected function beforeValidate(): void
    {
        $this->validate([
            'data.category' => [
                'required',
                'string',
                'max:100',
                Rule::in(array_keys(HrmsKnowledgeHubCatalog::categoryOptions(
                    isset($this->data['category']) ? (string) $this->data['category'] : null
                ))),
            ],
            'data.title' => ['required', 'string', 'max:255'],
            'data.summary' => ['nullable', 'string', 'max:500'],
            'data.body' => ['required', 'string'],
            'data.status' => ['required', Rule::in(['draft', 'published'])],
            'data.sortOrder' => ['nullable', 'integer', 'min:0'],
        ]);

        $this->validateKnowledgeFiles();
    }

    protected function afterSave(): void
    {
        HrmsPageAlert::success(__('Article updated successfully.'));

        /** @var HrmsKnowledgeArticle $article */
        $article = $this->record;
        $this->persistKnowledgeArticleFiles($article);
        $this->record->refresh();
    }

    /**
     * Required fields for Alpine "Missing:" line (employee create pattern).
     *
     * @return array<string, string> field key => label
     */
    public function getRequiredFormFieldsForMissing(): array
    {
        return [
            'category' => 'Category',
            'title' => 'Title',
            'body' => 'Content',
            'status' => 'Status',
        ];
    }

    protected function getRedirectUrl(): ?string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getSavedNotification(): ?Notification
    {
        return null;
    }

    /**
     * @return array<\Filament\Actions\Action | \Filament\Actions\ActionGroup>
     */
    protected function getFormActions(): array
    {
        return [];
    }

    public function getFormActionsContentComponent(): Component
    {
        return View::make('filament.resources.hrms.knowledge-hub.partials.knowledge-article-edit-form-footer')
            ->extraAttributes([
                'class' => 'fi-hrms-knowledge-article-form-footer w-full hidden',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $resource = static::getResource();
        $plural = $resource::getPluralModelLabel() ?? __('Knowledge Hub');
        $singular = $resource::getModelLabel() ?? __('Knowledge article');

        return [
            'pageMode' => 'edit',
            'sectionLabel' => $plural,
            'pageLabel' => __('Edit'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => __('Edit :item', ['item' => $singular]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $livewire = is_array($this->data) ? $this->data : [];

        $data['title'] = trim((string) ($livewire['title'] ?? $data['title'] ?? ''));
        $data['summary'] = trim((string) ($livewire['summary'] ?? $data['summary'] ?? ''));
        $data['body'] = trim((string) ($livewire['body'] ?? $data['body'] ?? ''));
        $data['category'] = $livewire['category'] ?? $data['category'] ?? '';
        $data['status'] = $livewire['status'] ?? $data['status'] ?? 'draft';
        $data['sortOrder'] = (int) ($livewire['sortOrder'] ?? $data['sortOrder'] ?? 0);

        if (($data['status'] ?? '') === 'published' && blank($this->record->publishedAt)) {
            $data['publishedAt'] = now();
        }

        if (($data['status'] ?? '') === 'draft') {
            $data['publishedAt'] = null;
        }

        return $data;
    }
}

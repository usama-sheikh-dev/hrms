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
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Livewire\WithFileUploads;

class CreateHrmsKnowledgeArticle extends CreateRecord
{
    use InteractsWithHrmsFilamentTheme;
    use ManagesHrmsKnowledgeArticleFiles;
    use WithFileUploads;

    protected static string $resource = HrmsKnowledgeHubResource::class;

    protected static bool $canCreateAnother = false;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.knowledge-hub.create-hrms-knowledge-article';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function mount(): void
    {
        parent::mount();

        $this->data['category'] = $this->data['category'] ?? '';
        $this->data['title'] = $this->data['title'] ?? '';
        $this->data['summary'] = $this->data['summary'] ?? '';
        $this->data['body'] = $this->data['body'] ?? '';
        $this->data['status'] = $this->data['status'] ?? '';
        $this->data['sortOrder'] = $this->data['sortOrder'] ?? 0;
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

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getCreatedNotification(): ?Notification
    {
        return null;
    }

    protected function afterCreate(): void
    {
        HrmsPageAlert::success(__('Article saved successfully.'));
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
        return View::make('filament.resources.hrms.knowledge-hub.partials.knowledge-article-create-form-footer')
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
            'pageMode' => 'create',
            'sectionLabel' => $plural,
            'pageLabel' => __('Create'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => __('Create :item', ['item' => $singular]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $merged = array_merge($data, is_array($this->data) ? $this->data : []);
        $merged = $this->normalizePublishFields($merged);
        $merged['createdByUserId'] = auth()->user()?->getAttribute('loginId');

        /** @var HrmsKnowledgeArticle $article */
        $article = static::getModel()::query()->create($merged);
        $this->persistKnowledgeArticleFiles($article);

        return $article;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['title'] = trim((string) ($data['title'] ?? $this->data['title'] ?? ''));
        $data['summary'] = trim((string) ($data['summary'] ?? $this->data['summary'] ?? ''));
        $data['body'] = trim((string) ($data['body'] ?? $this->data['body'] ?? ''));
        $data['category'] = $this->data['category'] ?? $data['category'] ?? '';
        $data['status'] = $this->data['status'] ?? $data['status'] ?? 'draft';
        $data['sortOrder'] = (int) ($this->data['sortOrder'] ?? $data['sortOrder'] ?? 0);

        return $this->normalizePublishFields($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizePublishFields(array $data): array
    {
        if (($data['status'] ?? '') === 'published' && blank($data['publishedAt'] ?? null)) {
            $data['publishedAt'] = now();
        }

        if (($data['status'] ?? '') === 'draft') {
            $data['publishedAt'] = null;
        }

        return $data;
    }
}

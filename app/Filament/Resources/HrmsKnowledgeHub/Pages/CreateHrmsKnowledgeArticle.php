<?php

declare(strict_types=1);

namespace App\Filament\Resources\HrmsKnowledgeHub\Pages;

use App\Filament\Resources\Concerns\InteractsWithHrmsFilamentTheme;
use App\Filament\Resources\HrmsKnowledgeHub\HrmsKnowledgeHubResource;
use App\Filament\Resources\HrmsKnowledgeHub\Schemas\HrmsKnowledgeArticleForm;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Database\Eloquent\Model;

class CreateHrmsKnowledgeArticle extends CreateRecord
{
    use InteractsWithHrmsFilamentTheme;

    protected static string $resource = HrmsKnowledgeHubResource::class;

    protected static bool $canCreateAnother = false;

    public static string|Alignment $formActionsAlignment = Alignment::End;

    protected string $view = 'filament.resources.hrms.hrms-form-page';

    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->columns(1);
    }

    public function form(Schema $schema): Schema
    {
        return HrmsKnowledgeArticleForm::configure($schema);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('Article saved successfully.'))
            ->seconds(6);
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
                'class' => 'fi-hrms-knowledge-article-form-footer w-full',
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
            'sectionLabel' => $plural,
            'pageLabel' => __('Create'),
            'listUrl' => $resource::getUrl('index'),
            'boxTitle' => __('Create :item', ['item' => $singular]),
            'backLabel' => __('Back to :list', ['list' => $plural]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $data = $this->normalizePublishFields($data);
        $data['createdByUserId'] = auth()->user()?->getAttribute('loginId');

        return static::getModel()::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['title'] = trim((string) ($data['title'] ?? ''));
        $data['summary'] = trim((string) ($data['summary'] ?? ''));
        $data['body'] = trim((string) ($data['body'] ?? ''));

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

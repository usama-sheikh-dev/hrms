<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HrmsKnowledgeArticleFileStorage;
use App\Support\HrmsKnowledgeHubCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class HrmsKnowledgeArticle extends Model
{
    protected $table = 'hrms_knowledge_articles';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'title',
        'categoryId',
        'summary',
        'body',
        'status',
        'publishedAt',
        'sortOrder',
        'createdByUserId',
        'attachments',
    ];

    protected function casts(): array
    {
        return [
            'categoryId' => 'integer',
            'publishedAt' => 'datetime',
            'sortOrder' => 'integer',
            'createdByUserId' => 'integer',
            'attachments' => 'array',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(HrmsKnowledgeArticleCategory::class, 'categoryId');
    }

    /**
     * Sorted attachment metadata from the JSON column (PDF bytes stay on the public disk).
     *
     * @return Attribute<Collection<int, object{id: string, fileName: string, filePath: string, sortOrder: int, uploadedBy: int|null}>, never>
     */
    protected function files(): Attribute
    {
        return Attribute::get(function (): Collection {
            $rows = is_array($this->attachments) ? $this->attachments : [];

            return collect($rows)
                ->filter(static fn ($row) => is_array($row) && filled($row['filePath'] ?? null))
                ->map(static fn (array $row) => (object) [
                    'id' => (string) ($row['id'] ?? ''),
                    'fileName' => (string) ($row['fileName'] ?? ''),
                    'filePath' => (string) ($row['filePath'] ?? ''),
                    'sortOrder' => (int) ($row['sortOrder'] ?? 0),
                    'uploadedBy' => array_key_exists('uploadedBy', $row) && $row['uploadedBy'] !== null
                        ? (int) $row['uploadedBy']
                        : null,
                ])
                ->sortBy([
                    static fn (object $row) => $row->sortOrder,
                    static fn (object $row) => $row->id,
                ])
                ->values();
        });
    }

    protected static function booted(): void
    {
        static::deleting(function (HrmsKnowledgeArticle $article): void {
            HrmsKnowledgeArticleFileStorage::deleteAllForArticle($article);
        });
    }

    /**
     * @param  Builder<HrmsKnowledgeArticle>  $query
     * @return Builder<HrmsKnowledgeArticle>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', 'published')
            ->whereNotNull('publishedAt')
            ->where('publishedAt', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->status === 'published'
            && $this->publishedAt !== null
            && $this->publishedAt->lte(now());
    }

    public function categoryName(): string
    {
        return trim((string) ($this->category?->name ?? ''));
    }

    public function categoryLabel(): string
    {
        $name = $this->categoryName();

        return $name !== '' ? HrmsKnowledgeHubCatalog::categoryLabel($name) : '—';
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\HrmsKnowledgeHubCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class HrmsKnowledgeArticle extends Model
{
    protected $table = 'hrms_knowledge_articles';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'title',
        'category',
        'summary',
        'body',
        'status',
        'publishedAt',
        'sortOrder',
        'createdByUserId',
    ];

    protected function casts(): array
    {
        return [
            'publishedAt' => 'datetime',
            'sortOrder' => 'integer',
            'createdByUserId' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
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

    public function categoryLabel(): string
    {
        return HrmsKnowledgeHubCatalog::categoryLabel($this->category);
    }
}

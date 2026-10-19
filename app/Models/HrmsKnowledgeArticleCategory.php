<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class HrmsKnowledgeArticleCategory extends Model
{
    protected $table = 'hrms_knowledge_articles_categories';

    public static $snakeAttributes = false;

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'name',
        'sortOrder',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'sortOrder' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public static function tableReady(): bool
    {
        return Schema::hasTable('hrms_knowledge_articles_categories');
    }

    /**
     * Dropdown options: name => name (matches varchar storage on hrms_knowledge_articles.category).
     *
     * @return array<string, string>
     */
    public static function selectOptions(?string $includeName = null): array
    {
        if (! self::tableReady()) {
            return [];
        }

        $options = static::query()
            ->active()
            ->orderBy('sortOrder')
            ->orderBy('name')
            ->pluck('name', 'name')
            ->mapWithKeys(fn ($name): array => [(string) $name => (string) $name])
            ->all();

        $includeName = filled($includeName) ? trim((string) $includeName) : '';
        if ($includeName !== '' && ! array_key_exists($includeName, $options)) {
            $options = [$includeName => $includeName] + $options;
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    public static function activeNames(): array
    {
        return array_keys(self::selectOptions());
    }
}

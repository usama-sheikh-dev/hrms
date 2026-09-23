<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmsKnowledgeArticleFile extends Model
{
    protected $table = 'hrms_knowledge_article_files';

    public static $snakeAttributes = false;

    const CREATED_AT = 'createdAt';

    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'knowledgeArticleId',
        'fileName',
        'filePath',
        'sortOrder',
        'uploadedBy',
    ];

    protected function casts(): array
    {
        return [
            'knowledgeArticleId' => 'integer',
            'sortOrder' => 'integer',
            'uploadedBy' => 'integer',
            'createdAt' => 'datetime',
            'updatedAt' => 'datetime',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(HrmsKnowledgeArticle::class, 'knowledgeArticleId');
    }
}

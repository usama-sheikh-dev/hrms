<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * hrms_knowledge_article_files is unused: attachment metadata now lives on
     * hrms_knowledge_articles.attachments (JSON). Copy any legacy rows first.
     */
    public function up(): void
    {
        if (Schema::hasTable('hrms_knowledge_article_files')
            && Schema::hasTable('hrms_knowledge_articles')
            && Schema::hasColumn('hrms_knowledge_articles', 'attachments')
        ) {
            $grouped = DB::table('hrms_knowledge_article_files')
                ->orderBy('knowledgeArticleId')
                ->orderBy('sortOrder')
                ->orderBy('id')
                ->get()
                ->groupBy('knowledgeArticleId');

            foreach ($grouped as $articleId => $rows) {
                $existing = DB::table('hrms_knowledge_articles')
                    ->where('id', $articleId)
                    ->value('attachments');

                $attachments = [];
                if (is_string($existing) && $existing !== '') {
                    $decoded = json_decode($existing, true);
                    if (is_array($decoded)) {
                        $attachments = $decoded;
                    }
                } elseif (is_array($existing)) {
                    $attachments = $existing;
                }

                foreach ($rows as $row) {
                    $attachments[] = [
                        'id' => (string) $row->id,
                        'fileName' => (string) $row->fileName,
                        'filePath' => (string) $row->filePath,
                        'sortOrder' => (int) $row->sortOrder,
                        'uploadedBy' => $row->uploadedBy !== null ? (int) $row->uploadedBy : null,
                    ];
                }

                DB::table('hrms_knowledge_articles')
                    ->where('id', $articleId)
                    ->update([
                        'attachments' => json_encode(array_values($attachments)),
                    ]);
            }
        }

        Schema::dropIfExists('hrms_knowledge_article_files');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('hrms_knowledge_article_files')) {
            return;
        }

        if (! Schema::hasTable('hrms_knowledge_articles')) {
            return;
        }

        Schema::create('hrms_knowledge_article_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('knowledgeArticleId')
                ->constrained('hrms_knowledge_articles')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('fileName', 255);
            $table->string('filePath', 500);
            $table->unsignedInteger('sortOrder')->default(0);
            $table->integer('uploadedBy')->nullable()->comment('login.loginId');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->index(['knowledgeArticleId', 'sortOrder']);
        });

        if (! Schema::hasColumn('hrms_knowledge_articles', 'attachments')) {
            return;
        }

        $articles = DB::table('hrms_knowledge_articles')
            ->whereNotNull('attachments')
            ->get(['id', 'attachments']);

        foreach ($articles as $article) {
            $rows = is_string($article->attachments)
                ? json_decode($article->attachments, true)
                : $article->attachments;

            if (! is_array($rows)) {
                continue;
            }

            foreach ($rows as $index => $row) {
                if (! is_array($row) || blank($row['filePath'] ?? null)) {
                    continue;
                }

                DB::table('hrms_knowledge_article_files')->insert([
                    'knowledgeArticleId' => (int) $article->id,
                    'fileName' => (string) ($row['fileName'] ?? 'file.pdf'),
                    'filePath' => (string) $row['filePath'],
                    'sortOrder' => (int) ($row['sortOrder'] ?? $index),
                    'uploadedBy' => array_key_exists('uploadedBy', $row) && $row['uploadedBy'] !== null
                        ? (int) $row['uploadedBy']
                        : null,
                ]);
            }
        }
    }
};

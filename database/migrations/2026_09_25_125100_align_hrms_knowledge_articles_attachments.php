<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Align DBs that already ran the older Knowledge Hub migrations:
 * - articles table without `attachments`
 * - separate `hrms_knowledge_article_files` table (migration later removed from the repo)
 *
 * Fresh installs already get `attachments` from create_hrms_knowledge_articles_table.
 */
return new class extends Migration
{
    private const FILES_MIGRATION = '2026_09_22_170000_create_hrms_knowledge_article_files_table';

    public function up(): void
    {
        if (! Schema::hasTable('hrms_knowledge_articles')) {
            return;
        }

        if (! Schema::hasColumn('hrms_knowledge_articles', 'attachments')) {
            Schema::table('hrms_knowledge_articles', function (Blueprint $table) {
                $table->json('attachments')->nullable()->after('createdByUserId');
            });
        }

        $this->migrateFilesTableIntoAttachmentsJson();

        if (Schema::hasTable('hrms_knowledge_article_files')) {
            Schema::drop('hrms_knowledge_article_files');
        }

        // Stale batch entry from the deleted files-table migration.
        if (Schema::hasTable('migrations')) {
            DB::table('migrations')->where('migration', self::FILES_MIGRATION)->delete();
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_knowledge_articles')) {
            return;
        }

        if (! Schema::hasTable('hrms_knowledge_article_files')) {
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
        }

        $this->restoreFilesTableFromAttachmentsJson();

        if (Schema::hasColumn('hrms_knowledge_articles', 'attachments')) {
            Schema::table('hrms_knowledge_articles', function (Blueprint $table) {
                $table->dropColumn('attachments');
            });
        }
    }

    private function migrateFilesTableIntoAttachmentsJson(): void
    {
        if (! Schema::hasTable('hrms_knowledge_article_files')) {
            return;
        }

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

    private function restoreFilesTableFromAttachmentsJson(): void
    {
        if (! Schema::hasTable('hrms_knowledge_article_files')
            || ! Schema::hasColumn('hrms_knowledge_articles', 'attachments')
        ) {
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

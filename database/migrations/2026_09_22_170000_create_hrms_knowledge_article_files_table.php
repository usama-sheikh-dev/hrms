<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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

    public function down(): void
    {
        Schema::dropIfExists('hrms_knowledge_article_files');
    }
};

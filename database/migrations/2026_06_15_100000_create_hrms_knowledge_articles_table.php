<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hrms_knowledge_articles', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->string('category', 64)->default('policy');
            $table->text('summary')->nullable();
            $table->longText('body');
            $table->string('status', 16)->default('draft');
            $table->timestamp('publishedAt')->nullable();
            $table->unsignedInteger('sortOrder')->default(0);
            $table->unsignedBigInteger('createdByUserId')->nullable();
            $table->json('attachments')->nullable();
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->index(['status', 'publishedAt']);
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_knowledge_articles');
    }
};

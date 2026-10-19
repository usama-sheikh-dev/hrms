<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_knowledge_articles_categories')) {
            return;
        }

        Schema::create('hrms_knowledge_articles_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->unsignedInteger('sortOrder')->default(0);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->unique('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_knowledge_articles_categories');
    }
};

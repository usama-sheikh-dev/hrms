<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Knowledge article PDFs are stored as JSON metadata on the article row
     * (disk paths under public storage), replacing the old files table.
     */
    public function up(): void
    {
        if (! Schema::hasTable('hrms_knowledge_articles')) {
            return;
        }

        Schema::table('hrms_knowledge_articles', function (Blueprint $table) {
            if (! Schema::hasColumn('hrms_knowledge_articles', 'attachments')) {
                $table->json('attachments')->nullable()->after('createdByUserId');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('hrms_knowledge_articles')) {
            return;
        }

        Schema::table('hrms_knowledge_articles', function (Blueprint $table) {
            if (Schema::hasColumn('hrms_knowledge_articles', 'attachments')) {
                $table->dropColumn('attachments');
            }
        });
    }
};

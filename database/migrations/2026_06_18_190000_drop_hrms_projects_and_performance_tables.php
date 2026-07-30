<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var list<string> */
    private const PERFORMANCE_TABLES = [
        'hrms_performance_feedback',
        'hrms_performance_goals',
        'hrms_performance_reviews',
        'hrms_performence_feedback',
        'hrms_performence_goals',
        'hrms_performence_review',
    ];

    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        if (Schema::hasTable('hrms_employees') && Schema::hasColumn('hrms_employees', 'projectId')) {
            Schema::table('hrms_employees', function (Blueprint $table): void {
                $table->dropForeign(['projectId']);
                $table->dropColumn('projectId');
            });
        }

        Schema::dropIfExists('hrms_projects');

        foreach (self::PERFORMANCE_TABLES as $table) {
            Schema::dropIfExists($table);
        }

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        //
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_training_programs')) {
            return;
        }

        Schema::table('hrms_training_programs', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_training_programs', 'capacity')) {
                $table->unsignedSmallInteger('capacity')->default(25)->after('durationHours');
            }
            if (! Schema::hasColumn('hrms_training_programs', 'provider')) {
                $table->string('provider', 150)->nullable()->after('title');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_training_programs')) {
            return;
        }

        Schema::table('hrms_training_programs', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_training_programs', 'capacity')) {
                $table->dropColumn('capacity');
            }
            if (Schema::hasColumn('hrms_training_programs', 'provider')) {
                $table->dropColumn('provider');
            }
        });
    }
};

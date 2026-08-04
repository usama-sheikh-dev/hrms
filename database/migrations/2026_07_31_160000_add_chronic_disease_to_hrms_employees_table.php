<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        Schema::table('hrms_employees', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_employees', 'chronicDisease')) {
                $table->string('chronicDisease', 255)->nullable()->after('bloodGroup');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        if (Schema::hasColumn('hrms_employees', 'chronicDisease')) {
            Schema::table('hrms_employees', function (Blueprint $table): void {
                $table->dropColumn('chronicDisease');
            });
        }
    }
};

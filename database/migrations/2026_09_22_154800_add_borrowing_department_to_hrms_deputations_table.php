<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hrms_deputations', function (Blueprint $table): void {
            if (! Schema::hasColumn('hrms_deputations', 'borrowingDepartment')) {
                $table->string('borrowingDepartment', 255)->nullable()->after('parentOffice');
            }
        });
    }

    public function down(): void
    {
        Schema::table('hrms_deputations', function (Blueprint $table): void {
            if (Schema::hasColumn('hrms_deputations', 'borrowingDepartment')) {
                $table->dropColumn('borrowingDepartment');
            }
        });
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        if (Schema::hasTable('hrms_employee_postings') && Schema::hasColumn('hrms_employee_postings', 'parentOrgId')) {
            Schema::table('hrms_employee_postings', function (Blueprint $table): void {
                try {
                    $table->dropForeign(['parentOrgId']);
                } catch (\Throwable) {
                    //
                }
                $table->dropColumn('parentOrgId');
            });
        }

        Schema::dropIfExists('hrms_external_depts');

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        //
    }
};

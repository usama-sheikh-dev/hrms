<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('hrms_interviews');
        Schema::dropIfExists('hrms_job_applications');
        Schema::dropIfExists('hrms_candidates');
    }

    public function down(): void
    {
        //
    }
};

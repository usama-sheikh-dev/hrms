<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('hrms_employee_onboarding');
        Schema::dropIfExists('hrms_onboarding_tasks');
    }

    public function down(): void
    {
        //
    }
};

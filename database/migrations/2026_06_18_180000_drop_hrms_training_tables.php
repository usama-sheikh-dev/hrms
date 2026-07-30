<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('hrms_training_enrollments');
        Schema::dropIfExists('hrms_training_sessions');
        Schema::dropIfExists('hrms_training_programs');
        Schema::dropIfExists('hrms_training_courses');
        Schema::dropIfExists('hrms_employee_training_records');

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        //
    }
};

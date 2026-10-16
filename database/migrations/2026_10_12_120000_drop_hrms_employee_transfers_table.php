<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('hrms_employee_transfers');
    }

    public function down(): void
    {
        // Table was removed with the Transfer feature; restore via historical migrations if needed.
    }
};

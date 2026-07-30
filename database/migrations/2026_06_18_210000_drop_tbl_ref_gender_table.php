<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;

/**
 * Historically tried to drop tbl_ref_gender for HRMS cleanup.
 * That table is shared platform reference data and still has foreign keys
 * from other modules — dropping it fails with errno 1451.
 * Keep as a no-op so migrate can proceed.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Intentionally left blank — do not drop shared tbl_ref_gender.
    }

    public function down(): void
    {
        //
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Requisitions and contracts tables removed — no UI or API consumers.
    }

    public function down(): void
    {
        //
    }
};

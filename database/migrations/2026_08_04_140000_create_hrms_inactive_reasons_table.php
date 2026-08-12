<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_inactive_reasons')) {
            return;
        }

        Schema::create('hrms_inactive_reasons', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150)->unique();
            $table->boolean('requiresOtherDetail')->default(false);
            $table->boolean('requiresDeputation')->default(false);
            $table->unsignedInteger('sortOrder')->default(0);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->useCurrent()->useCurrentOnUpdate();

            $table->index(['status', 'sortOrder']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_inactive_reasons');
    }
};

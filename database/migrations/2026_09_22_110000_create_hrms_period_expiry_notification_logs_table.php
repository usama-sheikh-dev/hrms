<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hrms_period_expiry_notification_logs')) {
            return;
        }

        Schema::create('hrms_period_expiry_notification_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('employeeId')->index();
            $table->date('endDate');
            $table->unsignedSmallInteger('milestoneDays');
            $table->string('periodKind', 32);
            $table->string('audience', 16)->default('all');
            $table->timestamp('sentAt')->nullable();
            $table->timestamps();

            $table->unique(
                ['employeeId', 'endDate', 'milestoneDays', 'audience'],
                'hrms_period_expiry_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrms_period_expiry_notification_logs');
    }
};

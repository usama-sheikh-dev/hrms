<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('email_activity_logs')) {
            return;
        }

        Schema::create('email_activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('queue_job_uuid', 80)->unique();
            $table->string('email_type', 64)->nullable()->index();
            $table->string('subject');
            $table->string('from_address')->nullable();
            $table->string('from_name')->nullable();
            $table->string('to_address');
            $table->json('recipients_json')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable()->index();
            $table->timestamp('failed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->string('mailable_class')->nullable();
            $table->string('job_class')->nullable();
            $table->nullableMorphs('related');
            $table->integer('institute_id')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_activity_logs');
    }
};

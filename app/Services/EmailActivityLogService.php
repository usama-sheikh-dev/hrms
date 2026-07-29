<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\EmailActivityLog;
use Illuminate\Contracts\Queue\Job as QueueJobContract;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Queued-mail activity tracking (ported from registration_sys).
 */
class EmailActivityLogService
{
    /**
     * @return array{from_address: ?string, from_name: ?string}
     */
    public function mailFromDefaults(): array
    {
        return [
            'from_address' => Config::get('mail.from.address'),
            'from_name' => Config::get('mail.from.name'),
        ];
    }

    public function subjectFromMailable(Mailable $mailable): string
    {
        if (method_exists($mailable, 'envelope')) {
            $subject = $mailable->envelope()->subject ?? '';

            return $subject !== '' ? $subject : '(no subject)';
        }

        $mailable->build();

        return $mailable->subject ?? '(no subject)';
    }

    public function resolveQueueUuid(?object $queueJob, ?string $dedupeSuffix = null): string
    {
        $base = null;
        if ($queueJob instanceof QueueJobContract && method_exists($queueJob, 'uuid')) {
            $base = $queueJob->uuid();
        }
        if ($base === null || $base === '') {
            $base = (string) Str::uuid();
        }

        return $dedupeSuffix !== null && $dedupeSuffix !== ''
            ? $base.':'.$dedupeSuffix
            : $base;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function registerPending(string $uuid, array $context): void
    {
        if (! $this->tableReady()) {
            return;
        }

        if (EmailActivityLog::query()->where('queue_job_uuid', $uuid)->exists()) {
            return;
        }

        EmailActivityLog::query()->create(array_merge($this->mailFromDefaults(), $context, [
            'queue_job_uuid' => $uuid,
            'status' => EmailActivityLog::STATUS_PENDING,
            'queued_at' => now(),
        ]));
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function runTracked(?object $queueJob, callable $send, array $context, ?string $dedupeSuffix = null, ?string $preRegisteredUuid = null): void
    {
        if (! $this->tableReady()) {
            $send();

            return;
        }

        $uuid = $preRegisteredUuid ?? $this->resolveQueueUuid($queueJob, $dedupeSuffix);
        $defaults = array_merge($this->mailFromDefaults(), $context);

        $log = EmailActivityLog::query()->firstOrNew(['queue_job_uuid' => $uuid]);

        if ($log->exists && $log->status === EmailActivityLog::STATUS_SENT) {
            return;
        }

        $log->fill(array_merge($defaults, [
            'status' => EmailActivityLog::STATUS_PENDING,
            'queued_at' => $log->queued_at ?? now(),
            'sent_at' => null,
            'failed_at' => null,
            'error_message' => null,
        ]));
        $log->queue_job_uuid = $uuid;
        $log->save();

        try {
            $send();
            $log->update([
                'status' => EmailActivityLog::STATUS_SENT,
                'sent_at' => now(),
            ]);
        } catch (\Throwable $e) {
            if (
                $queueJob instanceof QueueJobContract
                && $this->isSmtpProviderRateLimited($e)
            ) {
                $delay = (int) config('hrms_notifications.mail_smtp_rate_limit_release_seconds', 7200);
                $note = 'SMTP rate limit or sending quota — job requeued (retry in '.$delay.'s). '
                    .'Upgrade your mail provider plan or wait for quota reset. Raw: '
                    .Str::limit($e->getMessage(), 500);

                $log->update([
                    'status' => EmailActivityLog::STATUS_PENDING,
                    'failed_at' => null,
                    'error_message' => $note,
                ]);

                Log::warning('mail.smtp_rate_limited', [
                    'queue_job_uuid' => $uuid,
                    'delay_seconds' => $delay,
                ]);

                $queueJob->release($delay);

                return;
            }

            $log->update([
                'status' => EmailActivityLog::STATUS_FAILED,
                'failed_at' => now(),
                'error_message' => Str::limit($e->getMessage(), 2000),
            ]);

            throw $e;
        }
    }

    private function isSmtpProviderRateLimited(\Throwable $e): bool
    {
        $msg = strtolower($e->getMessage());

        if (str_contains($msg, 'email limit') || str_contains($msg, 'sending limit')) {
            return true;
        }

        if (str_contains($msg, '535') && (str_contains($msg, 'limit') || str_contains($msg, 'quota'))) {
            return true;
        }

        if (str_contains($msg, '452') && str_contains($msg, 'insufficient system storage')) {
            return true;
        }

        return false;
    }

    private function tableReady(): bool
    {
        try {
            return Schema::hasTable('email_activity_logs');
        } catch (\Throwable) {
            return false;
        }
    }
}

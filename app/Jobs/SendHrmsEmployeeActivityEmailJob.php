<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Jobs\Concerns\UsesHrmsMailQueue;
use App\Mail\HrmsEmployeeActivityMail;
use App\Services\EmailActivityLogService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SendHrmsEmployeeActivityEmailJob implements ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;
    use UsesHrmsMailQueue;

    public ?string $emailActivityLogUuid = null;

    public function __construct(
        public string $toEmail,
        public HrmsEmployeeActivityMail $mail,
        public string $emailType,
        public ?int $relatedEmployeeId = null,
    ) {
        $this->onQueue(config('hrms_notifications.mail_queue_name', 'default'));

        $email = trim($this->toEmail);
        if ($email === '') {
            return;
        }

        $logger = app(EmailActivityLogService::class);
        $this->emailActivityLogUuid = (string) Str::uuid();
        $logger->registerPending($this->emailActivityLogUuid, [
            'email_type' => $this->emailType,
            'subject' => $logger->subjectFromMailable($this->mail),
            'to_address' => $email,
            'mailable_class' => HrmsEmployeeActivityMail::class,
            'job_class' => static::class,
            'related_type' => $this->relatedEmployeeId ? 'App\\Models\\HrmsEmployee' : null,
            'related_id' => $this->relatedEmployeeId,
        ]);
    }

    public function handle(): void
    {
        $email = trim($this->toEmail);
        if ($email === '') {
            return;
        }

        $sleep = (int) config('hrms_notifications.mail_sleep_seconds_before_send', 2);
        if ($sleep > 0) {
            sleep($sleep);
        }

        $mail = $this->mail;
        $logger = app(EmailActivityLogService::class);
        $subject = $logger->subjectFromMailable($mail);

        $logger->runTracked($this->job, function () use ($email, $mail): void {
            Mail::to($email)->send($mail);
        }, [
            'email_type' => $this->emailType,
            'subject' => $subject,
            'to_address' => $email,
            'mailable_class' => HrmsEmployeeActivityMail::class,
            'job_class' => static::class,
            'related_type' => $this->relatedEmployeeId ? 'App\\Models\\HrmsEmployee' : null,
            'related_id' => $this->relatedEmployeeId,
        ], null, $this->emailActivityLogUuid);
    }
}

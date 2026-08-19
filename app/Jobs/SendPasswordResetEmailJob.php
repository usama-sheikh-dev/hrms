<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Jobs\Concerns\UsesHrmsMailQueue;
use App\Mail\PasswordResetMail;
use App\Services\EmailActivityLogService;
use App\Support\HrmsEmailActivityType;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SendPasswordResetEmailJob implements ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;
    use UsesHrmsMailQueue;

    /**
     * Cap pre-send delay for auth mail. A high MAIL_SLEEP_BEFORE_SEND (e.g. 60) is meant for
     * bulk SMTP pacing and must not delay password-reset delivery.
     */
    private const MAX_SLEEP_SECONDS = 3;

    public ?string $emailActivityLogUuid = null;

    public function __construct(
        public string $toEmail,
        public string $userName,
        public string $resetUrl,
        public int $expireMinutes,
        public ?int $userId = null,
    ) {
        $this->onQueue(config('hrms_notifications.mail_queue_name', 'default'));

        $email = trim($this->toEmail);
        if ($email === '') {
            return;
        }

        $this->emailActivityLogUuid = (string) Str::uuid();
        $mail = new PasswordResetMail($this->userName, $this->resetUrl, $this->expireMinutes);
        $logger = app(EmailActivityLogService::class);
        $logger->registerPending($this->emailActivityLogUuid, [
            'email_type' => HrmsEmailActivityType::PASSWORD_RESET,
            'subject' => $logger->subjectFromMailable($mail),
            'to_address' => $email,
            'mailable_class' => PasswordResetMail::class,
            'job_class' => static::class,
            'related_type' => 'login',
            'related_id' => $this->userId,
        ]);
    }

    /**
     * Password reset is time-sensitive. Skip the shared WithoutOverlapping serial lock used by
     * bulk HRMS mail jobs — that lock + a long MAIL_SLEEP_BEFORE_SEND caused jobs to release
     * every 30s forever without sending.
     *
     * @return array<int, RateLimited>
     */
    public function middleware(): array
    {
        return [
            new RateLimited('hrms-mail-send'),
        ];
    }

    public function handle(): void
    {
        $email = trim($this->toEmail);
        if ($email === '') {
            return;
        }

        $sleep = min(
            self::MAX_SLEEP_SECONDS,
            max(0, (int) config('hrms_notifications.mail_sleep_seconds_before_send', 2))
        );
        if ($sleep > 0) {
            sleep($sleep);
        }

        $mail = new PasswordResetMail($this->userName, $this->resetUrl, $this->expireMinutes);
        $logger = app(EmailActivityLogService::class);
        $subject = $logger->subjectFromMailable($mail);
        $preUuid = $this->emailActivityLogUuid;

        $tracked = [
            'email_type' => HrmsEmailActivityType::PASSWORD_RESET,
            'subject' => $subject,
            'to_address' => $email,
            'mailable_class' => PasswordResetMail::class,
            'job_class' => static::class,
            'related_type' => 'login',
            'related_id' => $this->userId,
        ];

        $logger->runTracked($this->job, function () use ($email, $mail): void {
            Mail::to($email)->send($mail);
        }, $tracked, null, $preUuid);
    }
}

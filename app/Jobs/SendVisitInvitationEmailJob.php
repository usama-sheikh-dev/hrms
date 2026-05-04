<?php

namespace App\Jobs;

use App\Jobs\Concerns\UsesVisitMailQueue;
use App\Mail\VisitInvitationMail;
use App\Models\VisitInvitation;
use App\Services\EmailActivityLogService;
use App\Support\EmailActivityType;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SendVisitInvitationEmailJob implements ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;
    use UsesVisitMailQueue;

    public VisitInvitation $invitation;

    public ?string $emailActivityLogUuid = null;

    /**
     * Create a new job instance.
     */
    public function __construct(VisitInvitation $invitation)
    {
        $this->onQueue(config('visit.mail_queue_name', 'mail'));
        $this->invitation = $invitation;
        $this->invitation->loadMissing(['user', 'visit']);
        $email = trim((string) ($this->invitation->user?->email ?? ''));
        if ($email === '') {
            return;
        }
        $mail = new VisitInvitationMail($this->invitation);
        $logger = app(EmailActivityLogService::class);
        $this->emailActivityLogUuid = (string) Str::uuid();
        $instituteId = $this->invitation->visit?->instituteId;

        $logger->registerPending($this->emailActivityLogUuid, [
            'email_type' => EmailActivityType::VISIT_INVITATION,
            'subject' => $logger->subjectFromMailable($mail),
            'to_address' => $email,
            'mailable_class' => VisitInvitationMail::class,
            'job_class' => static::class,
            'related_type' => VisitInvitation::class,
            'related_id' => $this->invitation->id,
            'institute_id' => $instituteId !== null ? (int) $instituteId : null,
        ]);
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $invitation = $this->invitation->fresh(['visit.institute.district', 'user']);
        
        if (!$invitation || !$invitation->user) {
            return;
        }

        $user = $invitation->user;
        $email = $user->email;

        if (empty($email)) {
            \Log::warning("No email found for user {$user->loginId} (invitation {$invitation->id})");
            return;
        }

        $sleep = (int) config('visit.mail_sleep_seconds_before_send', 2);
        if ($sleep > 0) {
            sleep($sleep);
        }

        $mail = new VisitInvitationMail($invitation);
        $logger = app(EmailActivityLogService::class);
        $subject = $logger->subjectFromMailable($mail);
        $instituteId = $invitation->visit?->instituteId;

        $logger->runTracked($this->job, function () use ($email, $mail) {
            Mail::to($email)->send($mail);
        }, [
            'email_type' => EmailActivityType::VISIT_INVITATION,
            'subject' => $subject,
            'to_address' => $email,
            'mailable_class' => VisitInvitationMail::class,
            'job_class' => static::class,
            'related_type' => VisitInvitation::class,
            'related_id' => $invitation->id,
            'institute_id' => $instituteId !== null ? (int) $instituteId : null,
        ], null, $this->emailActivityLogUuid);
    }
}

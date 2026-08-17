<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PasswordResetMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $userName,
        public string $resetUrl,
        public int $expireMinutes,
    ) {}

    public function build()
    {
        return $this->subject('Reset Your Password — NAVTTC HRMS')
            ->view('emails.password-reset')
            ->with([
                'userName' => $this->userName,
                'resetUrl' => $this->resetUrl,
                'expireMinutes' => $this->expireMinutes,
            ]);
    }
}

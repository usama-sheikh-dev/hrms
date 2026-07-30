<?php

declare(strict_types=1);

namespace App\Jobs\Concerns;

use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\Middleware\WithoutOverlapping;

/**
 * HRMS mail jobs: dedicated queue + global SMTP rate limit (registration_sys pattern).
 */
trait UsesHrmsMailQueue
{
    public int $tries = 100;

    /**
     * @return array<int, RateLimited|WithoutOverlapping>
     */
    public function middleware(): array
    {
        $sleep = (int) config('hrms_notifications.mail_sleep_seconds_before_send', 2);
        $lockTtl = max(600, $sleep * 2 + 300);

        return [
            (new RateLimited('hrms-mail-send')),
            (new WithoutOverlapping('hrms-mail-serial'))
                ->shared()
                ->releaseAfter(30)
                ->expireAfter($lockTtl),
        ];
    }
}

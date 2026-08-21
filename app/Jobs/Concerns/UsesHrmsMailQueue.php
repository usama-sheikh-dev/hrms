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
        // Lock must outlive sleep + SMTP; avoid expiring mid-job if the worker is slow.
        $lockTtl = max(600, $sleep * 2 + 300);
        // Requeue delay should be at least the pre-send sleep, otherwise sibling mail jobs
        // hammer the queue every 30s while another job is still inside sleep().
        $releaseAfter = max(30, $sleep);

        return [
            (new RateLimited('hrms-mail-send')),
            (new WithoutOverlapping('hrms-mail-serial'))
                ->shared()
                ->releaseAfter($releaseAfter)
                ->expireAfter($lockTtl),
        ];
    }
}

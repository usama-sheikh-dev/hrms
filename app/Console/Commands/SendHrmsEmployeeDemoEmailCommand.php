<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Hrms\HrmsEmployeeNotificationService;
use Illuminate\Console\Command;

class SendHrmsEmployeeDemoEmailCommand extends Command
{
    protected $signature = 'hrms:demo-email
                            {--to= : Test recipient (Mailtrap / your inbox). Defaults to MAIL_FROM_ADDRESS}
                            {--type=all : all | employee_created | transfer | disciplinary | extension | deputation | posting | service_records | house_requisition | medical_reimbursement | status_changed | period_expiry}
                            {--employee= : Optional hrms_employees.id (defaults to latest employee)}
                            {--sync : Send immediately instead of queueing (easier for local tests)}
                            {--preview-only : Only write HTML previews (no SMTP / no queue) — open in browser}
                            {--no-preview : Do not write HTML files under storage/app/hrms-mail-previews}';

    protected $description = 'Send/queue all HRMS employee activity demo emails to a test address and write HTML previews you can open in a browser.';

    public function handle(HrmsEmployeeNotificationService $service): int
    {
        $previewOnly = (bool) $this->option('preview-only');
        $to = trim((string) $this->option('to'));
        if ($to === '' && ! $previewOnly) {
            $to = (string) config('mail.from.address', '');
        }
        if (! $previewOnly && $to === '') {
            $this->error('Set --to=your@email.com, or use --preview-only to generate browser HTML without sending.');

            return self::FAILURE;
        }

        $type = (string) $this->option('type');
        $employeeId = $this->option('employee');
        $employeeId = $employeeId !== null && $employeeId !== '' ? (int) $employeeId : null;
        $sync = (bool) $this->option('sync');
        $writePreviews = ! (bool) $this->option('no-preview');

        if ($previewOnly) {
            $writePreviews = true;
            $this->info('Mode: preview-only (HTML files, no email send)');
        } else {
            $this->info('Recipient: '.$to);
            $this->info('Mode: '.($sync ? 'sync (immediate SMTP/log)' : 'queue'));
        }
        $this->info('Type: '.$type);
        if ($employeeId) {
            $this->info('Employee ID: '.$employeeId);
        }
        $this->newLine();

        try {
            $results = $service->sendDemoNotifications(
                $to !== '' ? $to : 'preview@localhost',
                $type,
                $employeeId,
                $writePreviews,
                $sync,
                $previewOnly,
            );
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->table(
            ['Type', 'Status', 'Subject / note', 'Preview HTML'],
            array_map(static function (array $r): array {
                return [
                    $r['type'],
                    $r['status'],
                    $r['subject'] ?? $r['note'] ?? $r['error'] ?? '',
                    $r['preview'] ?? '',
                ];
            }, $results)
        );

        $previewDir = storage_path('app/hrms-mail-previews');
        if ($writePreviews) {
            $this->newLine();
            $this->info('Open HTML previews in your browser from:');
            $this->line('  '.$previewDir);
            $index = $previewDir.DIRECTORY_SEPARATOR.'index.html';
            $links = [];
            foreach ($results as $r) {
                if (empty($r['preview'])) {
                    continue;
                }
                $file = basename((string) $r['preview']);
                $links[] = '<li><a href="'.$file.'">'.e((string) $r['type']).'</a> — '.e((string) ($r['subject'] ?? $r['error'] ?? '')).'</li>';
            }
            file_put_contents($index, '<!DOCTYPE html><html><head><meta charset="utf-8"><title>HRMS mail previews</title></head><body style="font-family:sans-serif;padding:24px;"><h1>HRMS email previews</h1><ul>'.implode('', $links).'</ul></body></html>');
            $this->line('  Index: '.$index);
            $this->comment('Tip: double-click index.html or run: start "" "'.$index.'"');
        }

        if (! $previewOnly && ! $sync) {
            $queue = config('hrms_notifications.mail_queue_name', 'default');
            $this->newLine();
            $this->comment('Jobs queued on "'.$queue.'". Deliver with:');
            $this->line('  php artisan queue:work database --queue='.$queue);
            $this->comment('Or re-run with --sync to send without a worker.');
        }

        if (! $previewOnly) {
            $this->newLine();
            $this->comment('Mail driver: '.config('mail.default').' — set real Mailtrap credentials in .env to view inbox UI.');
        }

        $failed = array_filter($results, fn ($r) => ($r['status'] ?? '') === 'failed');

        return $failed !== [] ? self::FAILURE : self::SUCCESS;
    }
}

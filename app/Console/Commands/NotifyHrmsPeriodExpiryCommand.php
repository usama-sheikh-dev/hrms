<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\HrmsEmployee;
use App\Models\HrmsPeriodExpiryNotificationLog;
use App\Services\Hrms\HrmsEmployeeNotificationService;
use App\Support\HrmsEmailActivityType;
use App\Support\HrmsPeriodExpiry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class NotifyHrmsPeriodExpiryCommand extends Command
{
    protected $signature = 'hrms:notify-period-expiry
                            {--dry-run : List matches without sending or logging}
                            {--employee= : Limit to a single hrms_employees.id}';

    protected $description = 'Email employee + HR admins when deputation/contract (and similar) periods approach expiry.';

    public function handle(HrmsEmployeeNotificationService $notifications): int
    {
        if (! HrmsEmailActivityType::isEnabled(HrmsEmailActivityType::PERIOD_EXPIRY)) {
            $this->warn('period_expiry notifications are disabled in config.');

            return self::SUCCESS;
        }

        if (! Schema::hasTable('hrms_period_expiry_notification_logs')) {
            $this->error('Missing table hrms_period_expiry_notification_logs. Run migrations first.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $employeeId = $this->option('employee');
        $employeeId = $employeeId !== null && $employeeId !== '' ? (int) $employeeId : null;

        $today = now()->startOfDay();
        $sent = 0;
        $skipped = 0;
        $examined = 0;

        $query = HrmsEmployee::query()
            ->active()
            ->with(['employeeType'])
            ->whereNotNull('employeeTypeId')
            ->orderBy('id');

        if ($employeeId !== null && $employeeId > 0) {
            $query->whereKey($employeeId);
        }

        $query->chunkById(100, function ($employees) use (
            $notifications,
            $today,
            $dryRun,
            &$sent,
            &$skipped,
            &$examined,
        ): void {
            foreach ($employees as $employee) {
                $examined++;
                $kind = HrmsPeriodExpiry::resolveKind($employee);
                if ($kind === null) {
                    $skipped++;

                    continue;
                }

                $endDate = HrmsPeriodExpiry::resolveEndDate($employee);
                if ($endDate === null) {
                    $skipped++;

                    continue;
                }

                $daysRemaining = (int) $today->diffInDays($endDate->copy()->startOfDay(), false);
                $milestones = HrmsPeriodExpiry::milestonesForKind($kind);
                if ($milestones === []) {
                    $skipped++;

                    continue;
                }

                $alreadySent = HrmsPeriodExpiryNotificationLog::query()
                    ->where('employeeId', (int) $employee->getKey())
                    ->whereDate('endDate', $endDate->toDateString())
                    ->where('audience', 'all')
                    ->pluck('milestoneDays')
                    ->map(static fn ($d): int => (int) $d)
                    ->all();

                $milestone = HrmsPeriodExpiry::nextMilestoneToSend($daysRemaining, $milestones, $alreadySent);
                if ($milestone === null) {
                    $skipped++;

                    continue;
                }

                $detailRows = [
                    ['label' => 'Employee', 'value' => $employee->full_name !== '' ? $employee->full_name : '—'],
                    ['label' => 'File number', 'value' => filled($employee->empNumber) ? (string) $employee->empNumber : '—'],
                    ['label' => 'Employment type', 'value' => (string) ($employee->employeeType?->name ?? HrmsPeriodExpiry::kindLabel($kind))],
                    ['label' => 'Period type', 'value' => HrmsPeriodExpiry::kindLabel($kind)],
                    ['label' => 'End date', 'value' => $endDate->format('d-m-Y')],
                    ['label' => 'Days remaining', 'value' => (string) max(0, $daysRemaining)],
                    ['label' => 'Reminder', 'value' => $milestone.'-day notice'],
                ];

                $this->line(sprintf(
                    'Employee #%d %s — %s ends %s (%d days) → %d-day notice%s',
                    (int) $employee->getKey(),
                    $employee->full_name,
                    HrmsPeriodExpiry::kindLabel($kind),
                    $endDate->format('d-m-Y'),
                    $daysRemaining,
                    $milestone,
                    $dryRun ? ' [dry-run]' : '',
                ));

                if ($dryRun) {
                    $sent++;

                    continue;
                }

                $result = $notifications->notifyPeriodExpiry(
                    $employee,
                    $kind,
                    $endDate,
                    max(0, $daysRemaining),
                    $milestone,
                    $detailRows,
                );

                HrmsPeriodExpiryNotificationLog::query()->create([
                    'employeeId' => (int) $employee->getKey(),
                    'endDate' => $endDate->toDateString(),
                    'milestoneDays' => $milestone,
                    'periodKind' => $kind,
                    'audience' => 'all',
                    'sentAt' => now(),
                ]);

                $sent++;
                $this->info(sprintf(
                    '  queued employee=%s admins=%d',
                    $result['employee'] ? 'yes' : 'no',
                    $result['admins'],
                ));
            }
        });

        $this->newLine();
        $this->info(sprintf(
            'Done. Examined=%d notified=%d skipped=%d%s',
            $examined,
            $sent,
            $skipped,
            $dryRun ? ' (dry-run)' : '',
        ));

        return self::SUCCESS;
    }
}

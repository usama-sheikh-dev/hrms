<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeAppointmentPeriod;
use App\Models\HrmsEmployeeDisciplinaryAction;
use App\Models\HrmsEmployeeDocument;
use App\Models\HrmsEmployeePosting;
use App\Models\HrmsEmployeeType;
use App\Models\HrmsPost;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Seeds employee service records, documents, disciplinary actions, and appointment periods
 * for UI cross-check on shared database copies.
 */
class HrmsEmployeeRecordDemoSeeder extends Seeder
{
    private const SEED_MARKER = 'HRMS-DEMO-RECORD';

    public function run(): void
    {
        if (! Schema::hasTable('hrms_employees')) {
            return;
        }

        $employees = HrmsEmployee::query()
            ->with('designation')
            ->orderBy('id')
            ->get();

        if ($employees->isEmpty()) {
            if ($this->command) {
                $this->command->warn('HrmsEmployeeRecordDemoSeeder: no employees found.');
            }

            return;
        }

        $deputationTypeId = HrmsEmployeeType::query()->where('code', 'deputation')->value('id');
        $uploadedBy = DB::table('login')->orderBy('loginId')->value('loginId');
        $postCount = max(1, (int) HrmsPost::query()->count());
        $now = now();

        $postings = 0;
        $documents = 0;
        $disciplinary = 0;
        $appointments = 0;

        foreach ($employees as $index => $employee) {
            $employeeId = (int) $employee->getKey();
            $designation = (string) ($employee->designation?->name ?? 'Staff Officer');

            $postings += $this->seedServiceRecords($employeeId, $designation, $index, $postCount, $now);
            $documents += $this->seedDocuments($employeeId, $uploadedBy, $index, $now);
            $disciplinary += $this->seedDisciplinaryAction($employeeId, $index, $now);
            $appointments += $this->seedAppointmentPeriod(
                $employeeId,
                $deputationTypeId,
                $designation,
                $index,
                $now,
            );
        }

        if ($this->command) {
            $this->command->info(sprintf(
                'HrmsEmployeeRecordDemoSeeder: %d employees — postings=%d, documents=%d, disciplinary=%d, appointment_periods=%d.',
                $employees->count(),
                $postings,
                $documents,
                $disciplinary,
                $appointments,
            ));
        }
    }

    private function seedServiceRecords(int $employeeId, string $designation, int $index, int $postCount, Carbon $now): int
    {
        if (! Schema::hasTable('hrms_employee_postings')) {
            return 0;
        }

        $created = 0;
        $postId = HrmsPost::query()->orderBy('id')->skip($index % $postCount)->value('id');
        $yearsAgo = 4 + ($index % 8);

        $rows = [
            [
                'marker' => self::SEED_MARKER.'-POST-PAST-'.$employeeId,
                'sanctionedDesignation' => $designation,
                'workingAsDesignation' => 'Assistant '.$designation,
                'dateFrom' => $now->copy()->subYears($yearsAgo + 2)->toDateString(),
                'dateTo' => $now->copy()->subYears($yearsAgo)->toDateString(),
                'isCurrent' => false,
            ],
            [
                'marker' => self::SEED_MARKER.'-POST-CURRENT-'.$employeeId,
                'sanctionedDesignation' => $designation,
                'workingAsDesignation' => $designation,
                'dateFrom' => $now->copy()->subYears($yearsAgo)->addDay()->toDateString(),
                'dateTo' => null,
                'isCurrent' => true,
            ],
        ];

        foreach ($rows as $row) {
            $exists = HrmsEmployeePosting::query()
                ->where('employeeId', $employeeId)
                ->where('sanctionedDesignation', $row['sanctionedDesignation'])
                ->where('workingAsDesignation', $row['workingAsDesignation'])
                ->where('isCurrent', $row['isCurrent'])
                ->exists();

            if ($exists) {
                continue;
            }

            HrmsEmployeePosting::query()->create([
                'employeeId' => $employeeId,
                'postId' => $postId ? (int) $postId : null,
                'sanctionedDesignation' => $row['sanctionedDesignation'],
                'workingAsDesignation' => $row['workingAsDesignation'],
                'dateFrom' => $row['dateFrom'],
                'dateTo' => $row['dateTo'],
                'isCurrent' => $row['isCurrent'],
            ]);
            $created++;
        }

        return $created;
    }

    private function seedDocuments(int $employeeId, mixed $uploadedBy, int $index, Carbon $now): int
    {
        if (! Schema::hasTable('hrms_employee_documents')) {
            return 0;
        }

        $types = ['CNIC', 'Appointment Order', 'Educational Certificate'];
        $created = 0;

        foreach ($types as $offset => $documentType) {
            $fileName = strtolower(str_replace(' ', '-', $documentType)).'-demo.pdf';
            $filePath = 'hrms/employees/'.$employeeId.'/documents/'.$fileName;

            $exists = HrmsEmployeeDocument::query()
                ->where('employeeId', $employeeId)
                ->where('documentType', $documentType)
                ->where('fileName', $fileName)
                ->exists();

            if ($exists) {
                continue;
            }

            $this->ensureDemoDocumentFile($filePath, $documentType, $employeeId, $index + $offset);

            HrmsEmployeeDocument::query()->create([
                'employeeId' => $employeeId,
                'documentType' => $documentType,
                'fileName' => $fileName,
                'filePath' => $filePath,
                'uploadedBy' => $uploadedBy,
                'createdAt' => $now,
                'updatedAt' => $now,
            ]);
            $created++;
        }

        return $created;
    }

    private function seedDisciplinaryAction(int $employeeId, int $index, Carbon $now): int
    {
        if (! Schema::hasTable('hrms_employee_disciplinary_actions')) {
            return 0;
        }

        $orderReference = self::SEED_MARKER.'-DISC-'.$employeeId;

        if (HrmsEmployeeDisciplinaryAction::query()->where('orderReference', $orderReference)->exists()) {
            return 0;
        }

        $types = ['warning', 'show_cause', 'suspension'];
        $actionType = $types[$index % count($types)];

        $monthOffset = $index % 24;

        HrmsEmployeeDisciplinaryAction::query()->create([
            'employeeId' => $employeeId,
            'actionType' => $actionType,
            'incidentDate' => $now->copy()->subMonths(6 + $monthOffset)->toDateString(),
            'actionDate' => $now->copy()->subMonths(5 + $monthOffset)->toDateString(),
            'orderReference' => $orderReference,
            'severity' => $index % 2 === 0 ? 'medium' : 'low',
            'description' => 'Demo disciplinary record for shared database cross-check.',
            'status' => 'active',
            'remarks' => 'Seeded by HrmsEmployeeRecordDemoSeeder.',
            'documentPath' => null,
            'createdAt' => $now,
            'updatedAt' => $now,
        ]);

        return 1;
    }

    private function seedAppointmentPeriod(
        int $employeeId,
        mixed $deputationTypeId,
        string $designation,
        int $index,
        Carbon $now,
    ): int {
        if (! Schema::hasTable('hrms_employee_appointment_periods')) {
            return 0;
        }

        $monthOffset = $index % 18;
        $periodFrom = $now->copy()->subMonths(14 + $monthOffset)->toDateString();
        $periodTo = $now->copy()->subMonths(4 + ($monthOffset % 6))->toDateString();

        $exists = HrmsEmployeeAppointmentPeriod::query()
            ->where('employeeId', $employeeId)
            ->where('employeeTypeId', $deputationTypeId)
            ->whereDate('periodFrom', $periodFrom)
            ->whereDate('periodTo', $periodTo)
            ->exists();

        if ($exists) {
            return 0;
        }

        HrmsEmployeeAppointmentPeriod::query()->create([
            'employeeId' => $employeeId,
            'employeeTypeId' => $deputationTypeId ? (int) $deputationTypeId : null,
            'periodFrom' => $periodFrom,
            'periodTo' => $periodTo,
            'extensionFrom' => $index % 5 === 0 ? $now->copy()->subMonths(2)->toDateString() : null,
            'extensionTo' => $index % 5 === 0 ? $now->copy()->addMonths(2)->toDateString() : null,
            'status' => $index % 5 === 0 ? 'active' : 'completed',
            'context' => [
                'direction' => $index % 2 === 0 ? 'outgoing' : 'incoming',
                'positionAtDeparture' => $designation,
            ],
            'createdAt' => $now,
            'updatedAt' => $now,
        ]);

        return 1;
    }

    private function ensureDemoDocumentFile(string $filePath, string $documentType, int $employeeId, int $seed): void
    {
        if (Storage::disk('public')->exists($filePath)) {
            return;
        }

        Storage::disk('public')->makeDirectory(dirname($filePath));

        $content = <<<PDF
%PDF-1.1
1 0 obj<< /Type /Catalog /Pages 2 0 R >>endobj
2 0 obj<< /Type /Pages /Kids [3 0 R] /Count 1 >>endobj
3 0 obj<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 144] /Contents 4 0 R /Resources<< /Font<< /F1 5 0 R >> >> >>endobj
4 0 obj<< /Length 88 >>stream
BT /F1 12 Tf 40 100 Td ({$documentType} demo for employee {$employeeId}) Tj ET
endstream endobj
5 0 obj<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>endobj
xref
0 6
0000000000 65535 f 
0000000009 00000 n 
0000000058 00000 n 
0000000115 00000 n 
0000000274 00000 n 
0000000412 00000 n 
trailer<< /Size 6 /Root 1 0 R >>
startxref
493
%%EOF
PDF;

        Storage::disk('public')->put($filePath, $content);
    }
}

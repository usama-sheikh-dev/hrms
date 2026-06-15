<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ExportHrmsMasterListEmployeesCommand extends Command
{
    protected $signature = 'hrms:export-master-list-employees
        {--file= : Absolute path to Master Data .xls}
        {--output= : Output PHP path (default: database/seeders/data/navttc_master_list_employees.php)}';

    protected $description = 'Export filled MasterList rows to a PHP seed file with anonymized dummy names.';

    /** @var list<string> */
    private array $firstNames = [
        'Ahmad', 'Ali', 'Amna', 'Bilal', 'Fatima', 'Hassan', 'Hina', 'Imran',
        'Kiran', 'Nadia', 'Omar', 'Rabia', 'Sana', 'Tariq', 'Usman', 'Zainab',
        'Farah', 'Hamza', 'Javed', 'Kamran', 'Laila', 'Mehwish', 'Naveed', 'Sadia',
    ];

    /** @var list<string> */
    private array $lastNames = [
        'Khan', 'Ali', 'Malik', 'Hussain', 'Ahmed', 'Raza', 'Iqbal', 'Siddiqui',
        'Butt', 'Shah', 'Qureshi', 'Mirza', 'Akhtar', 'Bashir', 'Yousaf', 'Anwar',
    ];

    public function handle(): int
    {
        $file = trim((string) ($this->option('file') ?: ''));
        if ($file === '' || ! is_file($file)) {
            $this->error('Provide a valid --file path to the Master Data .xls workbook.');

            return self::FAILURE;
        }

        $output = trim((string) ($this->option('output') ?: ''));
        if ($output === '') {
            $output = database_path('seeders/data/navttc_master_list_employees.php');
        }

        $reader = IOFactory::createReaderForFile($file);
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly(['MasterList']);
        $ws = $reader->load($file)->getSheet(0);

        $rows = [];
        $maxRow = (int) $ws->getHighestDataRow();
        $dummyIndex = 0;

        for ($row = 2; $row <= $maxRow; $row++) {
            $status = trim((string) $ws->getCell('H'.$row)->getValue());
            $rawName = trim((string) $ws->getCell('I'.$row)->getValue());

            if ($status !== 'Filled' || $rawName === '' || strcasecmp($rawName, 'Vacant') === 0) {
                continue;
            }

            $sanctionedBps = $this->parseBps($ws->getCell('G'.$row)->getValue());
            $actualBps = $this->parseBps($ws->getCell('J'.$row)->getValue());

            $dummyIndex++;
            $first = $this->firstNames[($dummyIndex - 1) % count($this->firstNames)];
            $last = $this->lastNames[intdiv($dummyIndex - 1, count($this->firstNames)) % count($this->lastNames)];

            $rows[] = [
                'serial' => (int) ($ws->getCell('A'.$row)->getValue() ?: $dummyIndex),
                'centre' => trim((string) $ws->getCell('B'.$row)->getValue()),
                'sanctionedPost' => $this->cleanCell($ws->getCell('C'.$row)->getValue()),
                'workingAs' => $this->cleanCell($ws->getCell('D'.$row)->getValue()),
                'actualPost' => $this->cleanCell($ws->getCell('E'.$row)->getValue()),
                'section' => $this->cleanCell($ws->getCell('F'.$row)->getValue()),
                'sanctionedBps' => $sanctionedBps,
                'actualBps' => $actualBps,
                'gender' => strtolower(trim((string) $ws->getCell('M'.$row)->getValue())),
                'qualification' => $this->cleanCell($ws->getCell('N'.$row)->getValue()),
                'appointmentMode' => $this->normalizeAppointmentMode($ws->getCell('P'.$row)->getValue()),
                'firstName' => $first,
                'lastName' => $last,
                'empNumber' => sprintf('MD-%04d', $dummyIndex),
                'email' => sprintf('md-employee-%04d@hrms-analytics.local', $dummyIndex),
            ];
        }

        $php = $this->buildPhpFile($rows, basename($file));
        file_put_contents($output, $php);

        $this->info('Exported '.count($rows).' employees to '.$output);

        return self::SUCCESS;
    }

    private function cleanCell(mixed $value): ?string
    {
        $text = trim(preg_replace('/\s+/', ' ', str_replace(["\r", "\n"], ' ', (string) $value)) ?? '');

        return $text !== '' ? $text : null;
    }

    private function parseBps(mixed $value): ?int
    {
        $text = trim((string) $value);
        if ($text === '' || ! preg_match('/^\d+$/', $text)) {
            return null;
        }

        return (int) $text;
    }

    private function normalizeAppointmentMode(mixed $value): string
    {
        $text = strtolower(trim((string) $value));

        return match (true) {
            str_contains($text, 'deput') => 'deputation',
            str_contains($text, 'contract') => 'contract',
            str_contains($text, 'charge') => 'charge',
            default => 'regular',
        };
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function buildPhpFile(array $rows, string $sourceFile): string
    {
        $export = var_export($rows, true);
        $date = now()->toDateString();

        return <<<PHP
<?php

declare(strict_types=1);

/**
 * Anonymized employee rows exported from Master Data MasterList sheet.
 * Source: {$sourceFile}
 * Generated: {$date}
 *
 * @return list<array<string, mixed>>
 */
return {$export};

PHP;
    }
}

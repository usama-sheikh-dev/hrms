<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use XMLReader;
use ZipArchive;

/**
 * Yields spreadsheet rows without loading the workbook into memory.
 * CSV is read with fgetcsv; .xlsx is streamed from the zip + XML.
 * Legacy .xls (BIFF) cannot be streamed — only small files are loaded.
 */
final class HrmsStreamingSpreadsheetReader
{
    private const XLS_MEMORY_SAFE_BYTES = 1048576;

    /**
     * @return \Generator<int, list<mixed>>
     */
    public static function rows(string $path, string $extension): \Generator
    {
        if (! is_readable($path)) {
            throw new InvalidArgumentException(__('The uploaded file could not be read. Please try again.'));
        }

        $kind = self::detectKind($path, $extension);

        if ($kind === 'csv') {
            yield from self::csvRows($path);

            return;
        }

        if ($kind === 'xlsx') {
            yield from self::xlsxRows($path);

            return;
        }

        if ($kind === 'xls') {
            yield from self::xlsRows($path);

            return;
        }

        throw new InvalidArgumentException(__('Unsupported or unreadable file. Please upload a valid .xlsx, .xls, or .csv file that matches the sample template.'));
    }

    private static function detectKind(string $path, string $extension): string
    {
        $ext = strtolower(ltrim($extension, '.'));
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new InvalidArgumentException(__('The uploaded file could not be read. Please try again.'));
        }
        $magic = (string) fread($handle, 8);
        fclose($handle);

        if (str_starts_with($magic, "PK\x03\x04") || str_starts_with($magic, "PK\x05\x06") || str_starts_with($magic, "PK\x07\x08")) {
            return 'xlsx';
        }

        if (str_starts_with($magic, "\xD0\xCF\x11\xE0")) {
            return 'xls';
        }

        if (in_array($ext, ['csv', 'txt'], true)) {
            return 'csv';
        }

        if ($ext === 'xlsx') {
            return 'xlsx';
        }

        if ($ext === 'xls') {
            return 'xls';
        }

        return 'csv';
    }

    /**
     * @return \Generator<int, list<mixed>>
     */
    private static function csvRows(string $path): \Generator
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new InvalidArgumentException(__('The uploaded file could not be read. Please try again.'));
        }

        try {
            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                rewind($handle);
            }

            $probe = fread($handle, 8192);
            if ($probe === false || $probe === '') {
                return;
            }
            $comma = substr_count($probe, ',');
            $semi = substr_count($probe, ';');
            $tab = substr_count($probe, "\t");
            $delimiter = ',';
            if ($semi > $comma && $semi >= $tab) {
                $delimiter = ';';
            } elseif ($tab > $comma && $tab > $semi) {
                $delimiter = "\t";
            }

            if ($bom === "\xEF\xBB\xBF") {
                fseek($handle, 3);
            } else {
                rewind($handle);
            }

            while (($row = fgetcsv($handle, null, $delimiter)) !== false) {
                if ($row === [null]) {
                    continue;
                }
                yield $row;
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return \Generator<int, list<mixed>>
     */
    private static function xlsRows(string $path): \Generator
    {
        $size = filesize($path);
        if ($size === false || $size > self::XLS_MEMORY_SAFE_BYTES) {
            throw new InvalidArgumentException(__('Legacy .xls files this large cannot be imported under the 128MB memory limit. Save the sheet as .xlsx or .csv and try again.'));
        }

        $reader = IOFactory::createReader('Xls');
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);

        try {
            $sheet = $spreadsheet->getSheetByName('Data') ?? $spreadsheet->getSheet(0);
            foreach ($sheet->getRowIterator() as $row) {
                $iterator = $row->getCellIterator();
                $iterator->setIterateOnlyExistingCells(true);
                $sparse = [];
                $max = -1;
                foreach ($iterator as $cell) {
                    $col = Coordinate::columnIndexFromString($cell->getColumn()) - 1;
                    $sparse[$col] = $cell->getValue();
                    $max = max($max, $col);
                }
                yield self::sparseToList($sparse, $max);
            }
        } finally {
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        }
    }

    /**
     * @return \Generator<int, list<mixed>>
     */
    private static function xlsxRows(string $path): \Generator
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new InvalidArgumentException(__('Could not open the Excel file. Save it as .xlsx or .csv and try again.'));
        }

        $sharedTmp = null;
        $sheetTmp = null;
        $zipOpen = true;

        try {
            $sheetEntry = self::resolveWorksheetEntry($zip);
            $sharedStrings = self::loadSharedStrings($zip, $sharedTmp);
            $sheetTmp = self::extractZipEntryToTemp($zip, $sheetEntry);
            $zip->close();
            $zipOpen = false;

            yield from self::readSheetXml($sheetTmp, $sharedStrings);
        } finally {
            if ($zipOpen) {
                $zip->close();
            }
            if (is_string($sharedTmp) && is_file($sharedTmp)) {
                @unlink($sharedTmp);
            }
            if (is_string($sheetTmp) && is_file($sheetTmp)) {
                @unlink($sheetTmp);
            }
        }
    }

    private static function resolveWorksheetEntry(ZipArchive $zip): string
    {
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        if ($workbookXml === false) {
            $idx = $zip->locateName('xl/workbook.xml', ZipArchive::FL_NOCASE);
            $workbookXml = $idx === false ? false : $zip->getFromIndex($idx);
        }
        if (! is_string($workbookXml) || $workbookXml === '') {
            throw new InvalidArgumentException(__('Could not read the Excel workbook. Save the file as .xlsx or .csv and try again.'));
        }

        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($relsXml === false) {
            $idx = $zip->locateName('xl/_rels/workbook.xml.rels', ZipArchive::FL_NOCASE);
            $relsXml = $idx === false ? false : $zip->getFromIndex($idx);
        }

        $ridToTarget = [];
        if (is_string($relsXml) && $relsXml !== '') {
            $rels = @simplexml_load_string($relsXml);
            if ($rels !== false) {
                foreach ($rels->Relationship as $rel) {
                    $id = (string) $rel['Id'];
                    $target = str_replace('\\', '/', (string) $rel['Target']);
                    if ($id === '' || $target === '') {
                        continue;
                    }
                    if (str_starts_with($target, '/')) {
                        $ridToTarget[$id] = ltrim($target, '/');
                    } else {
                        $ridToTarget[$id] = 'xl/'.ltrim($target, '/');
                    }
                }
            }
        }

        $workbook = @simplexml_load_string($workbookXml);
        if ($workbook === false) {
            throw new InvalidArgumentException(__('Could not read the Excel workbook. Save the file as .xlsx or .csv and try again.'));
        }

        $ns = $workbook->getNamespaces(true);
        $rNs = $ns['r'] ?? 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

        $sheetNodes = $workbook->sheets->sheet ?? [];
        if (count($sheetNodes) === 0) {
            $workbook->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $sheetNodes = $workbook->xpath('//m:sheet') ?: [];
        }

        $first = null;
        $dataSheet = null;
        foreach ($sheetNodes as $sheet) {
            $name = (string) $sheet['name'];
            $rId = (string) ($sheet->attributes($rNs)['id'] ?? '');
            $target = $ridToTarget[$rId] ?? null;
            if ($target === null) {
                continue;
            }
            $entry = [
                'name' => $name,
                'target' => $target,
            ];
            $first ??= $entry;
            if (strcasecmp($name, 'Data') === 0) {
                $dataSheet = $entry;
            }
        }

        $chosen = $dataSheet ?? $first;
        if ($chosen === null) {
            $fallback = $zip->locateName('xl/worksheets/sheet1.xml', ZipArchive::FL_NOCASE);
            if ($fallback === false) {
                throw new InvalidArgumentException(__('The Excel file has no worksheet to import. Save it as .xlsx or .csv using the sample template.'));
            }

            return (string) $zip->getNameIndex($fallback);
        }

        $idx = $zip->locateName($chosen['target'], ZipArchive::FL_NOCASE);
        if ($idx === false) {
            throw new InvalidArgumentException(__('Could not read the Excel worksheet. Save the file as .xlsx or .csv and try again.'));
        }

        return (string) $zip->getNameIndex($idx);
    }

    /**
     * @return list<string>
     */
    private static function loadSharedStrings(ZipArchive $zip, ?string &$tmpPath): array
    {
        $idx = $zip->locateName('xl/sharedStrings.xml', ZipArchive::FL_NOCASE);
        if ($idx === false) {
            return [];
        }

        $entry = (string) $zip->getNameIndex($idx);
        $tmpPath = self::extractZipEntryToTemp($zip, $entry);

        $strings = [];
        $xml = new XMLReader;
        if (! $xml->open($tmpPath, null, LIBXML_NONET | LIBXML_COMPACT)) {
            return [];
        }

        $inPhonetic = false;
        $current = '';
        $inSi = false;
        $siDepth = 0;

        while ($xml->read()) {
            $local = $xml->localName;
            if ($xml->nodeType === XMLReader::ELEMENT && $local === 'si') {
                $inSi = true;
                $current = '';
                $siDepth = $xml->depth;
                $inPhonetic = false;
                if ($xml->isEmptyElement) {
                    $strings[] = '';
                    $inSi = false;
                }

                continue;
            }

            if (! $inSi) {
                continue;
            }

            if ($xml->nodeType === XMLReader::ELEMENT && $local === 'rPh') {
                $inPhonetic = true;
            } elseif ($xml->nodeType === XMLReader::END_ELEMENT && $local === 'rPh') {
                $inPhonetic = false;
            } elseif ($xml->nodeType === XMLReader::ELEMENT && $local === 't' && ! $inPhonetic) {
                $current .= $xml->readString();
            } elseif ($xml->nodeType === XMLReader::END_ELEMENT && $local === 'si' && $xml->depth === $siDepth) {
                $strings[] = $current;
                $inSi = false;
            }
        }

        $xml->close();

        return $strings;
    }

    /**
     * @param  list<string>  $sharedStrings
     * @return \Generator<int, list<mixed>>
     */
    private static function readSheetXml(string $sheetPath, array $sharedStrings): \Generator
    {
        $xml = new XMLReader;
        if (! $xml->open($sheetPath, null, LIBXML_NONET | LIBXML_COMPACT)) {
            throw new InvalidArgumentException(__('Could not read the Excel worksheet. Save the file as .xlsx or .csv and try again.'));
        }

        try {
            while ($xml->read()) {
                if ($xml->nodeType !== XMLReader::ELEMENT || $xml->localName !== 'row') {
                    continue;
                }

                yield self::readRow($xml, $sharedStrings);
            }
        } finally {
            $xml->close();
        }
    }

    /**
     * @param  list<string>  $sharedStrings
     * @return list<mixed>
     */
    private static function readRow(XMLReader $xml, array $sharedStrings): array
    {
        $sparse = [];
        $max = -1;
        $nextCol = 0;
        $rowDepth = $xml->depth;

        if ($xml->isEmptyElement) {
            return [];
        }

        while ($xml->read()) {
            if ($xml->nodeType === XMLReader::END_ELEMENT && $xml->localName === 'row' && $xml->depth === $rowDepth) {
                break;
            }

            if ($xml->nodeType !== XMLReader::ELEMENT || $xml->localName !== 'c') {
                continue;
            }

            $ref = (string) $xml->getAttribute('r');
            $type = (string) $xml->getAttribute('t');
            $raw = self::readCellValue($xml);

            if ($ref !== '') {
                $col = self::columnIndexFromCellRef($ref);
                $nextCol = $col + 1;
            } else {
                $col = $nextCol;
                $nextCol++;
            }

            $sparse[$col] = self::decodeCell($raw, $type, $sharedStrings);
            $max = max($max, $col);
        }

        return self::sparseToList($sparse, $max);
    }

    private static function readCellValue(XMLReader $xml): string
    {
        if ($xml->isEmptyElement) {
            return '';
        }

        $depth = $xml->depth;
        $value = '';

        while ($xml->read()) {
            if ($xml->nodeType === XMLReader::END_ELEMENT && $xml->localName === 'c' && $xml->depth === $depth) {
                break;
            }

            if ($xml->nodeType !== XMLReader::ELEMENT) {
                continue;
            }

            if ($xml->localName === 'v' || $xml->localName === 't') {
                $value .= $xml->readString();
            }
        }

        return $value;
    }

    /**
     * @param  list<string>  $sharedStrings
     */
    private static function decodeCell(string $raw, string $type, array $sharedStrings): mixed
    {
        if ($type === 's') {
            if ($raw === '' || ! ctype_digit($raw)) {
                return $raw;
            }
            $index = (int) $raw;

            return $sharedStrings[$index] ?? '';
        }

        if ($type === 'b') {
            return $raw === '1' || strcasecmp($raw, 'true') === 0;
        }

        if ($type === 'inlineStr' || $type === 'str' || $type === 'e') {
            return $raw;
        }

        if ($raw !== '' && is_numeric($raw)) {
            if (str_contains($raw, '.') || str_contains($raw, 'e') || str_contains($raw, 'E')) {
                return (float) $raw;
            }

            return $raw + 0;
        }

        return $raw;
    }

    private static function columnIndexFromCellRef(string $ref): int
    {
        $ref = strtoupper(str_replace('$', '', $ref));
        if (! preg_match('/^([A-Z]+)/', $ref, $m)) {
            return 0;
        }

        $n = 0;
        foreach (str_split($m[1]) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return $n - 1;
    }

    /**
     * @param  array<int, mixed>  $sparse
     * @return list<mixed>
     */
    private static function sparseToList(array $sparse, int $max): array
    {
        if ($max < 0) {
            return [];
        }

        $row = array_fill(0, $max + 1, '');
        foreach ($sparse as $i => $value) {
            $row[$i] = $value;
        }

        return $row;
    }

    private static function extractZipEntryToTemp(ZipArchive $zip, string $entryName): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'hrmsxl');
        if ($tmp === false) {
            throw new InvalidArgumentException(__('Could not create a temporary file for the spreadsheet.'));
        }

        $out = fopen($tmp, 'wb');
        if ($out === false) {
            @unlink($tmp);
            throw new InvalidArgumentException(__('Could not create a temporary file for the spreadsheet.'));
        }

        $stream = $zip->getStream($entryName);
        if ($stream !== false) {
            stream_copy_to_stream($stream, $out);
            fclose($stream);
            fclose($out);

            return $tmp;
        }

        $data = $zip->getFromName($entryName);
        fclose($out);
        if ($data === false) {
            @unlink($tmp);
            throw new InvalidArgumentException(__('Could not read the Excel worksheet. Save the file as .xlsx or .csv and try again.'));
        }

        file_put_contents($tmp, $data);
        unset($data);

        return $tmp;
    }
}

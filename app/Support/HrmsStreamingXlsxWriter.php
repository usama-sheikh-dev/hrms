<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Writes an .xlsx file row-by-row without loading the workbook into memory.
 */
final class HrmsStreamingXlsxWriter
{
    /** @var resource */
    private $sheetHandle;

    private string $sheetPath;

    private int $rowNumber = 0;

    private bool $closed = false;

    private function __construct(
        private readonly string $xlsxPath,
        $sheetHandle,
        string $sheetPath,
    ) {
        $this->sheetHandle = $sheetHandle;
        $this->sheetPath = $sheetPath;
    }

    public static function create(string $xlsxPath): self
    {
        $directory = dirname($xlsxPath);
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException(__('Could not create the export folder.'));
        }

        $sheetPath = tempnam(sys_get_temp_dir(), 'hrmsxlsx');
        if ($sheetPath === false) {
            throw new RuntimeException(__('Could not create a temporary file for the spreadsheet.'));
        }

        $handle = fopen($sheetPath, 'wb');
        if ($handle === false) {
            @unlink($sheetPath);
            throw new RuntimeException(__('Could not create a temporary file for the spreadsheet.'));
        }

        fwrite($handle, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n");
        fwrite($handle, '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>');

        return new self($xlsxPath, $handle, $sheetPath);
    }

    /**
     * @param  list<mixed>  $cells
     */
    public function addRow(array $cells): void
    {
        $this->rowNumber++;
        $xml = '<row r="'.$this->rowNumber.'">';
        foreach (array_values($cells) as $index => $value) {
            $letter = self::columnLetter($index);
            $ref = $letter.$this->rowNumber;
            $text = self::xmlText((string) ($value ?? ''));
            $xml .= '<c r="'.$ref.'" t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
        }
        $xml .= '</row>';
        fwrite($this->sheetHandle, $xml);
    }

    public function close(): void
    {
        if ($this->closed) {
            return;
        }

        $this->closed = true;
        fwrite($this->sheetHandle, '</sheetData></worksheet>');
        fclose($this->sheetHandle);

        $zip = new ZipArchive;
        if ($zip->open($this->xlsxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($this->sheetPath);
            throw new RuntimeException(__('Could not create the Excel file.'));
        }

        $zip->addFromString('[Content_Types].xml', self::contentTypesXml());
        $zip->addFromString('_rels/.rels', self::relsXml());
        $zip->addFromString('xl/workbook.xml', self::workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRelsXml());
        $zip->addFile($this->sheetPath, 'xl/worksheets/sheet1.xml');
        $zip->close();

        @unlink($this->sheetPath);
    }

    public function __destruct()
    {
        if (! $this->closed) {
            try {
                $this->close();
            } catch (\Throwable) {
                if (is_resource($this->sheetHandle)) {
                    fclose($this->sheetHandle);
                }
                @unlink($this->sheetPath);
            }
        }
    }

    private static function columnLetter(int $zeroBasedIndex): string
    {
        $n = $zeroBasedIndex + 1;
        $letter = '';
        while ($n > 0) {
            $n--;
            $letter = chr(65 + ($n % 26)).$letter;
            $n = intdiv($n, 26);
        }

        return $letter;
    }

    private static function xmlText(string $value): string
    {
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? $value;

        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>';
    }

    private static function relsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private static function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Attendance" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private static function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'</Relationships>';
    }
}

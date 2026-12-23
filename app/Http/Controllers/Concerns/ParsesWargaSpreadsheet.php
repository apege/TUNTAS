<?php

namespace App\Http\Controllers\Concerns;

trait ParsesWargaSpreadsheet
{
    /**
     * Ekstrak baris data dari file .csv, .xls (SpreadsheetML), atau .xlsx secara native.
     *
     * @return list<list<string>>
     */
    protected function parseWargaSpreadsheet(string $path, string $ext): array
    {
        if ($ext === 'xlsx' && class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive;
            if ($zip->open($path) === true) {
                $maxUncompressedBytes = 10 * 1024 * 1024;
                $ssStat = $zip->statName('xl/sharedStrings.xml');
                $sheetStat = $zip->statName('xl/worksheets/sheet1.xml');
                if (($ssStat && ($ssStat['size'] ?? 0) > $maxUncompressedBytes)
                    || ($sheetStat && ($sheetStat['size'] ?? 0) > $maxUncompressedBytes)) {
                    $zip->close();

                    return [];
                }

                $sharedStrings = [];
                $ssXml = $zip->getFromName('xl/sharedStrings.xml');
                if ($ssXml !== false && ($ss = @simplexml_load_string($ssXml)) !== false) {
                    foreach ($ss->si as $si) {
                        if (isset($si->t)) {
                            $sharedStrings[] = (string) $si->t;
                        } else {
                            $text = '';
                            foreach ($si->r as $r) {
                                $text .= (string) $r->t;
                            }
                            $sharedStrings[] = $text;
                        }
                    }
                }

                $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
                $zip->close();

                if ($sheetXml !== false && ($sheet = @simplexml_load_string($sheetXml)) !== false) {
                    $rows = [];
                    foreach ($sheet->sheetData->row as $rowNode) {
                        $rowValues = [];
                        foreach ($rowNode->c as $cell) {
                            $ref = (string) $cell['r'];
                            $colLetters = preg_replace('/\d+/', '', $ref) ?: 'A';
                            $colIdx = 0;
                            for ($i = 0; $i < strlen($colLetters); $i++) {
                                $colIdx = $colIdx * 26 + (ord(strtoupper($colLetters[$i])) - 64);
                            }
                            $colIdx = max($colIdx - 1, 0);

                            $type = (string) $cell['t'];
                            $val = '';
                            if ($type === 's') {
                                $val = $sharedStrings[(int) $cell->v] ?? '';
                            } elseif ($type === 'inlineStr') {
                                $val = (string) $cell->is->t;
                            } else {
                                $val = (string) $cell->v;
                            }
                            $rowValues[$colIdx] = $val;
                        }
                        if (! empty($rowValues)) {
                            ksort($rowValues);
                            $maxKey = (int) array_key_last($rowValues);
                            $normalizedRow = [];
                            for ($i = 0; $i <= $maxKey; $i++) {
                                $normalizedRow[] = $rowValues[$i] ?? '';
                            }
                            $rows[] = $normalizedRow;
                        }
                    }

                    return $rows;
                }
            }
        }

        if ($ext === 'xls') {
            $content = file_get_contents($path);
            if ($content !== false && ($xml = @simplexml_load_string($content)) !== false) {
                $rows = [];
                foreach ($xml->Worksheet->Table->Row ?? [] as $rowNode) {
                    $rowValues = [];
                    foreach ($rowNode->Cell as $cell) {
                        $rowValues[] = (string) $cell->Data;
                    }
                    if (! empty($rowValues)) {
                        $rows[] = $rowValues;
                    }
                }

                return $rows;
            }
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            return [];
        }
        $firstLine = fgets($handle) ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);

        $rows = [];
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rows[] = array_map(fn ($v): string => (string) $v, $row);
        }
        fclose($handle);

        return $rows;
    }
}

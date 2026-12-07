<?php

namespace App\Libraries;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

class Excel
{
    private const KOLOM = [
        'customer' => ['customer', 'nama customer', 'customer name', 'pelanggan'],
        'part_no'  => ['part number', 'part no', 'part no.', 'partno', 'p/n', 'no part', 'kode part'],
        'name'     => ['part name', 'nama part', 'description', 'deskripsi'],
        'uom'      => ['uom', 'satuan', 'unit'],
    ];

    private const BULAN = [
        'jan' => 1, 'januari' => 1, 'january' => 1, 'feb' => 2, 'februari' => 2, 'february' => 2,
        'mar' => 3, 'maret' => 3, 'march' => 3, 'apr' => 4, 'april' => 4, 'mei' => 5, 'may' => 5,
        'jun' => 6, 'juni' => 6, 'june' => 6, 'jul' => 7, 'juli' => 7, 'july' => 7,
        'agu' => 8, 'agt' => 8, 'agustus' => 8, 'aug' => 8, 'august' => 8, 'sep' => 9, 'september' => 9,
        'okt' => 10, 'oktober' => 10, 'oct' => 10, 'october' => 10, 'nov' => 11, 'november' => 11,
        'des' => 12, 'desember' => 12, 'dec' => 12, 'december' => 12,
    ];

    public function read(string $path): array
    {
        $out = ['customers' => [], 'errors' => [], 'warnings' => []];

        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $rows = $reader->load($path)->getActiveSheet()->toArray(null, true, false, false);
        } catch (Throwable $e) {
            $out['errors'][] = 'File tidak dapat dibaca: ' . $e->getMessage();

            return $out;
        }

        $header = null;
        foreach (array_slice($rows, 0, 20, true) as $r => $row) {
            $map = [];
            $months = [];
            foreach ($row as $c => $cell) {
                $label = is_string($cell) ? strtolower(trim($cell)) : '';
                foreach (self::KOLOM as $key => $aliases) {
                    if ($label !== '' && ! isset($map[$key]) && in_array($label, $aliases, true)) {
                        $map[$key] = $c;
                        continue 2;
                    }
                }
                if (($period = $this->period($cell)) !== null) {
                    $months[$c] = $period;
                }
            }
            if (isset($map['part_no']) && $months) {
                $header = ['row' => $r, 'map' => $map, 'months' => $months];
                break;
            }
        }

        if (! $header) {
            $out['errors'][] = 'Header tidak ditemukan. File harus memiliki kolom "Part Number" dan kolom bulan (contoh: Jan 2027).';

            return $out;
        }
        if (! isset($header['map']['customer'])) {
            $out['errors'][] = 'Kolom "Customer" tidak ditemukan.';

            return $out;
        }

        $map  = $header['map'];
        $last = '';
        for ($r = $header['row'] + 1; $r < count($rows); $r++) {
            $row    = $rows[$r];
            $partNo = trim((string) ($row[$map['part_no']] ?? ''));

            if ($partNo === '' || preg_match('/^(grand\s*)?total/i', $partNo)) {
                continue;
            }

            $cust = trim((string) ($row[$map['customer']] ?? '')) ?: $last;
            if ($cust === '') {
                $out['warnings'][] = 'Baris ' . ($r + 1) . ': nama customer kosong, dilewati.';

                continue;
            }
            $last = $cust;

            $part = &$out['customers'][$cust]['parts'][$partNo];
            $part ??= [
                'name' => isset($map['name']) ? trim((string) ($row[$map['name']] ?? '')) : '',
                'uom'  => isset($map['uom']) ? (strtoupper(trim((string) ($row[$map['uom']] ?? ''))) ?: 'PCS') : 'PCS',
                'qty'  => [],
            ];

            foreach ($header['months'] as $c => $per) {
                $qty = $this->qty($row[$c] ?? null);
                if ($qty === null) {
                    $out['warnings'][] = 'Baris ' . ($r + 1) . " ({$partNo}): qty bulan " . bulan($per) . ' bukan angka, dianggap 0.';
                    $qty = 0;
                }
                $part['qty'][$per] = ($part['qty'][$per] ?? 0) + $qty;
            }
            unset($part);
        }

        foreach ($out['customers'] as &$c) {
            $c['periods'] = array_values($header['months']);
            sort($c['periods']);
            uksort($c['parts'], 'strnatcasecmp');
        }
        unset($c);

        if (! $out['customers']) {
            $out['errors'][] = 'Tidak ada data forecast di dalam file.';
        }

        return $out;
    }

    private function period($v): ?string
    {
        if (is_int($v) || is_float($v)) {
            return ($v > 20000 && $v < 90000) ? ExcelDate::excelToDateTimeObject($v)->format('Y-m') : null;
        }
        $t = strtolower(trim((string) $v));

        if (preg_match('/^(\d{4})[-\/](\d{1,2})$/', $t, $m)) {
            return sprintf('%04d-%02d', $m[1], $m[2]);
        }
        if (preg_match('/^([a-z]+)[\s\-\'\/]*(\d{2}|\d{4})$/', $t, $m) && isset(self::BULAN[$m[1]])) {
            $y = (int) $m[2] < 100 ? 2000 + (int) $m[2] : (int) $m[2];

            return sprintf('%04d-%02d', $y, self::BULAN[$m[1]]);
        }

        return null;
    }

    private function qty($v): ?int
    {
        if ($v === null || $v === '' || $v === '-') {
            return 0;
        }
        if (is_string($v)) {
            $v = str_replace(['.', ',', ' '], '', $v);
        }

        return is_numeric($v) ? max(0, (int) round((float) $v)) : null;
    }

    public function combine(array $data): string
    {
        $book = new Spreadsheet();

        $s1   = $book->getActiveSheet()->setTitle('Rekap Gabungan');
        $rows = [];
        foreach ($data['parts'] as $p) {
            $line = [$p['part_no'], $p['name'], $p['uom'], implode(', ', array_keys($p['customers']))];
            foreach ($data['periods'] as $per) {
                $line[] = $p['total'][$per] ?? 0;
            }
            $rows[] = $line;
        }
        $this->table($s1, 'REKAP FORECAST GABUNGAN', ['Part Number', 'Part Name', 'UOM', 'Customer'], $data['periods'], $rows);

        $s2   = $book->createSheet()->setTitle('Rincian per Customer');
        $rows = [];
        foreach ($data['parts'] as $p) {
            foreach ($p['customers'] as $cust => $qty) {
                $line = [$p['part_no'], $p['name'], $p['uom'], $cust];
                foreach ($data['periods'] as $per) {
                    $line[] = $qty[$per] ?? 0;
                }
                $rows[] = $line;
            }
        }
        $this->table($s2, 'RINCIAN FORECAST PER CUSTOMER', ['Part Number', 'Part Name', 'UOM', 'Customer'], $data['periods'], $rows);

        $book->setActiveSheetIndex(0);

        return $this->output($book);
    }

    public function customer(string $name, array $c): string
    {
        $book = new Spreadsheet();
        $rows = [];
        foreach ($c['parts'] as $no => $p) {
            $rows[] = array_merge([$no, $p['name'], $p['uom']], array_map(static fn ($per) => $p['qty'][$per] ?? 0, $c['periods']));
        }
        $this->table($book->getActiveSheet()->setTitle('Forecast'), 'FORECAST ' . strtoupper($name), ['Part Number', 'Part Name', 'UOM'], $c['periods'], $rows);

        return $this->output($book);
    }

    public function part(array $part, array $periods): string
    {
        $book = new Spreadsheet();
        $rows = [];
        foreach ($part['customers'] as $cust => $qty) {
            $rows[] = array_merge([$cust], array_map(static fn ($per) => $qty[$per] ?? 0, $periods));
        }
        $title = 'DETAIL PART ' . $part['part_no'] . ' - ' . $part['name'];
        $this->table($book->getActiveSheet()->setTitle('Detail Part'), $title, ['Customer'], $periods, $rows);

        return $this->output($book);
    }

    public function template(): string
    {
        $periods = [];
        for ($i = 1; $i <= 6; $i++) {
            $periods[] = date('Y-m', strtotime("first day of +{$i} month"));
        }
        $book  = new Spreadsheet();
        $sheet = $book->getActiveSheet()->setTitle('Forecast');
        $sheet->fromArray(array_merge(['Customer', 'Part Number', 'Part Name', 'UOM'], array_map('bulan', $periods)));
        $sheet->fromArray(array_merge(['Customer A', 'PN-0001', 'Contoh Part', 'PCS'], array_fill(0, 6, 1000)), null, 'A2');
        $this->style($sheet, 1, 4 + 6);

        return $this->output($book);
    }

    private function table(Worksheet $sheet, string $title, array $cols, array $periods, array $rows): void
    {
        $sheet->setCellValue('A1', $title)->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->setCellValue('A2', 'Diunduh: ' . date('d-m-Y H:i') . ' · Periode: ' . rentang($periods));

        $h       = 4;
        $first   = count($cols) + 1;
        $lastQty = $first + count($periods) - 1;
        $totCol  = Coordinate::stringFromColumnIndex($lastQty + 1);
        $sheet->fromArray(array_merge($cols, array_map('bulan', $periods), ['Total']), null, 'A' . $h);

        $r = $h + 1;
        foreach ($rows as $line) {
            $sheet->fromArray($line, null, 'A' . $r, true);
            $a = Coordinate::stringFromColumnIndex($first);
            $b = Coordinate::stringFromColumnIndex($lastQty);
            $sheet->setCellValue($totCol . $r, "=SUM({$a}{$r}:{$b}{$r})");
            $r++;
        }

        $sheet->setCellValue('A' . $r, 'TOTAL');
        for ($c = $first; $c <= $lastQty + 1; $c++) {
            $col = Coordinate::stringFromColumnIndex($c);
            $sheet->setCellValue($col . $r, '=SUM(' . $col . ($h + 1) . ':' . $col . ($r - 1) . ')');
        }
        $sheet->getStyle("A{$r}:{$totCol}{$r}")->getFont()->setBold(true);
        $sheet->getStyle("A{$r}:{$totCol}{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');

        $sheet->getStyle(Coordinate::stringFromColumnIndex($first) . ($h + 1) . ":{$totCol}{$r}")->getNumberFormat()->setFormatCode('#,##0');
        $this->style($sheet, $h, $lastQty + 1);
        $sheet->freezePane(Coordinate::stringFromColumnIndex($first) . ($h + 1));
    }

    private function style(Worksheet $sheet, int $headerRow, int $lastCol): void
    {
        $range = "A{$headerRow}:" . Coordinate::stringFromColumnIndex($lastCol) . $headerRow;
        $sheet->getStyle($range)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1E293B');
        for ($c = 1; $c <= $lastCol; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
        }
    }

    private function output(Spreadsheet $book): string
    {
        ob_start();
        (new Xlsx($book))->save('php://output');

        return (string) ob_get_clean();
    }
}

<?php

namespace App\Models;

class ForecastModel
{
    private string $file;
    private array $data = [];

    public function __construct()
    {
        $this->file = WRITEPATH . 'data/forecast.json';

        if (is_file($this->file)) {
            $this->data = json_decode((string) file_get_contents($this->file), true) ?: [];
        }
    }

    public function saveCustomer(string $name, array $customer, string $file): void
    {
        $this->data[$name] = [
            'file'        => $file,
            'imported_at' => date('Y-m-d H:i:s'),
            'periods'     => $customer['periods'],
            'parts'       => $customer['parts'],
        ];
        
        $this->write();ksort($this->data, SORT_NATURAL | SORT_FLAG_CASE);
    }

    public function reset(): void
    {
        $this->data = [];
        $this->write();
    }

    private function write(): void
    {
        if (! is_dir(dirname($this->file))) {
            mkdir(dirname($this->file), 0775, true);
        }
        file_put_contents($this->file, json_encode($this->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }

    public function customers(): array
    {
        return $this->data;
    }

    public function customer(string $name): ?array
    {
        return $this->data[$name] ?? null;
    }

    public function summary(): array
    {
        $rows = [];
        foreach ($this->data as $name => $c) {
            $total = 0;
            foreach ($c['parts'] as $p) {
                $total += array_sum($p['qty']);
            }
            $rows[$name] = [
                'name'        => $name,
                'file'        => $c['file'],
                'imported_at' => $c['imported_at'],
                'periods'     => $c['periods'],
                'parts'       => count($c['parts']),
                'total'       => $total,
            ];
        }

        return $rows;
    }

    public function combine(array $customers = [], ?string $from = null, ?string $to = null, ?string $partNo = null): array
    {
        $result = [
            'periods'         => [],
            'customers'       => [],
            'parts'           => [],
            'period_totals'   => [],
            'customer_totals' => [],
            'grand_total'     => 0,
        ];

        foreach ($this->data as $cust => $c) {
            if ($customers && ! in_array($cust, $customers, true)) {
                continue;
            }

            foreach ($c['parts'] as $no => $p) {
                $no = (string) $no;
                if ($partNo !== null && $no !== $partNo) {
                    continue;
                }

                foreach ($p['qty'] as $per => $qty) {
                    if (($from && $per < $from) || ($to && $per > $to)) {
                        continue;
                    }

                    $part = &$result['parts'][$no];
                    $part ??= ['part_no' => $no, 'name' => $p['name'], 'uom' => $p['uom'], 'customers' => [], 'total' => [], 'grand' => 0];

                    $part['customers'][$cust][$per] = $qty;
                    $part['total'][$per]            = ($part['total'][$per] ?? 0) + $qty;
                    $part['grand'] += $qty;
                    unset($part);

                    $result['periods'][$per]                = true;
                    $result['customers'][$cust]             = true;
                    $result['period_totals'][$per]          = ($result['period_totals'][$per] ?? 0) + $qty;
                    $result['customer_totals'][$cust][$per] = ($result['customer_totals'][$cust][$per] ?? 0) + $qty;
                    $result['grand_total'] += $qty;
                }
            }
        }

        $result['periods']   = array_keys($result['periods']);
        $result['customers'] = array_keys($result['customers']);
        sort($result['periods']);
        ksort($result['period_totals']);
        uksort($result['parts'], 'strnatcasecmp');

        return $result;
    }
}

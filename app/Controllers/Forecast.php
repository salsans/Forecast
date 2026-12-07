<?php

namespace App\Controllers;

use App\Libraries\Excel;
use App\Models\ForecastModel;

class Forecast extends BaseController
{
    private ForecastModel $model;
    private Excel $excel;

    public function __construct()
    {
        $this->model = new ForecastModel();
        $this->excel = new Excel();
    }

    private function page(string $view, string $title, array $data = []): string
    {
        $names  = array_keys($this->model->customers());
        $colors = $names ? array_combine($names, array_map('warna', array_keys($names))) : [];

        return view('layout', [
            'title'   => $title,
            'menu'    => $view,
            'content' => view($view, $data + ['colors' => $colors]),
        ]);
    }

    public function index()
    {
        $data = $this->model->combine();
        $top  = $data['parts'];
        uasort($top, static fn ($a, $b) => $b['grand'] <=> $a['grand']);

        return $this->page('dashboard', 'Dashboard Forecast', [
            'summary' => $this->model->summary(),
            'data'    => $data,
            'top'     => array_slice($top, 0, 8),
        ]);
    }

    public function import()
    {
        return $this->page('import', 'Impor Forecast', [
            'pending' => session('pending'),
        ]);
    }

    public function upload()
    {
        $file = $this->request->getFile('file');

        if (! $file || ! $file->isValid() || ! in_array(strtolower($file->getClientExtension()), ['xlsx', 'xls', 'csv'], true)) {
            return redirect()->to('import')->with('error', 'Pilih file Excel (.xlsx, .xls, atau .csv).');
        }

        $result = $this->excel->read($file->getTempName());

        if ($result['errors']) {
            return redirect()->to('import')->with('error', implode(' ', $result['errors']));
        }

        $result['file'] = $file->getClientName();
        session()->set('pending', $result);

        return redirect()->to('import');
    }

    public function save()
    {
        $pending = session('pending');
        if (! $pending) {
            return redirect()->to('import')->with('error', 'Tidak ada data untuk disimpan. Silakan unggah ulang file.');
        }

        foreach ($pending['customers'] as $name => $customer) {
            $this->model->saveCustomer($name, $customer, $pending['file']);
        }
        session()->remove('pending');

        return redirect()->to('/')->with('success', 'Forecast berhasil disimpan: ' . implode(', ', array_keys($pending['customers'])) . '.');
    }

    public function cancel()
    {
        session()->remove('pending');

        return redirect()->to('import');
    }

    public function reset()
    {
        $this->model->reset();

        return redirect()->to('import')->with('success', 'Seluruh data forecast telah dihapus.');
    }

    public function customer()
    {
        $customers = $this->model->customers();
        $name      = (string) $this->request->getGet('name') ?: array_key_first($customers);

        if (! isset($customers[$name])) {
            return $customers ? redirect()->to('customer') : redirect()->to('import')->with('error', 'Belum ada data forecast.');
        }

        return $this->page('customer', 'Forecast ' . $name, [
            'name'      => $name,
            'customer'  => $customers[$name],
            'customers' => array_keys($customers),
        ]);
    }

    private function filter(): array
    {
        $c    = $this->request->getGet('c');
        $from = $this->month($this->request->getGet('from'));
        $to   = $this->month($this->request->getGet('to'));

        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [is_array($c) ? $c : [], $from, $to];
    }

    private function month($value): ?string
    {
        $v = trim((string) $value);

        if (preg_match('/^(\d{4})-(\d{1,2})$/', $v, $m)) {
            [$year, $mon] = [(int) $m[1], (int) $m[2]];
        } elseif (preg_match('/^(\d{1,2})[\/\-](\d{4})$/', $v, $m)) {
            [$year, $mon] = [(int) $m[2], (int) $m[1]];
        } else {
            return null;
        }

        return ($mon >= 1 && $mon <= 12) ? sprintf('%04d-%02d', $year, $mon) : null;
    }

    public function combine()
    {
        [$selected, $from, $to] = $this->filter();
        $all                    = array_keys($this->model->customers());

        return $this->page('combine', 'Gabungan Forecast', [
            'months'   => $this->model->combine()['periods'],
            'all'      => $all,
            'selected' => $selected ?: $all,
            'from'     => $from,
            'to'       => $to,
            'detail'   => $this->request->getGet('detail') === '1',
            'data'     => $this->model->combine($selected, $from, $to),
            'query'    => (string) $this->request->getUri()->getQuery(),
        ]);
    }

    public function part()
    {
        $no  = (string) $this->request->getGet('no');
        $all = $this->model->combine();

        if ($no === '' || ! isset($all['parts'][$no])) {
            return $this->page('part_list', 'Detail per Part', ['data' => $all]);
        }

        $data = $this->model->combine([], null, null, $no);
        $part = $data['parts'][$no];
        $peak = array_keys($part['total'], max($part['total']))[0];

        return $this->page('part', 'Part ' . $no, [
            'part'     => $part,
            'periods'  => $data['periods'],
            'allParts' => $all['parts'],
            'peak'     => $peak,
        ]);
    }

    public function download(string $type)
    {
        switch ($type) {
            case 'combine':
                [$selected, $from, $to] = $this->filter();
                $content = $this->excel->combine($this->model->combine($selected, $from, $to));
                $name    = 'Forecast_Gabungan';
                break;

            case 'customer':
                $cust = (string) $this->request->getGet('name');
                $data = $this->model->customer($cust);
                if (! $data) {
                    return redirect()->to('customer');
                }
                $content = $this->excel->customer($cust, $data);
                $name    = 'Forecast_' . $cust;
                break;

            case 'part':
                $no   = (string) $this->request->getGet('no');
                $data = $this->model->combine([], null, null, $no);
                if (! isset($data['parts'][$no])) {
                    return redirect()->to('part');
                }
                $content = $this->excel->part($data['parts'][$no], $data['periods']);
                $name    = 'Forecast_Part_' . $no;
                break;

            default:
                $content = $this->excel->template();
                $name    = 'Template_Impor_Forecast';
        }

        $name = preg_replace('/[^A-Za-z0-9\-]+/', '_', $name) . '_' . date('Ymd') . '.xlsx';

        return $this->response->download($name, $content)
            ->setContentType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}

<div class="d-flex gap-2 mb-3 align-items-center flex-wrap">
    <select class="form-select form-select-sm w-auto" onchange="location.href='<?= site_url('part') ?>?no=' + encodeURIComponent(this.value)">
        <?php foreach ($allParts as $no => $p): ?>
            <option value="<?= esc($no) ?>" <?= (string) $no === $part['part_no'] ? 'selected' : '' ?>><?= esc($no . ' — ' . $p['name']) ?></option>
        <?php endforeach ?>
    </select>
    <span class="text-secondary small"><?= esc($part['name']) ?> · <?= esc($part['uom']) ?></span>
    <a href="<?= site_url('download/part?no=' . urlencode($part['part_no'])) ?>" class="btn btn-success btn-sm ms-auto"><i class="bi bi-download me-1"></i>Unduh Excel</a>
</div>

<div class="row g-3 mb-3">
    <?php foreach ([
        ['Total Qty Gabungan', angka($part['grand']), count($periods) . ' bulan'],
        ['Jumlah Customer', count($part['customers']), implode(', ', array_keys($part['customers']))],
        ['Rata-rata per Bulan', angka($part['grand'] / max(1, count($periods))), 'gabungan seluruh customer'],
        ['Bulan Tertinggi', angka($part['total'][$peak]), bulan($peak)],
    ] as [$label, $value, $note]): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="fc-card fc-kpi">
                <div class="fc-kpi-label"><?= $label ?></div>
                <div class="fc-kpi-value"><?= $value ?></div>
                <div class="fc-kpi-note"><?= esc($note) ?></div>
            </div>
        </div>
    <?php endforeach ?>
</div>

<div class="fc-card mb-3">
    <div class="fc-card-header"><h2 class="fc-card-title">Forecast per Bulan per Customer</h2></div>
    <div class="fc-card-body"><div class="fc-chart-box"><canvas id="chart"></canvas></div></div>
</div>

<div class="fc-card">
    <div class="fc-table-wrap">
        <table class="fc-table">
            <thead><tr><th class="sticky-1">Customer</th>
                <?php foreach ($periods as $per): ?><th class="num"><?= bulan($per) ?></th><?php endforeach ?>
                <th class="num col-total">Total</th><th class="num">Porsi</th></tr></thead>
            <tbody>
            <?php foreach ($part['customers'] as $c => $qty): ?>
                <tr>
                    <td class="sticky-1"><span class="fc-dot me-2" style="background: <?= $colors[$c] ?>"></span><?= esc($c) ?></td>
                    <?php foreach ($periods as $per): ?>
                        <td class="num <?= isset($qty[$per]) ? '' : 'zero' ?>"><?= isset($qty[$per]) ? angka($qty[$per]) : '–' ?></td>
                    <?php endforeach ?>
                    <td class="num col-total"><?= angka(array_sum($qty)) ?></td>
                    <td class="num muted"><?= number_format(array_sum($qty) / max(1, $part['grand']) * 100, 1, ',', '.') ?>%</td>
                </tr>
            <?php endforeach ?>
            </tbody>
            <tfoot><tr><td class="sticky-1">TOTAL</td>
                <?php foreach ($periods as $per): ?><td class="num"><?= angka($part['total'][$per] ?? 0) ?></td><?php endforeach ?>
                <td class="num col-total"><?= angka($part['grand']) ?></td><td class="num">100%</td></tr></tfoot>
        </table>
    </div>
</div>

<script>
    barChart('chart', <?= json_encode(array_map('bulan', $periods)) ?>, <?= json_encode(array_map(
        static fn ($c) => [
            'label'           => $c,
            'backgroundColor' => $colors[$c],
            'data'            => array_map(static fn ($per) => $part['customers'][$c][$per] ?? 0, $periods),
        ],
        array_keys($part['customers'])
    )) ?>);
</script>

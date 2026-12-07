<?php if (! $summary): ?>
    <div class="fc-card fc-empty">
        <i class="bi bi-inbox"></i>
        <div class="mb-3">Belum ada data forecast.</div>
        <a href="<?= site_url('import') ?>" class="btn btn-primary btn-sm">Impor Forecast</a>
    </div>
    <?php return ?>
<?php endif ?>

<div class="row g-3 mb-3">
    <?php foreach ([
        ['Customer', count($summary), 'memiliki forecast'],
        ['Part', count($data['parts']), count(array_filter($data['parts'], static fn ($p) => count($p['customers']) > 1)) . ' part dipesan > 1 customer'],
        ['Total Qty', angka($data['grand_total']), 'seluruh customer'],
        ['Horizon', count($data['periods']) . ' bulan', rentang($data['periods'])],
    ] as [$label, $value, $note]): ?>
        <div class="col-sm-6 col-xl-3">
            <div class="fc-card fc-kpi">
                <div class="fc-kpi-label"><?= $label ?></div>
                <div class="fc-kpi-value"><?= $value ?></div>
                <div class="fc-kpi-note"><?= $note ?></div>
            </div>
        </div>
    <?php endforeach ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-8">
        <div class="fc-card h-100">
            <div class="fc-card-header"><h2 class="fc-card-title">Total Forecast per Bulan</h2></div>
            <div class="fc-card-body"><div class="fc-chart-box"><canvas id="chart"></canvas></div></div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="fc-card h-100">
            <div class="fc-card-header"><h2 class="fc-card-title">Part dengan Qty Terbesar</h2></div>
            <div class="fc-card-body pt-2">
                <?php $max = max(array_column($top, 'grand')); ?>
                <?php foreach ($top as $p): ?>
                    <a href="<?= site_url('part?no=' . urlencode($p['part_no'])) ?>" class="d-block text-decoration-none text-reset py-2">
                        <div class="d-flex justify-content-between mb-1">
                            <span><b><?= esc($p['part_no']) ?></b> <span class="text-secondary small"><?= esc($p['name']) ?></span></span>
                            <b class="small"><?= angka($p['grand']) ?></b>
                        </div>
                        <div class="fc-bar"><span style="width: <?= round($p['grand'] / $max * 100) ?>%"></span></div>
                    </a>
                <?php endforeach ?>
            </div>
        </div>
    </div>
</div>

<div class="fc-card">
    <div class="fc-card-header">
        <h2 class="fc-card-title">Forecast per Customer</h2>
        <a href="<?= site_url('download/combine') ?>" class="btn btn-success btn-sm"><i class="bi bi-download me-1"></i>Unduh Gabungan</a>
    </div>
    <div class="fc-table-wrap">
        <table class="fc-table">
            <thead><tr><th>Customer</th><th>Periode</th><th class="num">Bulan</th><th class="num">Part</th><th class="num">Total Qty</th><th>Diimpor</th><th>File</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($summary as $c): ?>
                <tr>
                    <td><span class="fc-dot me-2" style="background: <?= $colors[$c['name']] ?>"></span><a class="fc-part-link" href="<?= site_url('customer?name=' . urlencode($c['name'])) ?>"><?= esc($c['name']) ?></a></td>
                    <td><?= rentang($c['periods']) ?></td>
                    <td class="num"><?= count($c['periods']) ?></td>
                    <td class="num"><?= $c['parts'] ?></td>
                    <td class="num fw-semibold"><?= angka($c['total']) ?></td>
                    <td class="muted"><?= date('d-m-Y H:i', strtotime($c['imported_at'])) ?></td>
                    <td class="muted"><?= esc($c['file']) ?></td>
                    <td class="text-end"><a href="<?= site_url('download/customer?name=' . urlencode($c['name'])) ?>" class="btn btn-light btn-sm" title="Unduh Excel"><i class="bi bi-download"></i></a></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    barChart('chart', <?= json_encode(array_map('bulan', $data['periods'])) ?>, <?= json_encode(array_map(
        static fn ($cust) => [
            'label'           => $cust,
            'backgroundColor' => $colors[$cust],
            'data'            => array_map(static fn ($per) => $data['customer_totals'][$cust][$per] ?? 0, $data['periods']),
        ],
        $data['customers']
    )) ?>);
</script>

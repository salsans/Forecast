<div class="fc-card">
    <div class="fc-card-header">
        <h2 class="fc-card-title">Daftar Part (<?= count($data['parts']) ?>)</h2>
        <input type="search" class="form-control form-control-sm" style="max-width: 260px" placeholder="Cari part..." data-search="#tbl">
    </div>
    <div class="fc-table-wrap">
        <table class="fc-table" id="tbl">
            <thead><tr><th>Part Number</th><th>Part Name</th><th>UOM</th><th>Customer</th><th>Periode</th><th class="num">Total Qty</th></tr></thead>
            <?php foreach ($data['parts'] as $p): ?>
                <tbody><tr>
                    <td><a class="fc-part-link" href="<?= site_url('part?no=' . urlencode($p['part_no'])) ?>"><?= esc($p['part_no']) ?></a></td>
                    <td><?= esc($p['name']) ?></td>
                    <td class="muted"><?= esc($p['uom']) ?></td>
                    <td><?php foreach (array_keys($p['customers']) as $c): ?><span class="fc-chip me-1"><span class="fc-dot" style="background: <?= $colors[$c] ?>"></span><?= esc($c) ?></span><?php endforeach ?></td>
                    <td class="muted"><?= rentang(array_keys($p['total'])) ?></td>
                    <td class="num fw-semibold"><?= angka($p['grand']) ?></td>
                </tr></tbody>
            <?php endforeach ?>
        </table>
    </div>
</div>

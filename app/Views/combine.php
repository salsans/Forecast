<div class="fc-card fc-card-body fc-filter mb-3">
    <form method="get">
        <label class="form-label">Customer yang digabung</label>
        <div class="mb-2">
            <?php foreach ($all as $c): ?>
                <label class="fc-check-customer">
                    <input type="checkbox" class="form-check-input" name="c[]" value="<?= esc($c) ?>" <?= in_array($c, $selected, true) ? 'checked' : '' ?>>
                    <span class="fc-dot" style="background: <?= $colors[$c] ?>"></span><?= esc($c) ?>
                </label>
            <?php endforeach ?>
        </div>
        <div class="row g-2 align-items-end">
            <?php foreach (['from' => ['Dari bulan', $from], 'to' => ['Sampai bulan', $to]] as $field => [$label, $value]): ?>
                <div class="col-auto">
                    <label class="form-label"><?= $label ?></label>
                    <select name="<?= $field ?>" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        <?php foreach ($months as $m): ?>
                            <option value="<?= $m ?>" <?= $m === $value ? 'selected' : '' ?>><?= bulan($m) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
            <?php endforeach ?>
            <div class="col-auto form-check form-switch ms-2 mb-1">
                <input class="form-check-input" type="checkbox" name="detail" value="1" id="detail" <?= $detail ? 'checked' : '' ?>>
                <label class="form-check-label small" for="detail">Rincian per customer</label>
            </div>
            <div class="col-auto">
                <button class="btn btn-primary btn-sm">Terapkan</button>
                <a href="<?= site_url('combine') ?>" class="btn btn-light btn-sm">Reset</a>
            </div>
            <div class="col-auto ms-auto">
                <a href="<?= site_url('download/combine') . ($query ? '?' . esc($query) : '') ?>" class="btn btn-success btn-sm"><i class="bi bi-download me-1"></i>Unduh Excel</a>
            </div>
        </div>
    </form>
</div>

<div class="fc-card">
    <div class="fc-card-header">
        <h2 class="fc-card-title"><?= count($data['parts']) ?> part · Total <?= angka($data['grand_total']) ?> · <?= rentang($data['periods']) ?></h2>
        <input type="search" class="form-control form-control-sm" style="max-width: 240px" placeholder="Cari part..." data-search="#tbl">
    </div>
    <div class="fc-table-wrap">
        <table class="fc-table" id="tbl">
            <thead><tr><th class="sticky-1">Part Number</th><th class="sticky-2">Part Name</th><th>Customer</th>
                <?php foreach ($data['periods'] as $per): ?><th class="num"><?= bulan($per) ?></th><?php endforeach ?><th class="num col-total">Total</th></tr></thead>
            <?php foreach ($data['parts'] as $p): ?>
                <tbody>
                <tr class="<?= $detail ? 'row-part' : '' ?>">
                    <td class="sticky-1"><a class="fc-part-link" href="<?= site_url('part?no=' . urlencode($p['part_no'])) ?>"><?= esc($p['part_no']) ?></a></td>
                    <td class="sticky-2"><?= esc($p['name']) ?></td>
                    <td><?php foreach (array_keys($p['customers']) as $c): ?><span class="fc-dot me-1" title="<?= esc($c) ?>" style="background: <?= $colors[$c] ?>"></span><?php endforeach ?></td>
                    <?php foreach ($data['periods'] as $per): ?><td class="num"><?= angka($p['total'][$per] ?? 0) ?></td><?php endforeach ?>
                    <td class="num col-total"><?= angka($p['grand']) ?></td>
                </tr>
                <?php if ($detail): foreach ($p['customers'] as $c => $qty): ?>
                    <tr class="row-child">
                        <td class="sticky-1"></td>
                        <td class="sticky-2"><span class="fc-dot me-1" style="background: <?= $colors[$c] ?>"></span><?= esc($c) ?></td>
                        <td></td>
                        <?php foreach ($data['periods'] as $per): ?>
                            <td class="num <?= isset($qty[$per]) ? '' : 'zero' ?>"><?= isset($qty[$per]) ? angka($qty[$per]) : '–' ?></td>
                        <?php endforeach ?>
                        <td class="num col-total"><?= angka(array_sum($qty)) ?></td>
                    </tr>
                <?php endforeach; endif ?>
                </tbody>
            <?php endforeach ?>
            <tfoot><tr><td class="sticky-1">TOTAL</td><td class="sticky-2"></td><td></td>
                <?php foreach ($data['periods'] as $per): ?><td class="num"><?= angka($data['period_totals'][$per]) ?></td><?php endforeach ?>
                <td class="num col-total"><?= angka($data['grand_total']) ?></td></tr></tfoot>
        </table>
    </div>
</div>

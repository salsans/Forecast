<?php $total = 0; foreach ($customer['parts'] as $p) { $total += array_sum($p['qty']); } ?>

<div class="d-flex gap-2 mb-3 align-items-center flex-wrap">
    <select class="form-select form-select-sm w-auto" onchange="location.href='<?= site_url('customer') ?>?name=' + encodeURIComponent(this.value)">
        <?php foreach ($customers as $c): ?><option <?= $c === $name ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach ?>
    </select>
    <span class="text-secondary small"><?= rentang($customer['periods']) ?> · <?= count($customer['periods']) ?> bulan · <?= count($customer['parts']) ?> part · Total <?= angka($total) ?></span>
    <a href="<?= site_url('download/customer?name=' . urlencode($name)) ?>" class="btn btn-success btn-sm ms-auto"><i class="bi bi-download me-1"></i>Unduh Excel</a>
</div>

<div class="fc-card">
    <div class="fc-table-wrap">
        <table class="fc-table">
            <thead><tr><th class="sticky-1">Part Number</th><th class="sticky-2">Part Name</th><th>UOM</th>
                <?php foreach ($customer['periods'] as $per): ?><th class="num"><?= bulan($per) ?></th><?php endforeach ?><th class="num col-total">Total</th></tr></thead>
            <tbody>
            <?php $sum = []; foreach ($customer['parts'] as $no => $p): ?>
                <tr>
                    <td class="sticky-1"><a class="fc-part-link" href="<?= site_url('part?no=' . urlencode($no)) ?>"><?= esc($no) ?></a></td>
                    <td class="sticky-2"><?= esc($p['name']) ?></td><td class="muted"><?= esc($p['uom']) ?></td>
                    <?php foreach ($customer['periods'] as $per): $q = $p['qty'][$per] ?? 0; $sum[$per] = ($sum[$per] ?? 0) + $q; ?>
                        <td class="num"><?= angka($q) ?></td>
                    <?php endforeach ?>
                    <td class="num col-total"><?= angka(array_sum($p['qty'])) ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
            <tfoot><tr><td class="sticky-1">TOTAL</td><td class="sticky-2"></td><td></td>
                <?php foreach ($customer['periods'] as $per): ?><td class="num"><?= angka($sum[$per] ?? 0) ?></td><?php endforeach ?>
                <td class="num col-total"><?= angka($total) ?></td></tr></tfoot>
        </table>
    </div>
</div>

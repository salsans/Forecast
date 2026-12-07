<?php if (! $pending): ?>
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="fc-card fc-card-body">
                <?= form_open_multipart('import/upload') ?>
                    <label class="fc-dropzone d-block mb-3">
                        <i class="bi bi-file-earmark-arrow-up"></i>
                        <div class="mt-2">Klik untuk memilih file forecast</div>
                        <div class="small text-secondary">Format .xlsx, .xls, atau .csv</div>
                        <input type="file" name="file" accept=".xlsx,.xls,.csv" class="form-control mt-3" required>
                    </label>
                    <button class="btn btn-primary"><i class="bi bi-search me-1"></i>Baca File</button>
                    <a href="<?= site_url('download/template') ?>" class="btn btn-outline-secondary">Unduh Template</a>
                <?= form_close() ?>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="fc-card fc-card-body small">
                <b>Format file</b>
                <ul class="ps-3 mt-2">
                    <li>Kolom: <b>Customer</b>, <b>Part Number</b>, Part Name, UOM, lalu kolom bulan.</li>
                    <li>Judul bulan: <code>Jan 2027</code>, <code>Jan-27</code>, <code>2027-01</code>, atau tanggal Excel.</li>
                    <li>Jumlah bulan bebas (3, 6, 12, dst.). Baris judul dan baris TOTAL diabaikan.</li>
                    <li>Impor ulang customer yang sama akan menggantikan forecast sebelumnya.</li>
                </ul>
                <?= form_open('import/reset', ['onsubmit' => "return confirm('Hapus seluruh data forecast?')"]) ?>
                    <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i>Hapus Semua Data</button>
                <?= form_close() ?>
            </div>
        </div>
    </div>
    <?php return ?>
<?php endif ?>

<div class="alert alert-info">File <b><?= esc($pending['file']) ?></b> berhasil dibaca. Periksa data di bawah, lalu klik <b>Simpan</b>.</div>

<?php if ($pending['warnings']): ?>
    <div class="alert alert-warning"><ul class="mb-0 ps-3"><?php foreach ($pending['warnings'] as $w): ?><li><?= esc($w) ?></li><?php endforeach ?></ul></div>
<?php endif ?>

<?php foreach ($pending['customers'] as $name => $c): ?>
    <div class="fc-card mb-3">
        <div class="fc-card-header">
            <h2 class="fc-card-title"><?= esc($name) ?></h2>
            <span class="small text-secondary"><?= count($c['parts']) ?> part · <?= rentang($c['periods']) ?> (<?= count($c['periods']) ?> bulan)</span>
        </div>
        <div class="fc-table-wrap" style="max-height: 320px">
            <table class="fc-table">
                <thead><tr><th>Part Number</th><th>Part Name</th><th>UOM</th>
                    <?php foreach ($c['periods'] as $per): ?><th class="num"><?= bulan($per) ?></th><?php endforeach ?><th class="num col-total">Total</th></tr></thead>
                <tbody>
                <?php foreach ($c['parts'] as $no => $p): ?>
                    <tr><td class="fw-semibold"><?= esc($no) ?></td><td><?= esc($p['name']) ?></td><td class="muted"><?= esc($p['uom']) ?></td>
                        <?php foreach ($c['periods'] as $per): ?><td class="num"><?= angka($p['qty'][$per] ?? 0) ?></td><?php endforeach ?>
                        <td class="num col-total"><?= angka(array_sum($p['qty'])) ?></td></tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endforeach ?>

<div class="d-flex gap-2">
    <?= form_open('import/save') ?><button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Simpan</button><?= form_close() ?>
    <a href="<?= site_url('import/cancel') ?>" class="btn btn-outline-secondary">Batal</a>
</div>

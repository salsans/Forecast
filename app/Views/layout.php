<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title) ?> · <?= APP_NAME ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= APP_VERSION ?>">
    <script src="<?= base_url('assets/vendor/chartjs/chart.umd.min.js') ?>"></script>
    <script>
        const fmt = new Intl.NumberFormat('id-ID');
        function barChart(id, labels, datasets) {
            new Chart(document.getElementById(id), {
                type: 'bar',
                data: { labels, datasets: datasets.map(d => ({ borderRadius: 4, maxBarThickness: 46, ...d })) },
                options: {
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 10 } },
                        tooltip: { callbacks: {
                            label: c => ` ${c.dataset.label}: ${fmt.format(c.parsed.y)}`,
                            footer: items => 'Total: ' + fmt.format(items.reduce((s, i) => s + i.parsed.y, 0)),
                        } },
                    },
                    scales: {
                        x: { stacked: true, grid: { display: false } },
                        y: { stacked: true, beginAtZero: true, ticks: { callback: v => fmt.format(v) } },
                    },
                },
            });
        }
    </script>
</head>
<body>
<?php
$nav = [
    ['dashboard', '/', 'bi-speedometer2', 'Dashboard'],
    ['customer', 'customer', 'bi-building', 'Forecast per Customer'],
    ['combine', 'combine', 'bi-layers', 'Gabungan Forecast'],
    ['part', 'part', 'bi-box-seam', 'Detail per Part'],
    ['import', 'import', 'bi-cloud-arrow-up', 'Impor Forecast'],
];
?>
<aside class="fc-sidebar">
    <div class="fc-brand d-flex align-items-center gap-2">
        <span class="fc-brand-mark"><i class="bi bi-graph-up-arrow"></i></span>
        <div>
            <div class="fc-brand-title"><?= APP_NAME ?></div>
            <div class="fc-brand-sub">Monitoring forecast customer</div>
        </div>
    </div>
    <nav class="fc-nav">
        <?php foreach ($nav as [$key, $url, $icon, $label]): ?>
            <a href="<?= site_url($url) ?>" class="<?= $menu === $key || ($key === 'part' && $menu === 'part_list') ? 'active' : '' ?>">
                <i class="bi <?= $icon ?>"></i><span><?= $label ?></span>
            </a>
        <?php endforeach ?>
    </nav>
    <div class="fc-sidebar-footer">Versi <?= APP_VERSION ?><br>Pembaruan terakhir:<br><?= APP_UPDATED ?></div>
</aside>

<main class="fc-main">
    <header class="fc-topbar"><h1><?= esc($title) ?></h1></header>
    <div class="fc-content">
        <?php foreach (['success' => 'success', 'error' => 'danger'] as $key => $type): ?>
            <?php if (session()->getFlashdata($key)): ?>
                <div class="alert alert-<?= $type ?>"><?= esc(session()->getFlashdata($key)) ?></div>
            <?php endif ?>
        <?php endforeach ?>

        <?= $content ?>
    </div>
</main>

<script>
    document.querySelectorAll('[data-search]').forEach(input => {
        input.addEventListener('input', () => {
            const q = input.value.trim().toLowerCase();
            document.querySelectorAll(input.dataset.search + ' tbody').forEach(tb => {
                tb.classList.toggle('d-none', q !== '' && !tb.textContent.toLowerCase().includes(q));
            });
        });
    });
</script>
</body>
</html>

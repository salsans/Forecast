<?php

define('APP_NAME', 'Sistem Forecast Customer');
define('APP_VERSION', '2.0.2');
define('APP_UPDATED', '06 Desember 2026, 16:20 WIB');

function bulan(string $period): string
{
    $nama = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    return $nama[(int) substr($period, 5, 2)] . ' ' . substr($period, 0, 4);
}

function rentang(array $periods): string
{
    if (! $periods) {
        return '-';
    }

    return count($periods) === 1 ? bulan(reset($periods)) : bulan(min($periods)) . ' – ' . bulan(max($periods));
}

function angka($value): string
{
    return number_format((float) $value, 0, ',', '.');
}

function warna(int $index): string
{
    $palet = ['#2563eb', '#f59e0b', '#10b981', '#8b5cf6', '#ef4444', '#06b6d4', '#ec4899', '#84cc16'];

    return $palet[$index % count($palet)];
}

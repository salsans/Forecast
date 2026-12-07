# Sistem Forecast Customer

Aplikasi web untuk impor, memantau, menggabungkan (combine), dan mengunduh forecast customer.
CodeIgniter 4 (Model–View–Controller) + PhpSpreadsheet. Data disimpan di file JSON, tanpa database.

Versi 2.0.0 — pembaruan terakhir 06 Desember 2026, 15:50 WIB.

## Struktur File

```
app/
  Controllers/Forecast.php   CONTROLLER  seluruh halaman (dashboard, impor, customer, gabungan, part, unduh)
  Models/ForecastModel.php   MODEL       baca/simpan data JSON + perhitungan gabungan
  Libraries/Excel.php        baca file Excel impor + buat file Excel unduhan
  Views/
    layout.php               kerangka halaman (menu samping)
    dashboard.php            ringkasan + grafik
    import.php               unggah file + pratinjau
    customer.php             forecast per customer
    combine.php              gabungan forecast per part
    part_list.php            daftar part
    part.php                 detail satu part
  Config/Routes.php          daftar URL
  Common.php                 versi aplikasi + fungsi format (bulan, angka)
writable/data/forecast.json  data (sudah berisi 3 customer contoh)
sample-data/                 3 file Excel contoh
```

## Menjalankan

Kebutuhan: PHP 8.2+ dengan ekstensi `intl`, `mbstring`, `zip`, `gd`. Folder `vendor/` sudah disertakan.

```
cd forecast-system
php spark serve
```

Buka `http://localhost:8080/`. Melalui XAMPP: salin ke `htdocs`, buka `http://localhost/forecast-system/public/`.

## Halaman

| URL | Fungsi |
|---|---|
| `/` | Dashboard: ringkasan, grafik total per bulan, part terbesar |
| `/import` | Unggah Excel → pratinjau → Simpan |
| `/customer?name=Customer A` | Forecast satu customer |
| `/combine` | Gabungan seluruh customer per part per bulan (filter customer & bulan) |
| `/part?no=FC-10009` | Detail satu part: rincian dan porsi per customer |
| `/download/combine`, `/download/customer?name=…`, `/download/part?no=…`, `/download/template` | Unduh Excel |

## Format File Impor

`Customer | Part Number | Part Name | UOM | Jan 2027 | Feb 2027 | ...`

- Judul bulan boleh tanggal Excel, `Jan 2027`, `Jan-27`, atau `2027-01`; jumlah bulan bebas.
- Baris judul di atas header dan baris TOTAL diabaikan.
- Impor ulang customer yang sama menggantikan forecast sebelumnya.

## Data Contoh (`sample-data/`)

| File | Customer | Part | Horizon |
|---|---|---|---|
| Forecast_Customer_A_3bulan.xlsx | Customer A | 10 | 3 bulan (Jan–Mar 2027) |
| Forecast_Customer_B_6bulan.xlsx | Customer B | 10 | 6 bulan (Jan–Jun 2027) |
| Forecast_Customer_C_12bulan.xlsx | Customer C | 10 | 12 bulan (Jan–Des 2027) |

Part FC-10009 dan FC-10010 dipesan ketiga customer sehingga hasil gabungan langsung terlihat.
Untuk mengosongkan data: tombol **Hapus Semua Data** di halaman Impor, atau hapus `writable/data/forecast.json`.

# ABM Farm Solution

Sistem manajemen peternakan ayam petelur. Acuan kebutuhan: dokumen
*ABM Farm Solution – Acuan Perancangan* v1.0.

**Stack:** Laravel 13 (backend) · Inertia 3 + Vue 3 + Tailwind 4 (aplikasi web gaya HP / PWA) · PostgreSQL (dev sementara SQLite) · PHP 8.3

## Yang sudah ada (potongan pertama Fase 1)

| Modul | Isi |
|---|---|
| Hak akses | Login individual, 6 peran (Owner, Supervisor, Petugas Kandang/Gudang/Penjualan, Staf Keuangan), dicek di server |
| Audit | Setiap perubahan data penting dicatat (pengguna, waktu, nilai sebelum/sesudah) |
| Master data | Kandang, vendor, bahan pakan, formulasi (total wajib 100%) |
| Populasi | Check-in ayam, kematian, afkir, keluar lain, pindah kandang, umur, mortalitas kumulatif |
| Persediaan pakan | Penerimaan → batch FIFO, pemakaian dengan target vs realisasi, alokasi FIFO otomatis, pembatalan dengan alasan |
| Dashboard | Populasi, kematian, stok & nilai persediaan, biaya pakan bulan ini |

### Aturan bisnis yang ditegakkan

- Populasi tidak boleh negatif, termasuk saat input mundur tanggal.
- Stok tidak boleh negatif; pemakaian ditolak bila stok kurang.
- FIFO hanya mengambil batch yang sudah diterima pada tanggal pemakaian.
- Ongkir/biaya tambahan masuk ke biaya per kg batch.
- Dokumen yang sudah diposting tidak bisa diubah; koreksi lewat **Batalkan** (wajib alasan).
- Selisih realisasi vs target di atas toleransi (default 5%, `FARM_FEED_VARIANCE_TOLERANCE`) wajib diberi keterangan.
- Harga beli, nilai stok dan biaya hanya terlihat oleh Owner dan Supervisor.

### Alur kerja pemakaian pakan

Petugas kandang membuat **draft** realisasi → Supervisor / Petugas gudang / Owner **memposting**
→ stok berkurang dari batch tertua dan biaya konsumsi dihitung.

## Menjalankan di laptop

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate:fresh --seed     # membuat akun dan data simulasi
php artisan serve                    # buka http://localhost:8000
```

Akun pengembangan ada di `database/seeders/DatabaseSeeder.php`. Data demo
(`DemoDataSeeder`) memakai angka simulasi dari dokumen acuan, **bukan data aktual**.

### Pindah ke PostgreSQL

1. Jalankan service `postgresql-x64-17` (butuh hak administrator) dan buat database `abm_farm`.
2. Ubah `.env`:
   ```
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=abm_farm
   DB_USERNAME=postgres
   DB_PASSWORD=...
   ```
3. `php artisan migrate:fresh --seed`

## Pengujian

```bash
php artisan test
```

Mencakup contoh FIFO dari dokumen (50 kg @Rp6.000 + 50 kg @Rp6.800 = Rp640.000),
target pakan 3.000 ekor × 110 g = 330 kg, validasi populasi, serta akses per peran.

## Berikutnya

- Laporan harian petugas (produksi telur Grade A/B/C & pecah, satuan butir/rak)
- Stok telur dan penjualan per grade
- Penyesuaian stok & stok opname
- Form petugas versi ponsel (PWA) dengan simpan offline ringan

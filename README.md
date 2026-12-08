# ABM Farm Solution

Sistem manajemen peternakan ayam petelur. Acuan kebutuhan: dokumen
*ABM Farm Solution – Acuan Perancangan* v1.0.

**Stack:** Laravel 13 (backend) · Inertia 3 + Vue 3 + Tailwind 4 (aplikasi web gaya HP / PWA) · PostgreSQL (dev sementara SQLite) · PHP 8.3

## Yang sudah ada

| Modul | Isi |
|---|---|
| Hak akses | Login individual, 6 peran (Owner, Supervisor, Petugas Kandang/Gudang/Penjualan, Staf Keuangan), dicek di server |
| Audit | Setiap perubahan data penting dicatat (pengguna, waktu, nilai sebelum/sesudah) |
| Master data | Kandang, vendor, bahan pakan, formulasi (total wajib 100%), pelanggan, harga telur per rak |
| Populasi | Check-in ayam, kematian, afkir, keluar lain, pindah kandang, umur, mortalitas kumulatif |
| Persediaan pakan | Penerimaan → batch FIFO, pemakaian dengan target vs realisasi, alokasi FIFO otomatis, pembatalan dengan alasan |
| Produksi telur | Laporan harian per kandang (Grade A/B/C & pecah, dalam butir), total, komposisi grade, produksi per ekor (HD), perbandingan dengan kemarin; draft → posting Supervisor |
| Stok telur | Stok per grade dalam butir, tampil rak + sisa butir (1 rak = `FARM_EGGS_PER_TRAY`, default 30), telur keluar & penyesuaian |
| Penjualan telur | Grade A/B/C dalam rak dan/atau butir, harga snapshot per transaksi, diskon, tunai/transfer/kredit, pembayaran sebagian, piutang & jatuh tempo, status penyerahan |
| Beranda | Tugas laporan harian per kandang, hal yang perlu ditindak, populasi, telur hari ini, stok telur & pakan, penjualan bulan ini (nilai jual, uang diterima, piutang dipisah) |
| Aplikasi HP | PWA bisa dipasang di layar utama, navigasi bawah, tombol Lapor cepat |

### Aturan bisnis yang ditegakkan

- Populasi tidak boleh negatif, termasuk saat input mundur tanggal.
- Stok tidak boleh negatif; pemakaian ditolak bila stok kurang.
- FIFO hanya mengambil batch yang sudah diterima pada tanggal pemakaian.
- Ongkir/biaya tambahan masuk ke biaya per kg batch.
- Dokumen yang sudah diposting tidak bisa diubah; koreksi lewat **Batalkan** (wajib alasan).
- Selisih realisasi vs target di atas toleransi (default 5%, `FARM_FEED_VARIANCE_TOLERANCE`) wajib diberi keterangan.
- Harga beli, nilai stok dan biaya hanya terlihat oleh Owner dan Supervisor.
- Stok telur tidak boleh negatif; satu laporan produksi per kandang per tanggal.
- Produksi yang sudah diposting hanya bisa dibatalkan bila telurnya masih ada di stok.
- Harga jual hanya diubah Owner, dengan tanggal berlaku; transaksi lama tidak ikut berubah.
- Penjualan yang belum lunas wajib punya jatuh tempo; pembayaran tidak boleh melebihi sisa tagihan.
- Penjualan yang sudah menerima pembayaran tidak bisa dibatalkan dari aplikasi.

### Alur kerja pemakaian pakan

Petugas kandang membuat **draft** realisasi → Supervisor / Petugas gudang / Owner **memposting**
→ stok berkurang dari batch tertua dan biaya konsumsi dihitung.

## Menjalankan di laptop

```bash
composer install
npm install && npm run build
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
target pakan 3.000 ekor × 110 g = 330 kg, validasi populasi, stok dan penjualan telur
(rak + butir, harga snapshot, piutang), serta akses per peran.

## Daftar pekerjaan

Disusun mengikuti tahapan di dokumen acuan (bagian 19). Centang bila sudah selesai.

### Fase 1: inti aplikasi

- [x] Login dan hak akses per peran
- [x] Master kandang, siklus, check-in, populasi, kematian, afkir
- [x] Master bahan pakan dan formulasi, kebutuhan pakan harian
- [x] Penerimaan dan persediaan pakan FIFO, pemakaian aktual dengan alokasi FIFO
- [x] Produksi telur per grade dan stok telur
- [x] Harga dan penjualan telur per grade
- [ ] **Biaya operasional**: gaji, listrik, air, obat, perawatan, dan biaya lain per bulan atau per kandang
- [ ] **HPP telur**: modal per butir dan per rak (biaya pakan FIFO + biaya operasional ÷ produksi)
- [ ] **Dashboard Owner**: grafik produksi, penjualan, biaya, dan laba; filter tanggal dan kandang
- [ ] **Laporan dasar**: harian, mingguan, bulanan, dan per siklus
- [ ] **Target produksi telur**: bandingkan produksi dengan target, bukan hanya dengan kemarin

### Fase 2: pengelolaan lanjutan

- [ ] Obat, vaksin, dan kesehatan: master, jadwal, realisasi pemberian, pengingat
- [x] Vendor dan pelanggan
- [x] Piutang pelanggan dan pembayarannya
- [ ] Utang ke vendor: pembelian pakan secara kredit dan pembayarannya
- [ ] Arus kas: uang masuk dan keluar dalam satu tempat
- [ ] Stok opname pakan (hitung fisik gudang lalu penyesuaian); untuk telur penyesuaian sudah ada
- [ ] Rekomendasi pembelian pakan: perkiraan stok habis dan jumlah yang perlu dibeli
- [ ] Peringatan dini lengkap: produksi turun, kematian melonjak, pakan menyimpang (yang sudah ada: stok pakan menipis, piutang lewat tempo)
- [ ] Ekspor laporan ke PDF dan Excel
- [ ] Halaman riwayat perubahan data (audit log sudah tercatat, belum ada tampilannya)
- [ ] Analisis perbandingan antar kandang dan antar periode

### Fase 3: lanjutan

- [ ] Prediksi produksi
- [ ] Prediksi kebutuhan dan biaya pakan
- [ ] Analisis tren harga jual
- [ ] Notifikasi WhatsApp
- [ ] Mode offline dan sinkronisasi
- [ ] Integrasi sensor suhu dan kelembapan

### Agar bisa dipakai sungguhan

- [ ] Pindah database ke PostgreSQL
- [ ] Pasang di server dengan alamat web HTTPS
- [ ] Pencadangan data otomatis
- [ ] Bersihkan cabang lama di GitHub yang isinya sudah ada di `main`

### Keputusan yang masih perlu dijawab (dokumen bagian 20)

Sementara ini aplikasi memakai asumsi berikut. Ubah bila jawabannya berbeda.

| Pertanyaan | Asumsi saat ini |
|---|---|
| Apakah 1 rak selalu 30 butir? | Ya, bisa diubah lewat `FARM_EGGS_PER_TRAY` |
| Standar Grade A, B, C? | Belum ditetapkan; petugas memilah sesuai kebiasaan |
| Apakah telur pecah bisa dijual? | Tidak; dicatat sebagai stok tersendiri dan bisa dibuang |
| Apakah stok telur dipisah per tanggal produksi? | Tidak |
| Apakah harga bisa berbeda per pelanggan? | Tidak; satu harga per grade, harga per transaksi masih bisa diubah |
| Penjualan tunai, kredit, atau keduanya? | Keduanya, dengan pembayaran sebagian |

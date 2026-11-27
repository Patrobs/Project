# UPDATE FITUR SIMIK SUCOFINDO

Update ini dibuat dengan prinsip **perubahan minimal**. Struktur Laravel, modul Barang, Monitoring, Unit Kerja, Lembaga Kalibrasi, User, login, serta database lama tetap dipertahankan. Fitur tambahan menggunakan migration baru.

## Fitur yang Ditambahkan

1. **QR Code & Barcode Inventaris**
   - Tombol QR pada setiap baris Barang.
   - Label dapat dicetak.
   - QR mengarah ke data/label barang di SIMIK.
   - Barcode Code 128 menggunakan Tag Number (atau ID SIMIK jika Tag Number kosong).

2. **Stok Masuk/Keluar FIFO + Expiry Date**
   - Menu baru: `Stok & FIFO`.
   - Barang Habis Pakai disimpan per batch/lot.
   - Stok keluar otomatis mengambil batch dengan tanggal masuk paling lama (FIFO).
   - Batch yang sudah expired tidak dapat dipakai untuk stok keluar.
   - Riwayat transaksi dan nilai pemakaian tercatat.

3. **Budgeting per Divisi / Cost Tracking**
   - Menu baru: `Budget Divisi`.
   - Anggaran ditetapkan per Unit Kerja dan tahun.
   - Realisasi dihitung otomatis dari nilai barang yang keluar ke unit tersebut.
   - Status: Terkendali, Perlu Dipantau, Kritis, Melebihi Anggaran.
   - Sistem memberikan rekomendasi singkat untuk evaluasi penggunaan.

4. **Notifikasi Stok Minimum ke Procurement**
   - Stok minimum ditentukan di master Barang.
   - Setelah stok keluar, sistem mengecek stok minimum secara otomatis.
   - Notifikasi internal dibuat pada menu `Notifikasi`.
   - Email otomatis aktif jika `PROCUREMENT_EMAIL` dan konfigurasi MAIL Laravel sudah diisi.
   - WhatsApp otomatis aktif jika webhook WhatsApp API perusahaan/provider diisi.

5. **Peminjaman Alat Non-Habis Pakai**
   - Menu baru: `Peminjaman Alat`.
   - Barang Non Habis Pakai dapat ditandai `Dapat Dipinjam` pada master Barang.
   - Catat peminjam, unit, tanggal pinjam, rencana kembali, kondisi keluar/masuk, dan pengembalian.
   - Alat yang masih dipinjam tidak dapat dipinjam lagi sampai dikembalikan.

6. **Audit Trail Aktivitas Pengguna**
   - Menu baru: `Audit Trail`.
   - Mencatat CREATE, UPDATE, DELETE pada data utama dan fitur baru.
   - Mencatat LOGIN dan LOGOUT.
   - Menyimpan pengguna, waktu, jenis data, ID, nilai sebelum/sesudah, IP, dan user agent.
   - Riwayat transaksi membuat barang yang sudah memiliki riwayat tidak dapat dihapus dari UI.

7. **Pengingat Expiry Date**
   - Batch bahan yang akan expired dalam 30 hari ditampilkan sebagai peringatan.
   - Batch expired tetap tercatat tetapi tidak ikut stok layak pakai untuk proses keluar.

8. **Data Inventaris Lebih Lengkap**
   - Jenis Inventaris: Habis Pakai / Non Habis Pakai.
   - Kategori Barang.
   - Satuan.
   - Stok Minimum.
   - Lokasi.
   - Tanggal Perolehan.
   - Harga Perolehan.
   - Dapat Dipinjam.
   - Keterangan.

9. **Filter Stok Minimum**
   - Tersedia pada menu Barang.
   - Dashboard juga menampilkan jumlah item yang sudah mencapai stok minimum.

10. **Jadwal Maintenance Inventaris**
    - Menu baru: `Maintenance`.
    - Terhubung dengan data Monitoring yang sudah ada.
    - Data maintenance terakhir, interval hari, maintenance berikutnya, dan catatan.
    - Jika tanggal berikutnya dikosongkan, sistem dapat menghitung `tanggal terakhir + interval`.
    - Pengingat maintenance 14 hari sebelum jadwal.

## Cara Update Database Lama

JANGAN gunakan `migrate:fresh` karena akan menghapus data lama.

Setelah mengganti project dengan versi update ini, buka terminal pada folder project lalu jalankan:

```bash
php artisan optimize:clear
php artisan migrate
```

Setelah migration berhasil:

```bash
php artisan inventory:check-alerts
php artisan serve
```

## Agar Notifikasi Otomatis Berjalan

Untuk pengembangan/demo di Laragon, buka terminal kedua:

```bash
php artisan schedule:work
```

Scheduler sudah disiapkan untuk memeriksa stok minimum, expiry, dan maintenance setiap hari pukul 08:00.

Untuk server produksi, jalankan Laravel Scheduler melalui cron/Task Scheduler sesuai environment server.

## Konfigurasi Email Procurement

Isi `.env`, contoh:

```env
PROCUREMENT_EMAIL=procurement@perusahaan.co.id
```

Kemudian isi konfigurasi `MAIL_*` Laravel sesuai SMTP perusahaan.

## Konfigurasi WhatsApp Procurement

Karena WhatsApp tidak mengizinkan pengiriman otomatis hanya dengan nomor telepon, diperlukan WhatsApp Business API/provider yang memiliki endpoint webhook/API.

Isi:

```env
PROCUREMENT_WHATSAPP=628xxxxxxxxxx
PROCUREMENT_WHATSAPP_WEBHOOK=https://endpoint-provider-whatsapp-anda
```

Sistem mengirim payload:

```json
{
  "to": "628xxxxxxxxxx",
  "message": "[SIMIK] ..."
}
```

Sesuaikan endpoint/provider jika format API WhatsApp perusahaan berbeda.

## Catatan Data Lama

Data Barang yang sudah ada otomatis dianggap **Non Habis Pakai** agar data lama tetap aman dan tidak berubah perilakunya. Untuk bahan/reagen/ATK yang perlu stok FIFO:

1. Edit Barang.
2. Ubah `Jenis Inventaris` menjadi `Habis Pakai`.
3. Isi `Satuan` dan `Stok Minimum`.
4. Masuk ke `Stok & FIFO`.
5. Input batch awal melalui `Stok Masuk` beserta tanggal masuk dan expiry date jika ada.

Untuk laptop, kalkulator, stapler, dan alat kecil lainnya:

1. Pertahankan `Non Habis Pakai`.
2. Centang `Dapat Dipinjam`.
3. Gunakan menu `Peminjaman Alat` untuk keluar-kembalinya barang.

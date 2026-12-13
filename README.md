# STEKOM Library

STEKOM Library adalah aplikasi Laravel untuk mengelola katalog dan stok buku,
barcode, serta peminjaman buku fisik maupun digital.

## Persyaratan

Pasang perangkat dan ekstensi PHP yang tercantum di
[requirements.txt](requirements.txt). Database bawaan menggunakan SQLite, jadi
ekstensi PHP `pdo_sqlite` dan `sqlite3` harus aktif.

## Fork dan clone

1. Fork repositori `haneya-hnsk/stekom-library` di GitHub.
2. Clone fork milik Anda melalui PowerShell:

   ```powershell
   git clone https://github.com/<nama-akun-GitHub-Anda>/stekom-library.git
   Set-Location stekom-library
   ```

## Instalasi pertama di Windows

Jalankan installer dari folder utama proyek:

```powershell
powershell -ExecutionPolicy Bypass -File .\install.ps1
```

Installer akan memeriksa perangkat yang dibutuhkan, membuat `.env` dan file
SQLite jika belum ada, menyiapkan session untuk konfigurasi lokal, memasang
dependensi Composer dan npm, menjalankan migrasi serta data contoh, lalu
membangun aset frontend. Installer tidak mengganti file `.env` yang sudah ada
dan tidak merotasi `APP_KEY` yang sudah terisi. Jika konfigurasi session masih
menggunakan `database`, installer mengubahnya menjadi `file` karena proyek
belum memiliki tabel `sessions`.

Setelah instalasi selesai, jalankan aplikasi:

```powershell
composer run dev
```

Buka [http://localhost:8000](http://localhost:8000). Perintah tersebut
menjalankan server Laravel, worker antrean, dan Vite. Tekan `Ctrl+C` untuk
menghentikan proses.

Pemindai barcode menggunakan kamera perangkat. Izinkan akses kamera di browser;
kamera hanya dapat digunakan melalui `localhost` saat pengembangan lokal atau
koneksi HTTPS saat aplikasi diterapkan.

## Memperbarui fork setelah pull

Sebelum memperbarui, commit atau simpan sementara perubahan lokal. Tambahkan
repositori utama sebagai `upstream` satu kali, lalu ambil perubahan terbaru:

```powershell
git remote add upstream https://github.com/haneya-hnsk/stekom-library.git
git fetch upstream
git switch main
git merge upstream/main
git push origin main
```

Jika remote `upstream` sudah ada, lewati perintah `git remote add`. Setelah
memperbarui kode, pasang perubahan dependensi dan migrasi:

```powershell
composer install
npm install
php artisan migrate
```

Jalankan `npm run build` bila dependensi atau aset frontend berubah. Untuk
menambahkan data contoh, jalankan `php artisan db:seed`; proses ini aman
dijalankan berulang kali.

## Perintah berguna

Jalankan seluruh pengujian:

```powershell
php artisan test --compact
```

Jalankan server pengembangan saja:

```powershell
php artisan serve
```

Bangun aset frontend untuk produksi:

```powershell
npm run build
```

## Catatan data dan keamanan

File `.env` dan `database/database.sqlite` bersifat lokal. Jangan unggah `.env`
ke repositori karena dapat berisi konfigurasi atau informasi rahasia.

`php artisan migrate:fresh --seed` akan menghapus semua tabel dan data lokal
sebelum membuatnya kembali. Jalankan hanya jika Anda memang ingin menghapus
database lokal.

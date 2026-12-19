# Impor antropometri

Gunakan CSV UTF-8 privat dengan kolom `nama,tanggal_lahir,jenis_kelamin,nik,nama_ibu,nama_ayah,alamat,rt,rw,tanggal_ukur,bb,pb_tb,lk,lila`. Tanggal memakai YYYY-MM-DD dan jenis kelamin L atau P. NIK boleh kosong. Simpan berkas di luar repositori.

Periksa dahulu tanpa menulis data.

```sh
php artisan anak:impor-antropometri /lokasi/privat/data.csv --dry-run
```

Setelah memeriksa cadangan database, jalankan impor pada lingkungan tujuan.

```sh
php artisan anak:impor-antropometri /lokasi/privat/data.csv
```

Untuk menghapus lunak anak contoh yang sudah dipastikan ID-nya, tambahkan `--hapus-demo=ID` untuk setiap ID pada perintah impor. Penghapusan tidak dilakukan secara otomatis. Data yang sudah cocok berdasarkan NIK atau nama, tanggal lahir, dan jenis kelamin tidak dibuat ulang. Pengukuran pada tanggal yang sama dipertahankan.

Baris sumber yang tidak memiliki jenis kelamin atau tanggal lahir yang valid perlu diperiksa sebelum diimpor. Jangan menebak nilai yang kosong.

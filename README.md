# Qiara Kos · Fase 4

Aplikasi PHP untuk katalog publik, portal penghuni dan workspace staf Qiara Student House di Situgede. Tampilan desktop dan HP mengikuti delapan frame prototipe Figma. PHP membaca data dari PostgreSQL Supabase melalui PDO. Aplikasi memakai sesi PHP untuk login.

## Pasang database Supabase

Gunakan SQL Editor di project tujuan. SQL fase 3 v3 dari kelompok menjadi acuan sepuluh tabel, ID CHAR(7), tujuh gedung, dan 54 kamar.

| Kondisi database | SQL yang dijalankan |
|---|---|
| Kosong | Jalankan berkas `sql/01_schema_qiara_kos.sql` sampai `sql/13_operasional.sql` sesuai urutan. |
| Sepuluh tabel dan data v3 sudah ada | Jalankan berkas `sql/03_fase4.sql` sampai `sql/13_operasional.sql` sesuai urutan. |
| Skema `qiara` fase 4 sudah terpasang | Jalankan migrasi berikutnya yang belum diterapkan sampai nomor 13. Migrasi 06 menetapkan tarif awal Rp1.500.000 per bulan jika belum diterapkan. |

Jalankan setiap berkas sebagai satu kesatuan. Migrasi fase 4 menambahkan skema privat, indeks kontrak aktif, pemicu perubahan, serta pembatasan akses Data API pada tabel kos. Backend terhubung sebagai pemilik tabel melalui koneksi server. Jika sudah ada dua kontrak aktif pada satu kamar, transaksi migrasi dibatalkan oleh indeks unik. Periksa data tersebut sebelum meneruskan. Saat memasang di Supabase, migrasi mendaftarkan pekerjaan pengingat dan kedaluwarsa ke pg_cron jika ekstensi tersedia.

## Hubungkan PHP

1. Dari **Connect → Session pooler** di Supabase, salin host, port, database, user dan password database. Koneksi langsung juga didukung jika host PHP dapat menjangkaunya. Mode sesi mendukung `LISTEN` untuk pembaruan langsung. [Dokumentasi koneksi Supabase](https://supabase.com/docs/guides/database/connecting-to-postgres)
2. Isi `.env` di folder proyek, mengikuti `.env.example`. Biarkan `PGSSLMODE=require` untuk Supabase. `ADMIN_WHATSAPP` memakai nomor 0819-1979-0920. Isi `BCA_ACCOUNT_NUMBER` dan `BCA_ACCOUNT_NAME` dengan rekening tujuan booking tamu yang disetujui pengelola, dan `PAYMENT_INSTRUCTIONS` untuk petunjuk pembayaran di portal penghuni. Atur `APP_URL` ke alamat aplikasi untuk tautan aktivasi.
3. Gunakan PHP 8.2 atau lebih baru dengan `pdo_pgsql` dan `fileinfo`. Dari folder proyek di laptop ini, jalankan perintah berikut.

```powershell
C:\xampp\php\php.exe -d upload_max_filesize=5M -d post_max_size=7M -S 127.0.0.1:8000 -t public
```

Buka [Qiara Kos lokal](http://127.0.0.1:8000/). Untuk hosting PHP gunakan Dockerfile Apache yang disertakan dan pasang variabel lingkungan melalui host. Document root adalah `public/`. Sesi PHP membutuhkan penyimpanan persisten atau penyimpanan sesi bersama jika memakai beberapa instance.

## Akun

Penghuni baru dapat mendaftar dari layar masuk. Untuk identitas penghuni fase 3 yang sudah tercatat dan untuk staf, pengelola membuat tautan aktivasi satu kali dari terminal server. Masukkan email milik orang yang bersangkutan.

Untuk masuk sebagai admin, pilih **Staf & Manager** di halaman **Masuk ke portal**. Gunakan email dan kata sandi akun admin yang sudah diaktifkan.

```text
php bin/akun.php staf STF02 email-admin@domain-anda.id
php bin/akun.php staf STF01 email-manager@domain-anda.id
php bin/akun.php penghuni PGH01 email-penghuni@domain-anda.id
php bin/akun.php pulihkan email-penghuni@domain-anda.id
```

Tautan berlaku 30 menit. Sesudah pemilik menentukan sandi, ia bisa masuk dengan email atau nomor WhatsApp terdaftar. Peran staf ditentukan lewat tabel staf_administrasi dan manager. Reset sandi mencabut sesi akun sebelumnya. Pada layar lupa sandi, penghuni dapat menghubungi admin untuk verifikasi identitas.

Pada booking baru, calon penghuni memilih kata sandi saat mengisi biodata. Sistem membuat akun yang langsung bisa dipakai dengan email dan kata sandi tersebut setelah pembayaran dikonfirmasi. Penghuni yang sudah punya akun dapat memakai kredensial yang sama. Booking lama yang dibuat sebelum ada kolom kata sandi masih bisa diaktifkan dari **Booking saya**. Pengelola juga bisa memberikan tautan **pulihkan** untuk akun lama setelah memverifikasi identitas penghuni.

## Alur aplikasi

- **Katalog publik.** Pilih gedung, cari nomor atau tipe kamar, batasi tarif, lihat galeri dan fasilitas, buka lokasi di Maps, atau hubungi admin via WhatsApp.
- **Detail kamar.** Semua kamar menampilkan daftar fasilitas yang sama dan memakai foto referensi hingga foto masing-masing diunggah. Admin dapat memilih foto JPG, PNG, atau WebP hingga 5 MB langsung dari komputer lewat **Kelola kamar → Tambah foto**. Admin dan Manager dapat menyimpan tarif bulanan dari panel yang sama.
- **Peruntukan gedung.** Katalog dan detail menampilkan Qiara 1 dan Qiara 4 sebagai gedung khusus perempuan. Qiara 2, Qiara 3, Qiara 5, Qiara 6, dan Qiara 7 khusus laki-laki.
- **Foto gedung.** Admin dan manajer dapat mengganti sampul tiap gedung dari menu **Pilih gedung** di home. Kartu menampilkan ilustrasi hingga foto gedung diunggah.
- **Booking tamu.** Calon penghuni mengisi biodata, tanggal masuk, dan durasi sewa tanpa membuat akun. Transaksi mengunci kamar, menyimpan tarif saat pemesanan, dan memberi tahu staf. Tamu memiliki 48 jam untuk melaporkan transfer BCA sebesar tarif bulanan dikali durasi. Booking yang dilaporkan tepat waktu menunggu keputusan staf.
- **Diskon sewa.** Di **Workspace → Diskon Sewa**, Admin menetapkan minimum durasi dan tarif bulanan per tier. Booking baru menggunakan tier tertinggi yang memenuhi durasi sewa. Tarif normal berlaku jika belum memenuhi tier atau tarif kamar sudah lebih rendah. Tarif dan total booking yang sudah dibuat tetap berlaku.
- **Pembayaran booking.** Tombol laporan transfer membuka WhatsApp dengan kode booking. Tamu melampirkan bukti di chat. Admin mencocokkan bukti dan mutasi BCA dari antrean Keuangan. Satu transaksi menyimpan penghuni, kontrak, pembayaran, dan status kamar. Tagihan bulanan yang sudah dibayar di muka tidak muncul kembali. Pembayaran dari portal untuk catatan lama atau perpanjangan tetap memakai alur bukti unggah.
- **Perpanjangan.** Jatuh tempo dihitung dari tanggal masuk. Tanggal 31 memakai hari terakhir pada bulan yang lebih pendek dan kembali ke tanggal 31 saat tersedia. Tagihan tampil sejak H-14. Persetujuan pembayaran perpanjangan menambah satu bulan. Portal menyediakan unduhan kontrak dan kuitansi dalam HTML yang dapat dicetak ke PDF dari browser.
- **Workspace.** Admin dapat menambah, melihat, mengubah, dan menghapus data kamar, inventaris, dan penghuni melalui **Data master**. Kontrak dan pembayaran memakai alur pengelolaan dan verifikasi masing-masing. Manager juga mengelola gedung, staf, dan spesialisasi staf. Penghapusan data yang masih dirujuk dilindungi relasi database. Admin dan Manager dapat beralih antara **Home** dan **Workspace** dari navigasi atas. Workspace dan tautan internalnya memerlukan sesi staf.
- **Kontrak selesai.** Staf dapat menekan **Selesaikan** dari daftar kontrak. Cron juga menyelesaikan kontrak saat tanggal akhir tiba, setelah pembayaran yang sedang diverifikasi diproses. Penghuni dengan riwayat sewa selesai dan tanpa kontrak aktif tampil di **Arsip penghuni**. Riwayat pembayaran tetap terhubung dengan kontraknya.
- **Pengingat perpanjangan.** Dashboard menampilkan kontrak aktif yang mendekati tanggal selesai. Di **Pengingat Perpanjangan**, staf dapat membuka WhatsApp dengan draf pesan, menandai **Sudah dihubungi** setelah mengirimnya, atau membatalkan tanda. Tanda disimpan per tahap H-14, H-7, dan H-3 untuk tanggal selesai tersebut. **Edit tanggal selesai** membuka formulir perpanjangan kontrak aktif.
- **Notifikasi.** Pesan booking, bukti, verifikasi dan H-14 muncul di aplikasi. Tombol WhatsApp membuka percakapan dengan pengelola. Transfer atau pembayaran tunai berlangsung di luar web dan diverifikasi oleh staf.

## Operasional booking dan kamar

Pengunjung bisa membandingkan tarif sesuai durasi di daftar dan detail kamar. Harga akhir diperiksa kembali sebelum booking diterbitkan. Admin mengisi luas, biaya listrik, deposit, dan galeri foto asli di panel **Kelola kamar**. Foto pertama menjadi sampul. Reservasi yang sudah dibayar dengan tanggal mulai di masa depan tampil sebagai **Dipesan · belum masuk**.

Di **Keuangan**, periksa antrean terlama lebih dahulu. Laporan yang menunggu minimal 24 jam ditandai untuk diprioritaskan. Masukkan nominal kredit dan referensi transaksi bank yang unik untuk menyetujui transfer. Keputusan manual tersimpan bersama nama staf dan waktu pemeriksaan. Riwayat ini mulai direkam sejak migrasi 13.

Jika penyewa kehilangan sesi booking, buka **Keuangan → Kirim kode akses booking via WhatsApp**. Sistem menyiapkan pesan ke nomor yang tersimpan untuk booking tersebut. Staf mengirimkannya lewat WhatsApp. Penyewa memasukkan nomor booking dan kode pada halaman **Lacak booking**. Kode hanya bisa digunakan sekali dalam 30 menit. Booking kedaluwarsa yang biodata sementaranya telah dibersihkan hanya dapat dibuka kembali melalui sesi yang masih menyimpannya.

## Verifikasi otomatis mutasi BCA

Booking tamu baru menampilkan kode unik untuk kolom berita transfer. Worker server membaca mutasi **rekening BCA yang tampil di checkout** menggunakan API Bank Statement SNAP. Sistem mencocokkan kode, nominal persis, kredit IDR, dan waktu transfer. Kredit yang ambigu masuk notifikasi pemeriksaan Admin. Kontrak dan pembayaran disimpan dalam satu transaksi, dan pembacaan mutasi yang sama tidak membuat pembayaran kedua. Alur konfirmasi WhatsApp tersedia untuk booking tanpa kode atau transfer yang perlu diperiksa manual.

API memerlukan persetujuan dan kredensial dari BCA. Untuk nasabah Individu Bisnis, ikuti dokumen integrasi yang diberikan ALTO setelah pendaftaran. Implementasi ini memakai endpoint SNAP Bank Statement dan token B2B dari dokumentasi publik BCA. Cocokkan dengan spesifikasi yang ditetapkan untuk rekening sebelum mengaktifkan. [Layanan API BCA untuk Individu Bisnis](https://www.bca.co.id/id/informasi/edukatips/2024/08/19/09/51/yuk-manfaatkan-api-bca-individu-bisnis-untuk-kelancaran-usahamu) · [Dokumentasi API BCA](https://developer.bca.co.id/id/Dokumentasi)

Isi `BCA_SNAP_BASE_URL`, `BCA_SNAP_CLIENT_ID`, `BCA_SNAP_CLIENT_SECRET`, `BCA_SNAP_PARTNER_ID`, dan `BCA_SNAP_ORIGIN` sesuai provisioning bank. Tempatkan private key di luar document root dan isi `BCA_SNAP_PRIVATE_KEY_FILE`. Atur mode ke `sandbox` dengan database lokal untuk uji coba. Setelah verifikasi bank, pilih `production` dan jalankan `php bin/cocokkan-bca.php` melalui scheduler server sesuai frekuensi dan kuota yang disetujui bank. Mode awal `off` tidak melakukan permintaan ke bank. Worker memerlukan ekstensi cURL dan OpenSSL.

## Realtime dan jadwal

Setelah transaksi commit, trigger PostgreSQL mengirim `NOTIFY qiara_perubahan`. Di Apache, PHP meneruskannya melalui Server-Sent Events. Di server pengembangan PHP satu proses, halaman memeriksa revisi setiap empat detik. Jika pengguna sedang mengisi formulir, tombol muat ulang menjaga isi formulir mereka.

Periksa pekerjaan `qiara-fase4-jadwal` pada Supabase Cron. Jika jadwal sudah aktif, atur `QIARA_SCHEDULE_ON_REQUEST=0` di `.env` agar permintaan halaman cukup membaca data. Untuk PostgreSQL tanpa pg_cron, jalankan `php bin/jadwal.php` setiap menit melalui scheduler host atau gunakan `QIARA_SCHEDULE_ON_REQUEST=1` untuk menjalankan pengecekan ketika aplikasi dibuka. Tenggat diperiksa ulang di server ketika menerima bukti, dan kunci unik mencegah pengingat ganda.

## Pemeriksaan untuk demonstrasi

1. Buka katalog di dua sesi browser. Pesan satu kamar dari akun penghuni. Pastikan kamar tampil Dipesan, dan staf melihat notifikasi booking.
2. Kirim bukti sebelum batas waktu, buka antrean keuangan sebagai admin, lalu terima pembayaran. Periksa status Terisi, kontrak, kuitansi dan instruksi persiapan kamar.
3. Coba tambah, ubah dan hapus satu barang inventaris percobaan. Lihat perubahannya di sesi kedua.
4. Pilih kontrak dengan jatuh tempo 14 hari lagi dan buka portal penghuninya. Periksa notifikasi, lakukan konfirmasi, dan verifikasi perpanjangan melalui akun staf.


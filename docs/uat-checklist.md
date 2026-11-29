# Daftar Periksa UAT (User Acceptance Test)

Dokumen ini dipakai Syifa dan Faiz untuk menguji sistem **dari sudut pandang pengguna** sebelum diserahkan.
Acuan: `PRD.MD` (yang berlaku) dan `RINGKASAN-PRD.md`. Centang kolom **Hasil** dengan `✅` (lulus), `❌` (gagal), atau `➖` (tidak berlaku),
lalu catat temuan di bagian *Catatan temuan* paling bawah.

## 0. Persiapan

| # | Langkah | Selesai |
|---|---|---|
| 0.1 | PHP lokal **8.4 atau lebih baru** (`php -v`), karena `composer.lock` mensyaratkan 8.4.1+ | ☐ |
| 0.2 | `cd backend`, lalu `composer install` | ☐ |
| 0.3 | `.env` backend terisi (MySQL, `SESSION_DOMAIN`, `SANCTUM_STATEFUL_DOMAINS`). Lihat `.env.example` | ☐ |
| 0.4 | `php artisan migrate:fresh --seed` (data awal: 5 section, layanan, plant, lantai, 18 akun contoh) | ☐ |
| 0.4b | (Opsional, hanya lokal) `php artisan db:seed --class=TiketContohSeeder` mengisi 24 tiket contoh di semua status dan section supaya dashboard dan laporan langsung terisi. Seeder menolak berjalan selain di `APP_ENV=local`, dan dilewati bila sudah ada tiket. Untuk mengulang: `migrate:fresh --seed`, lalu jalankan lagi | ☐ |
| 0.5 | Jalankan backend: `php artisan serve` (port 8000) | ☐ |
| 0.6 | `cd frontend`, `npm install`, lalu `npm run dev` (port 3000). Buka `http://localhost:3000` | ☐ |
| 0.7 | Siapkan dua berkas uji: satu gambar `.jpg` atau `.png` kecil dan satu `.pdf` kecil. Siapkan juga satu berkas `.docx` dan satu gambar lebih dari 5 MB untuk uji penolakan | ☐ |
| 0.8 | Gunakan **jendela browser terpisah** (atau jendela penyamaran) untuk tiap peran, supaya sesi tidak saling menimpa | ☐ |

**Akun contoh** (login memakai email atau NIK; kata sandi bawaan seeder ada di `SEED_DEFAULT_PASSWORD`, nilai bawaannya `password`):

| Peran | Email | Catatan |
|---|---|---|
| Admin | `admin@sbi.test` | |
| Supervisor | `supervisor.ga@sbi.test` (juga `.asm`, `.hr`, `.is`, `.pe`) | Satu per section |
| PIC GA | `pic.ga1@sbi.test`, `pic.ga2@sbi.test` | Dua orang, untuk uji terima bersamaan |
| PIC IS | `pic.is1@sbi.test`, `pic.is2@sbi.test` | |
| PIC lain | `pic.pe1@`, `pic.asm1@`, `pic.hr1@` `sbi.test` | |
| Karyawan | `karyawan.asm@sbi.test` (juga `.pe`, `.is`, `.hr`, `.ga`) | Satu per section |

> Akun contoh hanya untuk lingkungan lokal. Jangan dipakai di server sungguhan.

---

## 1. Akun: registrasi dan login (semua peran)

| ID | Skenario | Langkah | Hasil yang diharapkan | Hasil |
|---|---|---|---|---|
| AKN-01 | Registrasi berhasil | Buka `/register`, isi nama, NIK, email, section, kata sandi yang kuat | Akun terbentuk, langsung aktif sebagai **Karyawan**; ada pesan sukses | ☐ |
| AKN-02 | Dropdown section | Buka dropdown section di register | Berisi 5 section aktif dari server (ASM, HR, IS, PE, GA) | ☐ |
| AKN-03 | NIK atau email ganda | Daftar lagi dengan NIK atau email yang sama | Pesan kesalahan muncul di kolom yang bersangkutan; akun tidak dobel | ☐ |
| AKN-04 | Kata sandi lemah | Isi kata sandi pendek atau tanpa angka/simbol | Ditolak dengan pesan kebijakan kata sandi | ☐ |
| AKN-05 | Peran tidak bisa dipilih | Periksa form register | Tidak ada pilihan peran; hasil akun selalu Karyawan | ☐ |
| AKN-06 | Login dengan email | Login `karyawan.ga@sbi.test` | Masuk ke `/employee/dashboard` | ☐ |
| AKN-07 | Login dengan NIK | Login memakai NIK akun contoh | Berhasil, tidak peka huruf besar-kecil | ☐ |
| AKN-08 | Kata sandi salah | Login dengan kata sandi salah | Pesan "kredensial salah", tidak ada detail yang membocorkan akun | ☐ |
| AKN-09 | Pembatasan percobaan | Salah kata sandi 6 kali berturut-turut | Percobaan ke-6 diblokir sementara (kode 429) | ☐ |
| AKN-10 | Arah per peran | Login sebagai Admin, PIC, Supervisor, Karyawan | Masing-masing menuju dashboard peran sendiri | ☐ |
| AKN-11 | Pengaman halaman | Saat login sebagai Karyawan, buka `/pic/dashboard`, `/admin/dashboard`, `/supervisor/dashboard` | Tidak bisa masuk; dialihkan atau ditolak | ☐ |
| AKN-12 | Belum login | Buka `/employee/dashboard` tanpa login | Dialihkan ke `/login` | ☐ |
| AKN-13 | Sesi bertahan | Login, lalu muat ulang (F5) | Tetap login | ☐ |
| AKN-14 | Logout | Klik Keluar di sidebar | Sesi berakhir; membuka halaman dalam dialihkan ke login | ☐ |
| AKN-15 | Akun nonaktif | Admin menonaktifkan sebuah akun, lalu akun itu login | Ditolak dengan pesan akun nonaktif | ☐ |
| AKN-16 | Teks halaman login | Periksa halaman login dan register | Tidak ada teks SLA, tidak ada tombol pintasan demo, tidak ada "Isi otomatis"; footer memakai nama **PT Sumitomo Wiring Systems Batam Indonesia** | ☐ |

## 2. Karyawan

### 2.1 Pengajuan tiket
| ID | Skenario | Langkah | Hasil yang diharapkan | Hasil |
|---|---|---|---|---|
| KRY-01 | Pilih section tujuan | Menu Pengajuan Layanan, langkah 1 | Ada kartu untuk 5 section; memilih salah satu membuka langkah 2 | ☐ |
| KRY-02 | Kategori dan layanan | Langkah 2, pilih kategori lalu layanan | Daftar layanan hanya milik section yang dipilih, dikelompokkan per kategori | ☐ |
| KRY-03 | Lokasi bertingkat | Pilih Plant, lalu Lantai | Lantai mengikuti plant (Plant 1 dan 2: 3 lantai; **Plant 3: 2 lantai**) | ☐ |
| KRY-04 | Lokasi wajib | Kosongkan plant atau lantai, lalu kirim | Ditolak dengan pesan lokasi wajib diisi | ☐ |
| KRY-05 | Urgensi | Periksa pilihan urgensi | Normal, Tinggi, Mendesak; bawaan Normal | ☐ |
| KRY-06 | Kirim tiket tanpa lampiran | Isi judul dan deskripsi, kirim | Tiket terbentuk berstatus **Diajukan**; nomor berformat `{KODE}-{TAHUN}-{0001}`, mis. `GA-2026-0001` | ☐ |
| KRY-07 | Nomor tiket berurutan | Ajukan dua tiket ke section yang sama | Nomor bertambah satu (`...-0001`, `...-0002`); section lain mulai dari `0001` | ☐ |
| KRY-08 | Lampiran valid | Lampirkan 1 jpg, 1 png, 1 pdf | Tiket terbentuk; ketiga berkas tampil di detail | ☐ |
| KRY-09 | Format salah | Lampirkan `.docx` | Ditolak dengan pesan format | ☐ |
| KRY-10 | Ukuran melebihi batas | Lampirkan gambar lebih dari 5 MB | Ditolak dengan pesan ukuran | ☐ |
| KRY-11 | Lebih dari 5 berkas | Lampirkan 6 berkas | Ditolak; maksimal 5 | ☐ |
| KRY-12 | Judul atau deskripsi kosong | Kirim dengan kolom kosong | Pesan kesalahan per kolom | ☐ |
| KRY-13 | Tidak bisa edit atau batal | Buka detail tiket yang sudah diajukan | Tidak ada tombol ubah atau batalkan | ☐ |
| KRY-14 | Karakter khusus | Judul berisi `<script>` atau `=HYPERLINK(...)` | Ditampilkan sebagai teks biasa, tidak dijalankan | ☐ |

### 2.2 Pemantauan
| ID | Skenario | Langkah | Hasil yang diharapkan | Hasil |
|---|---|---|---|---|
| KRY-20 | Dashboard | Buka `/employee/dashboard` | Jumlah tiket per status dan tiket terbaru sesuai data nyata | ☐ |
| KRY-21 | Daftar Permintaan Saya | Buka Permintaan Saya | Hanya tiket milik sendiri; filter status, pencarian, dan pagination berfungsi | ☐ |
| KRY-22 | Detail tiket | Buka salah satu tiket | Informasi tiket, timeline status, log aktivitas, lampiran | ☐ |
| KRY-23 | Tiket orang lain | Ubah ID di URL ke tiket karyawan lain | Tidak bisa dilihat (403 atau 404) | ☐ |
| KRY-24 | Unduh lampiran | Klik lampiran di detail | Berkas terunduh dengan nama asli; isi utuh | ☐ |
| KRY-25 | Riwayat | Buka Riwayat | Aktivitas tiket dikelompokkan per bulan | ☐ |
| KRY-26 | Profil | Ubah nama, email, telepon | Tersimpan; header ikut berubah | ☐ |
| KRY-27 | Ganti kata sandi | Pengaturan, ganti kata sandi | Berhasil; login ulang dengan kata sandi baru | ☐ |
| KRY-28 | Lonceng notifikasi | Lihat lonceng di header | Menampilkan notifikasi dan jumlah belum dibaca; menandai dibaca berfungsi | ☐ |

### 2.3 Meninjau hasil kerja
| ID | Skenario | Langkah | Hasil yang diharapkan | Hasil |
|---|---|---|---|---|
| KRY-30 | Tombol tinjau | Buka tiket berstatus **Menunggu Konfirmasi** | Muncul tombol **Sesuai** dan **Perlu Revisi**, serta bukti dari PIC | ☐ |
| KRY-31 | Setujui | Tekan **Sesuai** | Status menjadi **Selesai**; PIC mendapat notifikasi | ☐ |
| KRY-32 | Revisi dengan alasan | Tekan **Perlu Revisi**, isi alasan 10 karakter atau lebih | Status kembali **Sedang Diproses**; alasan terlihat oleh PIC | ☐ |
| KRY-33 | Alasan revisi terlalu pendek | Isi alasan kurang dari 10 karakter | Ditolak dengan pesan minimal 10 karakter | ☐ |
| KRY-34 | Revisi berulang | Ulangi revisi beberapa kali | Tidak ada batas; jumlah revisi bertambah | ☐ |
| KRY-35 | Tiket final | Buka tiket **Selesai** atau **Ditolak** | Tidak ada tombol aksi lagi | ☐ |

## 3. PIC

| ID | Skenario | Langkah | Hasil yang diharapkan | Hasil |
|---|---|---|---|---|
| PIC-01 | Antrean section sendiri | Login `pic.ga1`, buka Permintaan Masuk | Hanya tiket `Diajukan` dengan section tujuan GA | ☐ |
| PIC-02 | Antrean section lain | Ajukan tiket ke IS, cek antrean `pic.ga1` | Tiket IS **tidak** terlihat oleh PIC GA | ☐ |
| PIC-03 | Urutan antrean | Siapkan tiket Mendesak, Tinggi, Normal | Mendesak lebih dulu, lalu yang paling lama menunggu | ☐ |
| PIC-04 | Notifikasi tiket baru | Karyawan mengajukan tiket ke GA | Semua PIC aktif GA menerima notifikasi | ☐ |
| PIC-05 | Terima tiket | Tekan Terima | Status **Sedang Diproses**; karyawan mendapat notifikasi; tiket pindah ke Sedang Diproses | ☐ |
| PIC-06 | Terima bersamaan | `pic.ga1` dan `pic.ga2` menekan Terima pada tiket yang sama hampir bersamaan | Yang pertama berhasil; yang kedua mendapat penolakan (409) | ☐ |
| PIC-07 | Tolak dengan alasan | Tolak tiket dengan alasan | Status **Ditolak**; alasan tampil di karyawan; final | ☐ |
| PIC-08 | Tolak tanpa alasan | Tolak tanpa mengisi alasan | Ditolak dengan pesan alasan wajib | ☐ |
| PIC-09 | Pending | Ubah status ke Pending dengan alasan | Status **Pending**; bisa dilanjutkan ke Sedang Diproses | ☐ |
| PIC-10 | Hanya PIC penanggung jawab | `pic.ga2` mencoba mengubah tiket yang diterima `pic.ga1` | Ditolak (403) | ☐ |
| PIC-11 | Kirim hasil tanpa bukti | Tekan **Kirim untuk Ditinjau** tanpa lampiran | Ditolak; minimal 1 bukti | ☐ |
| PIC-12 | Kirim hasil | Unggah bukti (jpg, png, atau pdf), tekan **Kirim untuk Ditinjau** | Status **Menunggu Konfirmasi**; karyawan mendapat notifikasi | ☐ |
| PIC-13 | Revisi diterima | Karyawan minta revisi | PIC melihat alasan revisi dan pengiriman ke-n; bisa mengirim ulang | ☐ |
| PIC-14 | Bukti per putaran | Kirim ulang setelah revisi | Bukti putaran sebelumnya tetap tersimpan | ☐ |
| PIC-15 | Halaman Selesai | Buka Selesai | Hanya tiket **Selesai** dan **Ditolak** | ☐ |
| PIC-16 | Tidak ada istilah lama | Periksa seluruh halaman PIC | Tidak ada "Tandai Selesai" dan tidak ada SLA | ☐ |
| PIC-17 | Laporan pribadi | Buka Laporan | Jumlah tiket, durasi rata-rata, rata-rata revisi hanya milik PIC itu | ☐ |
| PIC-18 | Ekspor laporan | Ekspor Excel dan PDF | Berkas terunduh dan terbuka (lihat bagian 7) | ☐ |

## 4. Supervisor

| ID | Skenario | Langkah | Hasil yang diharapkan | Hasil |
|---|---|---|---|---|
| SPV-01 | Dashboard | Login `supervisor.ga`, buka Dashboard | Ringkasan tiket **section tujuan GA** saja | ☐ |
| SPV-02 | Tidak ada SLA | Periksa Dashboard, Monitoring, Laporan | Tidak ada hitung mundur atau kepatuhan SLA | ☐ |
| SPV-03 | Monitoring | Buka Monitoring Permintaan | Daftar tiket section sendiri; filter tanggal, status, layanan berfungsi | ☐ |
| SPV-04 | Detail tiket | Buka detail tiket | Informasi, timeline, dan lampiran dapat dilihat; **tidak ada** tombol aksi | ☐ |
| SPV-05 | Section lain | Ubah ID di URL ke tiket section lain | Ditolak (403 atau 404) | ☐ |
| SPV-06 | Laporan | Buka Laporan | Ringkasan, tren, dan rekap hanya section sendiri | ☐ |
| SPV-07 | Ekspor | Ekspor CSV, Excel, dan PDF | Ketiganya terunduh dan isinya sama dengan layar (lihat bagian 7) | ☐ |
| SPV-08 | Pengaturan | Ubah profil dan kata sandi | Tersimpan | ☐ |
| SPV-09 | Lonceng notifikasi | Lihat lonceng di header | Lonceng tampil dan berfungsi. *Catatan: pendengar notifikasi backend saat ini belum mengirim ke Supervisor, jadi daftar bisa kosong* | ☐ |
| SPV-10 | Nama PT di footer | Periksa footer | Memuat **PT Sumitomo Wiring Systems Batam Indonesia** | ☐ |

## 5. Admin

| ID | Skenario | Langkah | Hasil yang diharapkan | Hasil |
|---|---|---|---|---|
| ADM-01 | Dashboard | Buka `/admin/dashboard` | Ringkasan seluruh sistem | ☐ |
| ADM-02 | Tambah pengguna | Pengguna, Tambah | Akun terbentuk dengan peran dan section yang dipilih | ☐ |
| ADM-03 | Ubah dan nonaktifkan | Ubah peran, lalu nonaktifkan akun | Perubahan tersimpan; akun nonaktif tidak bisa login; tiket lama tetap utuh | ☐ |
| ADM-04 | Section | Tambah dan ubah section | Tersimpan; dropdown di register ikut berubah | ☐ |
| ADM-05 | Layanan | Tambah layanan ke sebuah section | Muncul di form pengajuan karyawan untuk section itu | ☐ |
| ADM-06 | Nonaktifkan layanan | Nonaktifkan sebuah layanan | Hilang dari form pengajuan; tiket lama tetap tampil | ☐ |
| ADM-07 | Lokasi | Tambah plant atau lantai; nonaktifkan salah satu | Perubahan terlihat di dropdown lokasi form pengajuan | ☐ |
| ADM-08 | Pemetaan PIC | Tetapkan PIC ke section | Satu PIC hanya satu section; PIC baru bisa melihat antrean section itu | ☐ |
| ADM-09 | Semua Permintaan | Buka Semua Permintaan | Seluruh tiket semua section; filter berfungsi | ☐ |
| ADM-10 | Settings lampiran | Ubah batas ukuran (1 sampai 5 MB) dan format | Form pengajuan karyawan mengikuti aturan baru | ☐ |
| ADM-11 | Laporan | Buka Laporan; filter section | Rekap menyeluruh sesuai filter | ☐ |
| ADM-12 | Ekspor | Ekspor Excel dan PDF | Terunduh dan terbuka (lihat bagian 7) | ☐ |

## 6. Alur lengkap ujung ke ujung (System Integration Test)

Jalankan berurutan dengan tiga jendela browser: Karyawan, PIC, dan Supervisor.

| Langkah | Pelaku | Aksi | Hasil yang diharapkan | Hasil |
|---|---|---|---|---|
| 1 | `karyawan.asm` | Ajukan tiket ke layanan GA dengan 2 lampiran, urgensi Tinggi | Tiket `GA-<tahun>-000x`, status Diajukan | ☐ |
| 2 | `pic.ga1` | Buka antrean | Tiket terlihat, notifikasi masuk | ☐ |
| 3 | `pic.is1` | Buka antrean IS | Tiket **tidak** terlihat | ☐ |
| 4 | `pic.ga1` | Terima tiket | Sedang Diproses; karyawan dapat notifikasi | ☐ |
| 5 | `pic.ga1` | Pending dengan alasan, lalu lanjutkan | Status berpindah sesuai, riwayat mencatat | ☐ |
| 6 | `pic.ga1` | Unggah bukti, kirim untuk ditinjau | Menunggu Konfirmasi; karyawan dapat notifikasi | ☐ |
| 7 | `karyawan.asm` | Perlu Revisi dengan alasan | Kembali Sedang Diproses; PIC dapat notifikasi | ☐ |
| 8 | `pic.ga1` | Unggah bukti baru, kirim ulang | Menunggu Konfirmasi (pengiriman ke-2) | ☐ |
| 9 | `karyawan.asm` | Sesuai | Selesai; PIC dapat notifikasi; unduh lampiran berhasil | ☐ |
| 10 | `supervisor.ga` | Cek Monitoring dan Laporan | Tiket tampil, hitungan laporan bertambah, jumlah revisi 1 | ☐ |
| 11 | `admin` | Cek Semua Permintaan | Tiket tampil dengan seluruh riwayat | ☐ |
| 12 | `karyawan.ga` | Buka tiket `karyawan.asm` lewat URL | Ditolak | ☐ |

### Tutup otomatis
| ID | Skenario | Langkah | Hasil yang diharapkan | Hasil |
|---|---|---|---|---|
| OTO-01 | Tutup setelah 3 hari kerja | Siapkan tiket Menunggu Konfirmasi yang `dikirim_pada`-nya lebih dari 3 hari kerja (Senin sampai Jumat) lalu, jalankan `php artisan schedule:run` | Tiket menjadi **Selesai**; karyawan dan PIC dapat notifikasi; riwayat mencatat pelaku "sistem" | ☐ |
| OTO-02 | Belum waktunya | Tiket dikirim kurang dari 3 hari kerja lalu | Tidak ditutup | ☐ |

## 7. Ekspor: periksa di Excel dan PDF asli

Hasil ekspor **harus dibuka di Microsoft Excel asli** (bukan hanya pratinjau), dan PDF dibuka di pembaca PDF.

| ID | Pemeriksaan | Hasil yang diharapkan | Hasil |
|---|---|---|---|
| EKS-01 | Buka berkas `.xlsx` di Excel | Terbuka tanpa pesan "berkas rusak" atau perbaikan | ☐ |
| EKS-02 | Judul kolom dan jumlah baris | Sesuai tampilan di layar dan filter yang dipakai | ☐ |
| EKS-03 | Karakter Indonesia | Huruf seperti é, tanda baca, dan spasi tampil benar | ☐ |
| EKS-04 | **Injeksi rumus** | Buat tiket berjudul `=HYPERLINK("http://contoh.test","klik")`, ekspor, buka di Excel | Sel tampil sebagai **teks biasa**; tidak ada rumus aktif dan tidak ada peringatan keamanan | ☐ |
| EKS-05 | CSV (Supervisor) | Buka CSV di Excel | Sel berawalan `=`, `+`, `-`, `@` dinetralkan | ☐ |
| EKS-06 | PDF | Buka PDF | Tata letak rapi, tidak terpotong, teks tidak berantakan | ☐ |
| EKS-07 | Cakupan data | Ekspor sebagai Supervisor GA, PIC GA, Admin | Supervisor hanya section sendiri; PIC hanya tiketnya; Admin semua (atau sesuai filter) | ☐ |
| EKS-08 | Pembatasan laju | Klik ekspor berulang kali dengan cepat (lebih dari 20 kali per menit) | Pada akhirnya dibatasi (429), aplikasi tidak macet | ☐ |

## 8. Keamanan dan hak akses (uji hitam)

| ID | Pemeriksaan | Hasil yang diharapkan | Hasil |
|---|---|---|---|
| SEK-01 | Buka `http://localhost:8000/api/employee/dashboard` tanpa login | 401 berbentuk JSON | ☐ |
| SEK-02 | Karyawan membuka `/api/pic/...` atau `/api/admin/...` (lewat alamat di browser) | 403 | ☐ |
| SEK-03 | Unduh `GET /api/lampiran/{id}` milik tiket orang lain | 403 | ☐ |
| SEK-04 | Karyawan mengirim `POST /api/employee/permintaan` dengan isian `status`, `kode_tiket`, `id_pic`, `id_bagian` buatan sendiri | Diabaikan; server menentukan sendiri | ☐ |
| SEK-05 | Berkas lampiran dibuka lewat alamat langsung folder penyimpanan | Tidak bisa diakses (disimpan privat) | ☐ |
| SEK-06 | Tiket yang sudah Selesai atau Ditolak dicoba diubah lewat aksi API | Ditolak (409 atau 403) | ☐ |
| SEK-07 | Akun nonaktif mencoba memakai sesi lama | Ditolak | ☐ |

## 9. Tampilan dan kegunaan

| ID | Pemeriksaan | Hasil yang diharapkan | Hasil |
|---|---|---|---|
| UI-01 | Layar sempit (lebar ponsel) di tiap peran | Tidak ada konten terpotong; menu bisa dibuka | ☐ |
| UI-02 | Font dan gaya | Konsisten memakai Inter dan gaya yang sama antar peran | ☐ |
| UI-03 | Status kosong | Akun tanpa tiket | Tampil keterangan kosong yang jelas, bukan layar rusak | ☐ |
| UI-04 | Server mati | Matikan backend, lalu buka halaman | Pesan "Server tidak terjangkau", bukan layar putih | ☐ |
| UI-05 | Zona waktu dan bahasa | Tanggal dan jam | Waktu Indonesia (Asia/Jakarta), bahasa Indonesia | ☐ |

---

## Catatan temuan

| No | ID uji | Deskripsi temuan | Tingkat (tinggi/sedang/rendah) | Penanggung jawab | Status |
|---|---|---|---|---|---|
| 1 | | | | | |

## Pengesahan

| Peran | Nama | Tanggal | Tanda tangan |
|---|---|---|---|
| Penguji (Karyawan dan Supervisor) | Syifa | | |
| Penguji (PIC dan Admin) | Faiz | | |

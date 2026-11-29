# Pemeriksaan Keamanan Sebelum Rilis

Tanggal pemeriksaan: 29 November 2026. Cakupan: backend Laravel 13 (commit `dev` terbaru saat itu), frontend Next.js 16, dan server pengembangan lokal.
Metode: tinjauan kode, audit dependensi (`composer audit`, `npm audit`), pencarian rahasia di berkas dan riwayat git, serta uji langsung terhadap server yang berjalan.

## 1. Ringkasan

| Area | Hasil |
|---|---|
| Kontrol akses rute API | **Lulus.** 62 dari 62 rute terlindungi login, akun aktif, dan peran yang sesuai. Hanya 4 rute publik yang memang harus publik |
| Autentikasi dan sesi | **Lulus.** Pembatasan login, CSRF, sesi dihentikan saat sandi diganti |
| Otorisasi data (IDOR) | **Lulus.** Policy pada tiket dan lampiran, notifikasi dibatasi ke pemilik |
| Unggah dan unduh berkas | **Lulus.** Disk privat, nama acak, jenis dari isi berkas |
| Injeksi (SQL, XSS) | **Lulus.** Tidak ada SQL mentah berisi masukan pengguna, tidak ada sink XSS di frontend |
| Rahasia dan konfigurasi | **Lulus** (tidak ada rahasia di git), dengan catatan nilai `.env` produksi (bagian 4) |
| Dependensi backend | **Lulus.** Tidak ada kerentanan |
| Dependensi frontend | **Lulus** setelah perbaikan K-2: `npm audit` 0 kerentanan |
| Persiapan akun produksi | **Lulus** setelah perbaikan K-1: seeder akun dikunci, ada perintah `akun:buat-admin` |
| Header keamanan | **Lulus** setelah perbaikan K-5: header di backend dan frontend, diuji di browser |
| Konfigurasi penerapan (K-3, K-4) | **Alat tersedia**: `php artisan keamanan:periksa` dan `backend/.env.production.example`; nilai produksi diisi saat penerapan |

Ada 2 temuan tinggi (K-1, K-2), **keduanya sudah diperbaiki**. Dari 3 temuan sedang, K-5 **sudah diperbaiki**, sedangkan K-3 dan K-4 berupa nilai konfigurasi server yang diisi saat penerapan; alat pemeriksanya sudah ada.

## 2. Temuan

### K-1 (Tinggi, SUDAH DIPERBAIKI): seeder akun tanpa penjaga produksi, dan tidak ada cara membuat Admin pertama
- `DatabaseSeeder` memanggil `PenggunaSeeder`, yang membuat 18 akun (termasuk Admin) bersandi `SEED_DEFAULT_PASSWORD` (bawaan `password`). Seeder itu tidak menolak berjalan di produksi (hanya ada komentar "jangan dipakai di server sungguhan").
- Menjalankan `php artisan db:seed` atau `migrate:fresh --seed` di server sungguhan akan membuat Admin bersandi `password`.
- Di sisi lain, tidak ada perintah untuk membuat akun Admin pertama yang sungguhan. Satu-satunya jalan saat ini adalah seeder tadi.
- **Perbaikan yang diterapkan:**
  - `PenggunaSeeder` menolak berjalan (melempar galat) di semua `APP_ENV` selain `local` dan `testing`. Memakai daftar putih, jadi `staging` atau nama lingkungan lain juga terlindungi.
  - `DatabaseSeeder` di luar lokal hanya mengisi data master (Bagian, Layanan, Lokasi, Pengaturan) dan menampilkan peringatan.
  - Perintah baru `php artisan akun:buat-admin` membuat Admin yang sungguhan. Kata sandi hanya diminta lewat isian tersembunyi (tidak lewat argumen, jadi tidak tercatat di riwayat shell), minimal 12 karakter, harus lolos kebijakan sandi, NIK dan email harus unik dan sesuai aturan (termasuk domain yang diizinkan). Nama, NIK, dan email boleh diberikan lewat opsi `--nama`, `--nik`, `--email`.
  - Tes: `PengamanSeederAkunTest` dan `BuatAkunAdminTest` (12 tes).

### K-2 (Tinggi, SUDAH DIPERBAIKI): kerentanan dependensi frontend
`npm audit --omit=dev` melaporkan 18 kerentanan (1 kritis, 9 tinggi, 8 sedang).
- **`next` 16.3.6 (kritis):** celah Draft Mode pada `use cache`. **Tidak terkena aplikasi ini**, karena kode tidak memakai `use cache`, Draft Mode, maupun `cacheComponents`. Tetap perlu dinaikkan ke 16.4.6.
- **`shadcn` (16 temuan turunan):** `shadcn` adalah alat CLI, tetapi terdaftar di `dependencies`. Di kode hanya dipakai saat build (`@import "shadcn/tailwind.css"` di `globals.css`). Semua temuan pada `@modelcontextprotocol/sdk`, `hono`, `body-parser`, `zod`, `undici`, `systeminformation`, dan lainnya berasal dari sini. Tidak ikut berjalan di produksi, tetapi ikut terpasang bila memakai `npm ci --omit=dev` yang salah urut.
- **`sharp` (tinggi):** dependensi `next/image`, dapat diperbarui lewat `npm audit fix`.
- **Perbaikan yang diterapkan:** `next` dan `eslint-config-next` dinaikkan ke 16.4.6, `shadcn` dipindah ke `devDependencies`, lalu `npm audit fix`. Hasil: `npm audit` **0 kerentanan** (produksi maupun semua). React tidak berubah (19.2.8).
- **Verifikasi:** build produksi berhasil (35 halaman), tsc bersih, lint 0 error, dan hasil build dijalankan: halaman `/login`, `/register`, `/admin/dashboard`, `/supervisor/pengaturan` menjawab 200 dengan CSS lengkap (termasuk `shadcn/tailwind.css` dan animasi).
- **Perhatian:** server `npm run dev` yang sedang berjalan perlu dimulai ulang agar memakai Next 16.4.6.

### K-3 (Sedang, ALAT TERSEDIA, NILAI DIISI SAAT PENERAPAN): pendaftaran mandiri terbuka untuk semua domain email
Pendaftar mandiri langsung berstatus aktif dan berperan Karyawan (keputusan PRD D9, dan peran memang tidak bisa diubah lewat request). Namun `REGISTER_ALLOWED_EMAIL_DOMAINS` kosong berarti **siapa pun dengan email apa saja** bisa membuat akun dan mengakses portal. Kebijakan sandi bawaan hanya minimal 8 karakter tanpa syarat kompleksitas.
- **Perbaikan:** isi `REGISTER_ALLOWED_EMAIL_DOMAINS` dengan domain perusahaan, dan pertimbangkan `REGISTER_PASSWORD_MIXED_CASE=true` dan `REGISTER_PASSWORD_NUMBERS=true`. Bila pendaftaran bebas tidak diinginkan, ubah `REGISTER_DEFAULT_STATUS=nonaktif` agar Admin menyetujui akun baru (keputusan produk).
- **Yang sudah disiapkan:** `backend/.env.production.example` memuat `REGISTER_ALLOWED_EMAIL_DOMAINS` bertanda GANTI. `php artisan keamanan:periksa` **menggagalkan** penerapan bila daftar domain kosong, dan memberi peringatan bila sandi tanpa huruf besar-kecil dan angka. Kebijakan sandi di templat tetap 8 karakter karena petunjuk di form registrasi dan Admin menyebut "Min. 8 karakter"; menaikkannya perlu mengubah teks petunjuk itu juga (keputusan produk).
- **Keputusan: email pribadi boleh dipakai.** Aplikasi tidak mengirim email apa pun (notifikasi hanya di dalam aplikasi) dan pengguna juga bisa masuk dengan NIK, jadi jenis email tidak mempengaruhi fungsi. Syaratnya ada pagar lain: salah satu dari (a) domain email dibatasi, atau (b) `REGISTER_DEFAULT_STATUS=nonaktif` sehingga akun baru menunggu persetujuan Admin (diaktifkan di halaman Pengguna). `php artisan keamanan:periksa` hanya menggagalkan bila domain tidak dibatasi **dan** akun baru langsung aktif. Catatan: pada pilihan (b) pesan saat pendaftar mencoba masuk adalah "Akun Anda dinonaktifkan. Hubungi Administrator", bukan "menunggu persetujuan".

### K-4 (Sedang, ALAT TERSEDIA, NILAI DIISI SAAT PENERAPAN): cookie sesi belum dipaksa Secure
`SESSION_SECURE_COOKIE` kosong, sehingga cookie tidak ditandai `Secure`. Di HTTPS ini harus `true`. `SESSION_DOMAIN`, `SANCTUM_STATEFUL_DOMAINS`, dan `FRONTEND_URL` juga harus diganti dari nilai `localhost`. Frontend dan backend harus berada pada situs yang sama (mis. `app.contoh.co.id` dan `api.contoh.co.id` dengan `SESSION_DOMAIN=.contoh.co.id`), karena Sanctum mode SPA memakai cookie.
- **Yang sudah disiapkan:** `backend/.env.production.example` berisi `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, `SESSION_DOMAIN`, `SANCTUM_STATEFUL_DOMAINS`, dan `FRONTEND_URL` dengan contoh domain bertanda GANTI. `php artisan keamanan:periksa` menggagalkan penerapan bila cookie tidak `Secure`, domain sesi masih `localhost`, domain stateful atau origin CORS masih memuat alamat lokal atau bukan HTTPS.

### K-5 (Sedang, SUDAH DIPERBAIKI): tidak ada header keamanan, dan versi perangkat lunak terbuka
Respons backend dan frontend tidak memuat `X-Frame-Options` atau `frame-ancestors` (rawan clickjacking), `Content-Security-Policy`, `X-Content-Type-Options`, `Referrer-Policy`, maupun `Strict-Transport-Security`. Respons juga membuka `X-Powered-By: PHP/8.4.16` dan `X-Powered-By: Next.js`.
- **Perbaikan:** di `next.config.ts` set `poweredByHeader: false` dan tambah `headers()` (X-Frame-Options `DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, serta CSP yang diuji). Di web server backend set `expose_php = Off` dan HSTS bila sudah HTTPS penuh.
- **Perbaikan yang diterapkan:**
  - **Backend:** middleware `TambahHeaderKeamanan` di semua respons: `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer`, `Permissions-Policy`, CSP `default-src 'none'; frame-ancestors 'none'` untuk JSON (untuk respons lain `frame-ancestors 'none'`), HSTS hanya bila permintaan lewat HTTPS, dan `X-Powered-By` dihapus. Header yang sudah diisi (mis. nosniff pada unduhan lampiran) tidak ditimpa.
  - **Frontend (`next.config.ts`):** `poweredByHeader: false`, `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, serta **CSP pada build produksi**: `default-src 'self'`, tanpa sumber eksternal, `connect-src` hanya diri sendiri dan URL backend (dari `NEXT_PUBLIC_BACKEND_URL`), `frame-ancestors 'none'`, `object-src 'none'`, `base-uri` dan `form-action` dibatasi. HSTS dan `upgrade-insecure-requests` hanya bila backend berskema HTTPS. Skrip dan gaya inline masih diizinkan (`'unsafe-inline'`) karena skrip bootstrap Next.js; CSP berbasis nonce membuat semua halaman dinamis dan tidak dipilih.
  - **Verifikasi di browser** (build produksi dan backend sementara pada port berbeda): halaman login, Dashboard, Monitoring, Laporan, Pengaturan, dialog logout, dan ekspor CSV/Excel/PDF Admin berjalan tanpa satu pun pelanggaran CSP. Kontrol positif: gambar, skrip, fetch, dan iframe ke domain luar **terblokir** dan tercatat di konsol, jadi CSP benar-benar aktif.
  - **Tes:** `HeaderKeamananTest` (5 tes).
- **Masih manual di server:** `expose_php = Off` di `php.ini` dan HSTS di web server bila TLS diakhiri di sana. Mode `next dev` sengaja tanpa CSP (HMR butuh eval dan websocket).

### K-6 (Rendah, SEBAGIAN DIPERBAIKI): halaman bawaan
- Halaman `/` frontend masih template `create-next-app` (tombol "Deploy Now" ke Vercel). **Diperbaiki:** sekarang dialihkan ke `/login`.
- **Temuan tambahan, diperbaiki:** halaman login memuat logo dari `/LOGOSBI.PNG` padahal berkasnya `LogoSBI.png`. Di Windows tampil normal (nama tidak peka huruf besar-kecil), tetapi di server Linux logo login akan hilang (404). Kini memakai `/LogoSBI.png`.
- `/` di backend menyajikan halaman `welcome` Laravel (tanpa nomor versi). **Belum diubah**; sekarang sudah dilarang dibingkai dan tidak membocorkan apa pun, jadi risikonya rendah.

### K-7 (Rendah): nilai bawaan `.env.example`
`APP_DEBUG=true`, `APP_ENV=local`, `DB_USERNAME=root` tanpa sandi, dan `SEED_DEFAULT_PASSWORD=password`. Aman untuk pengembangan, tetapi **tidak boleh disalin apa adanya ke produksi** (lihat bagian 4).

### K-8 (Info): paket "ditinggalkan"
`dragon-code/support` dan `dragon-code/contracts` ditandai ditinggalkan. Keduanya hanya dibawa `laravel-lang/lang` yang ada di `require-dev`, jadi tidak ikut produksi (`composer install --no-dev`).

### K-9 (Perlu dicek manual)
- Repositori memuat dua dokumen pribadi di root: `LAPORAN TA SIFA DONE.pdf` dan `PROPOSAL FAIZ DONE.pdf`. Bila repositori GitHub berstatus **public**, dokumen itu terbuka untuk umum. Periksa di GitHub: Settings, General, bagian Danger Zone (visibilitas). Bila perlu, pindahkan dari repo.
- Proteksi branch `main` dan `dev` (wajib PR, wajib ulasan) tidak dapat saya periksa dari sini. Periksa di Settings, Branches.

### K-10 (Rendah, SUDAH DIPERBAIKI): "Lupa kata sandi" di halaman login tidak berfungsi
Tombol "Kirim Instruksi" hanya menampilkan pesan sukses di frontend dan **tidak memanggil backend**, sehingga pengguna mengira instruksi pemulihan terkirim padahal tidak ada yang dikirim. Aplikasi memang tidak punya pengiriman email, jadi reset sandi lewat email belum ada.
- **Perbaikan yang diterapkan:** dialog diganti dengan penjelasan jujur dan langkah yang benar-benar berjalan: hubungi Administrator dengan menyebut NIK, Administrator menetapkan sandi sementara (lewat halaman edit pengguna), lalu pengguna menggantinya di halaman Pengaturan. State dan fungsi palsunya dihapus.
- **Jalan keluar jangka panjang (bila diinginkan):** reset sandi lewat email butuh SMTP dan token pemulihan di backend; belum termasuk lingkup saat ini.

## 3. Yang diperiksa dan lulus (bukti)

| Pemeriksaan | Bukti |
|---|---|
| Semua rute API terlindungi | Audit middleware 66 rute: 62 memakai `auth:sanctum`, `akun.aktif`, dan `role` sesuai prefiks. 4 rute publik: `GET /api/ping`, `POST /api/auth/register` (throttle 6/menit), `POST /api/auth/login`, `GET /api/referensi/sections` |
| Tanpa login | `GET /api/admin/users` mengembalikan 401 JSON |
| Lintas peran | Akun Supervisor ke `/api/admin/users`, `/api/pic/permintaan`, `/api/employee/permintaan`, dan ekspor Admin: semuanya 403 |
| Pembatasan login | 7 percobaan sandi salah pada akun fiktif: `422,422,422,422,422,429,429` (5 per menit, lalu diblokir) |
| Pesan login | Sama untuk "akun tidak ada" dan "sandi salah", tidak membocorkan keberadaan akun |
| Mass assignment | `PATCH /api/auth/me` dengan `role=admin`, `nik`, `id_bagian`: peran, NIK, dan section tidak berubah |
| Peran pendaftar | `RegistrationService` memaksa `role = employee`, tidak dapat diubah lewat request |
| CSRF | `POST /api/auth/logout` tanpa token dijawab 419 |
| Sesi saat ganti sandi | Dua sesi pada satu akun: setelah sandi diganti dari satu perangkat, sesi perangkat lain dijawab 401 |
| Ganti sandi | Wajib sandi lama dan sandi baru harus berbeda |
| Pengaman admin | Admin tidak bisa mengunci akunnya sendiri, dan PIC yang memegang tiket tidak bisa dilepas |
| Lampiran | Disk privat, nama berkas acak, jenis divalidasi dari isi (`mimes`), batas jumlah dan ukuran, nama asli dibersihkan, unduhan lewat Policy dengan `X-Content-Type-Options: nosniff` |
| Notifikasi | Selalu dibatasi ke `$user->notifications()`, tidak bisa membaca milik orang lain |
| Data pengguna | `password` dan `remember_token` tersembunyi pada model, `UserResource` tidak mengirim sandi |
| SQL | Hanya dua pemakaian SQL mentah, keduanya string tetap tanpa masukan pengguna |
| Frontend | Tidak ada `dangerouslySetInnerHTML`, `innerHTML`, atau `eval`. Tidak ada token di `localStorage`. Tautan `_blank` memakai `rel` aman |
| Rahasia | Tidak ada kunci atau token di berkas terlacak, `.env` tidak pernah masuk riwayat git, hanya `.env.example` yang terlacak |
| Berkas sensitif di server | `/.env`, `/composer.json`, `/vendor/autoload.php`, `/telescope`, dan `/horizon` menjawab 404, `/storage/logs/laravel.log` menjawab 403 |
| CORS | Hanya satu origin (`FRONTEND_URL`), kredensial diizinkan hanya untuk origin itu |
| Dependensi backend | `composer audit`: tidak ada kerentanan |

## 4. Daftar periksa produksi

Mulailah dari templat `backend/.env.production.example`: salin menjadi `.env` di server, ganti semua nilai bertanda GANTI, lalu `php artisan key:generate`.

Nilai `.env` backend yang **wajib diganti** (jangan salin dari `.env.example`):

| Kunci | Nilai produksi |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | buat baru: `php artisan key:generate` |
| `APP_URL` | URL HTTPS backend |
| `DB_USERNAME`, `DB_PASSWORD` | pengguna khusus dengan sandi kuat, **bukan** `root` kosong |
| `SESSION_SECURE_COOKIE` | `true` |
| `SESSION_DOMAIN` | domain induk, mis. `.contoh.co.id` |
| `SANCTUM_STATEFUL_DOMAINS` | hanya domain frontend (tanpa `localhost`) |
| `FRONTEND_URL` | URL HTTPS frontend |
| `REGISTER_ALLOWED_EMAIL_DOMAINS` | domain email perusahaan, atau kosong bila email pribadi dipakai (lalu set `REGISTER_DEFAULT_STATUS=nonaktif`) |
| `LOG_LEVEL` | `warning` atau `error` |
| `SEED_DEFAULT_PASSWORD` | tidak dipakai di produksi (seeder akun menolak berjalan di luar lokal) |

Frontend:
- Set `NEXT_PUBLIC_BACKEND_URL` ke URL backend produksi **saat build**. Variabel `NEXT_PUBLIC_` ditanam ketika `npm run build`; bila kosong, aplikasi memakai `http://localhost:8000`.

Perintah penerapan (urutan):
1. `composer install --no-dev --optimize-autoloader`
2. `php artisan migrate --force`
3. `php artisan db:seed` (di luar lokal hanya mengisi data master: Bagian, Layanan, Lokasi, Pengaturan; akun contoh otomatis dilewati). Lalu buat Admin pertama: `php artisan akun:buat-admin` (sandi minimal 12 karakter).
4. `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`, lalu **`php artisan keamanan:periksa`**. Perintah ini harus berakhir "Semua pemeriksaan wajib lolos"; bila ada yang GAGAL, kode keluarnya bukan 0 sehingga bisa dipasang di skrip penerapan. Perintah ini juga memeriksa akun contoh `@sbi.test` yang tersisa dan keberadaan Admin aktif
5. `npm ci` lalu `npm run build` dan `npm run start` (atau di belakang proses manajer)

Server dan operasional:
- **Cron:** tambahkan `* * * * * cd /path/backend && php artisan schedule:run >> /dev/null 2>&1`. Tanpa ini tiket **tidak ditutup otomatis** setelah 3 hari kerja.
- **Antrean:** notifikasi dikirim langsung (tidak memakai antrean), jadi tidak perlu `queue:work`.
- **Docroot** web server harus `backend/public`. Folder `storage` dan `bootstrap/cache` dapat ditulis oleh pengguna web server, dan `storage/app/private` tidak boleh dapat diakses langsung dari web.
- **HTTPS** wajib (cookie sesi dan data akun). Aktifkan HSTS setelah HTTPS stabil.
- **Batas unggah:** sejajarkan `upload_max_filesize` dan `post_max_size` PHP serta `client_max_body_size` web server dengan batas aplikasi (bawaan 5 MB per berkas, 5 berkas).
- **PHP:** versi 8.4.1 atau lebih baru, `expose_php = Off`.
- **Cadangan:** jadwalkan cadangan database dan folder `storage/app/private` (lampiran), serta uji pemulihannya.
- **Akun uji:** pastikan tidak ada akun `@sbi.test` di produksi.
- **Pembatas laju:** pembatasan memakai cache berbasis database dan per IP. Bila di belakang proxy, atur `TrustProxies` agar IP klien terbaca benar, kalau tidak semua pengguna dianggap satu IP.

## 5. Pemantauan setelah rilis
- Jalankan `composer audit` dan `npm audit --omit=dev` secara berkala (mis. sebulan sekali) dan sebelum tiap rilis.
- Pantau `storage/logs/laravel.log` untuk lonjakan galat 500 dan percobaan login berulang (respons 429).
- Tinjau akun Admin dan PIC secara berkala, serta nonaktifkan akun pegawai yang sudah tidak bertugas.

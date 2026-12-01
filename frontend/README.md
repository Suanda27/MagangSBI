# Frontend ISM System

Aplikasi Next.js untuk semua peran (Karyawan, PIC, Supervisor, Admin). Gambaran proyek ada di [README utama](../README.md).

## Menjalankan

```bash
npm install
cp .env.example .env.local   # isi NEXT_PUBLIC_BACKEND_URL
npm run dev                  # http://localhost:3000
```

Buka lewat `localhost`, bukan `127.0.0.1`, supaya cookie sesi Sanctum terbaca. Perubahan pada variabel `NEXT_PUBLIC_*` memerlukan restart server.

## Perintah

| Perintah | Fungsi |
|---|---|
| `npm run dev` | Server pengembangan |
| `npm run build` | Build produksi (header keamanan dan CSP aktif hanya di sini) |
| `npm run start` | Menjalankan hasil build |
| `npm run lint` | Pemeriksaan ESLint |

## Struktur `src/`

```text
app/          Halaman per peran: (auth), (employee), (pic), (supervisor), (admin), dan landing di page.tsx
components/   Komponen: layout, shared, landing, fx (animasi), dan per peran
lib/          Klien API, tipe, dan fungsi bantu
```

Tampilan memakai font Inter dan Tailwind CSS 4. Efek animasi mengikuti pengaturan "kurangi gerakan" pengguna.

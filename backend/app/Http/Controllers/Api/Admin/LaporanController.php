<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\StatusPermintaan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EksporAdminRequest;
use App\Http\Requests\Admin\LaporanAdminRequest;
use App\Http\Resources\Pic\PicPermintaanResource;
use App\Models\Bagian;
use App\Models\Layanan;
use App\Models\Plant;
use App\Models\User;
use App\Services\EksporTiket;
use App\Services\LaporanTiket;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Laporan Admin: statistik dan rekap tiket terfilter, plus ekspor CSV, Excel, dan PDF. Hanya baca. */
class LaporanController extends Controller
{
    public function __construct(
        private readonly LaporanTiket $laporan,
        private readonly EksporTiket $ekspor,
    ) {}

    /**
     * GET /api/admin/laporan — baris rekap berpaginasi (`data`, `meta`) dan `ringkasan` untuk SELURUH hasil filter
     * (bukan hanya halaman ini): total, per status, per section, layanan teratas, rata-rata waktu selesai.
     */
    public function index(LaporanAdminRequest $request): AnonymousResourceCollection
    {
        $baris = $this->laporan->denganRelasi($this->laporan->query($request))
            ->latest()->latest('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return PicPermintaanResource::collection($baris)->additional([
            'ringkasan' => $this->laporan->ringkasan($request),
        ]);
    }

    /**
     * GET /api/admin/laporan/ekspor?format=csv|excel|pdf (bawaan csv) — seluruh hasil filter sebagai berkas.
     * PDF dibatasi jumlah barisnya (lihat EksporTiket::MAKS_BARIS_PDF) dan dijawab 422 bila terlampaui.
     */
    public function ekspor(EksporAdminRequest $request): StreamedResponse|Response
    {
        $format = $request->formatEkspor();
        $opsi = ['awalan' => 'laporan-tiket'];

        if ($format === EksporTiket::FORMAT_PDF) {
            $opsi += [
                'judul' => 'Laporan Tiket Seluruh Sistem',
                'keterangan' => $this->keterangan($request),
                'ringkasan' => EksporTiket::ringkasanPdf($this->laporan->ringkasan($request)),
            ];
        }

        return $this->ekspor->alirkan($this->laporan->query($request), $format, $opsi);
    }

    /** @return array<string,string> filter yang aktif, untuk kepala PDF */
    private function keterangan(EksporAdminRequest $request): array
    {
        $dari = $request->query('dari');
        $sampai = $request->query('sampai');
        $status = array_map(fn (string $s) => StatusPermintaan::from($s)->label(), $request->statuses());

        return array_filter([
            'Periode' => ($dari || $sampai) ? ($dari ?: 'awal').' s/d '.($sampai ?: 'sekarang') : 'Semua tanggal',
            'Section' => $request->filled('id_bagian') ? (Bagian::query()->whereKey((int) $request->query('id_bagian'))->value('nama_bagian') ?? '-') : null,
            'Layanan' => $request->filled('id_layanan') ? (Layanan::query()->whereKey((int) $request->query('id_layanan'))->value('nama_layanan') ?? '-') : null,
            'PIC' => $request->filled('id_pic') ? (User::query()->whereKey((int) $request->query('id_pic'))->value('name') ?? '-') : null,
            'Plant' => $request->filled('id_plant') ? (Plant::query()->whereKey((int) $request->query('id_plant'))->value('nama_plant') ?? '-') : null,
            'Status' => $status === [] ? null : implode(', ', $status),
        ], fn ($v) => $v !== null);
    }
}

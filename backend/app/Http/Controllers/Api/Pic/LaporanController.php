<?php

namespace App\Http\Controllers\Api\Pic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pic\EksporPicRequest;
use App\Http\Requests\Pic\LaporanPicRequest;
use App\Models\Bagian;
use App\Services\EksporTiket;
use App\Services\LaporanPic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Laporan pribadi PIC: statistik atas tiket yang ia tangani sendiri, plus ekspor CSV, Excel, dan PDF. Hanya baca. */
class LaporanController extends Controller
{
    public function __construct(
        private readonly LaporanPic $laporan,
        private readonly EksporTiket $ekspor,
    ) {}

    /** GET /api/pic/laporan — ringkasan statistik (lihat LaporanPic::ringkasan). */
    public function index(LaporanPicRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->laporan->ringkasan($request->user(), $request)]);
    }

    /**
     * GET /api/pic/laporan/ekspor?format=csv|excel|pdf (bawaan csv) — tiket yang PIC ini tangani (sesuai filter).
     * PDF dibatasi jumlah barisnya (lihat EksporTiket::MAKS_BARIS_PDF) dan dijawab 422 bila terlampaui.
     */
    public function ekspor(EksporPicRequest $request): StreamedResponse|Response
    {
        $pic = $request->user();
        $format = $request->formatEkspor();
        $opsi = ['awalan' => 'laporan-pic'];

        if ($format === EksporTiket::FORMAT_PDF) {
            $dari = $request->query('dari');
            $sampai = $request->query('sampai');
            $opsi += [
                'judul' => 'Laporan Tiket PIC '.Str::limit((string) $pic?->name, 60),
                'keterangan' => array_filter([
                    'PIC' => (string) $pic?->name,
                    'Periode' => ($dari || $sampai) ? ($dari ?: 'awal').' s/d '.($sampai ?: 'sekarang') : 'Semua tanggal',
                    'Section pengaju' => $request->filled('id_bagian_pengaju')
                        ? (Bagian::query()->whereKey((int) $request->query('id_bagian_pengaju'))->value('nama_bagian') ?? '-') : null,
                ], fn ($v) => $v !== null),
                'ringkasan' => EksporTiket::ringkasanPdf($this->laporan->ringkasan($pic, $request)),
            ];
        }

        return $this->ekspor->alirkan($this->laporan->query($pic, $request), $format, $opsi);
    }
}

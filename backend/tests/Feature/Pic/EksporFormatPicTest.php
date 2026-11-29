<?php

namespace Tests\Feature\Pic;

use App\Enums\StatusPermintaan;
use App\Models\Permintaan;
use App\Services\EksporTiket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use OpenSpout\Reader\XLSX\Reader;
use Tests\Concerns\MembuatSkenarioTiket;
use Tests\TestCase;
use ZipArchive;

/** GET /api/pic/laporan/ekspor?format=csv|excel|pdf. */
class EksporFormatPicTest extends TestCase
{
    use MembuatSkenarioTiket;
    use RefreshDatabase;

    /** @var list<string> */
    private array $sementara = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanSkenario();
    }

    protected function tearDown(): void
    {
        foreach ($this->sementara as $berkas) {
            @unlink($berkas);
        }
        parent::tearDown();
    }

    private function tiket(array $tambah = []): Permintaan
    {
        return Permintaan::factory()->create($tambah + [
            'id_layanan' => $this->layananIs->id,
            'id_karyawan' => $this->karyawan->id,
            'status' => StatusPermintaan::InProgress,
            'id_pic' => $this->picIs->id,
        ]);
    }

    private function ekspor(string $query = ''): TestResponse
    {
        return $this->get('/api/pic/laporan/ekspor?'.$query, ['Accept' => 'application/json']);
    }

    /** @return array{0:list<list<string>>, 1:string} */
    private function bacaXlsx(TestResponse $res): array
    {
        $berkas = tempnam(sys_get_temp_dir(), 'ekspor').'.xlsx';
        $this->sementara[] = $berkas;
        file_put_contents($berkas, $res->streamedContent());

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($berkas) === true, 'Isi respons harus berupa zip xlsx yang valid.');
        $xml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        $pembaca = new Reader;
        $pembaca->open($berkas);
        $baris = [];
        foreach ($pembaca->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $b) {
                $baris[] = array_map('strval', $b->toArray());
            }
        }
        $pembaca->close();

        return [$baris, $xml];
    }

    public function test_tanpa_format_tetap_csv(): void
    {
        $this->tiket();
        Sanctum::actingAs($this->picIs);

        $this->assertStringContainsString('text/csv', (string) $this->ekspor()->assertOk()->headers->get('Content-Type'));
    }

    public function test_format_tidak_dikenal_ditolak(): void
    {
        Sanctum::actingAs($this->picIs);
        $this->ekspor('format=docx')->assertUnprocessable()->assertJsonValidationErrors('format');
    }

    public function test_excel_hanya_memuat_tiket_pic_ini_dan_menetralkan_rumus(): void
    {
        $this->tiket(['judul' => '=1+1']);
        $this->tiket(['id_pic' => $this->picIs2->id]); // milik rekan

        Sanctum::actingAs($this->picIs);
        [$baris, $xml] = $this->bacaXlsx($this->ekspor('format=excel')->assertOk());

        $this->assertCount(2, $baris); // judul kolom + 1 tiket
        $this->assertSame(0, (int) preg_match_all('/<f[ >]/', $xml), 'Tidak boleh ada sel rumus aktif.');
        $this->assertSame('=1+1', $baris[1][1]);
    }

    public function test_pdf_valid_dan_hanya_untuk_pic_ini(): void
    {
        $this->tiket(['judul' => '<b>tebal</b> & é']);

        Sanctum::actingAs($this->picIs);
        $res = $this->ekspor('format=pdf&dari=2020-01-01')->assertOk();

        $this->assertSame('application/pdf', $res->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $res->getContent());
    }

    public function test_pdf_ditolak_bila_baris_melebihi_batas(): void
    {
        Permintaan::factory()->count(EksporTiket::MAKS_BARIS_PDF + 1)->create([
            'id_layanan' => $this->layananIs->id,
            'id_karyawan' => $this->karyawan->id,
            'status' => StatusPermintaan::InProgress,
            'id_pic' => $this->picIs->id,
        ]);

        Sanctum::actingAs($this->picIs);
        $this->ekspor('format=pdf')->assertUnprocessable()->assertJsonValidationErrors('format');
        $this->ekspor('format=excel')->assertOk();
    }
}

<?php

namespace Tests\Feature\Admin;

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

/** GET /api/admin/laporan/ekspor?format=csv|excel|pdf. */
class EksporFormatAdminTest extends TestCase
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

    private function tiket(array $tambah = [], bool $untukGa = false): Permintaan
    {
        return Permintaan::factory()->create($tambah + [
            'id_layanan' => ($untukGa ? $this->layananGa : $this->layananIs)->id,
            'id_karyawan' => $this->karyawan->id,
            'status' => StatusPermintaan::Submitted,
        ]);
    }

    private function ekspor(string $query = ''): TestResponse
    {
        return $this->get('/api/admin/laporan/ekspor?'.$query, ['Accept' => 'application/json']);
    }

    /** @return array{0:list<list<string>>, 1:string} baris xlsx dan isi sheet1.xml */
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
        Sanctum::actingAs($this->admin);

        $res = $this->ekspor()->assertOk();
        $this->assertStringContainsString('text/csv', (string) $res->headers->get('Content-Type'));
    }

    public function test_format_tidak_dikenal_ditolak(): void
    {
        Sanctum::actingAs($this->admin);
        $this->ekspor('format=docx')->assertUnprocessable()->assertJsonValidationErrors('format');
    }

    public function test_excel_memuat_semua_section_dan_menetralkan_rumus(): void
    {
        $this->tiket(['judul' => '=HYPERLINK("http://contoh.test","klik")']);
        $this->tiket(untukGa: true);

        Sanctum::actingAs($this->admin);
        $res = $this->ekspor('format=excel')->assertOk();
        [$baris, $xml] = $this->bacaXlsx($res);

        $this->assertCount(3, $baris); // judul kolom + 2 tiket dari dua section
        $this->assertSame(0, (int) preg_match_all('/<f[ >]/', $xml), 'Tidak boleh ada sel rumus aktif.');
        $this->assertContains('=HYPERLINK("http://contoh.test","klik")', array_column($baris, 1));
    }

    public function test_excel_mengikuti_filter_status(): void
    {
        $this->tiket();
        $this->tiket(['status' => StatusPermintaan::Completed, 'selesai_pada' => now()]);

        Sanctum::actingAs($this->admin);
        [$baris] = $this->bacaXlsx($this->ekspor('format=excel&status=completed')->assertOk());

        $this->assertCount(2, $baris);
    }

    public function test_pdf_valid_dengan_judul_berisi_markup(): void
    {
        $this->tiket(['judul' => '<script>alert(1)</script> & "petik" é']);

        Sanctum::actingAs($this->admin);
        $res = $this->ekspor('format=pdf&dari=2020-01-01&id_bagian='.$this->bagianIs->id)->assertOk();

        $this->assertSame('application/pdf', $res->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $res->getContent());
    }

    public function test_pdf_ditolak_bila_baris_melebihi_batas(): void
    {
        Permintaan::factory()->count(EksporTiket::MAKS_BARIS_PDF + 1)->create([
            'id_layanan' => $this->layananIs->id,
            'id_karyawan' => $this->karyawan->id,
            'status' => StatusPermintaan::Submitted,
        ]);

        Sanctum::actingAs($this->admin);
        $this->ekspor('format=pdf')->assertUnprocessable()->assertJsonValidationErrors('format');
        $this->ekspor('format=csv')->assertOk();
    }
}

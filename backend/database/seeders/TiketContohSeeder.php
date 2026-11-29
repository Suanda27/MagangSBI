<?php

namespace Database\Seeders;

use App\Enums\AksiRiwayat;
use App\Enums\StatusPermintaan;
use App\Models\Lantai;
use App\Models\Layanan;
use App\Models\Permintaan;
use App\Models\Plant;
use App\Models\RiwayatPermintaan;
use App\Models\User;
use App\Services\TicketCreator;
use App\Services\TicketWorkflow;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Tiket contoh untuk UAT dan demo, KHUSUS lingkungan lokal. Tidak ikut DatabaseSeeder; jalankan sendiri:
 *
 *   php artisan db:seed --class=TiketContohSeeder
 *
 * Semua tiket dibuat lewat alur resmi (TicketCreator dan TicketWorkflow), jadi riwayat, notifikasi, dan lampiran
 * konsisten dengan tiket asli. Waktunya digeser ke masa lalu supaya dashboard, laporan, dan tren terlihat hidup.
 *
 * Pengaman:
 *  - Menolak berjalan selain di APP_ENV=local (data palsu tidak boleh masuk server sungguhan).
 *  - Tidak berbuat apa-apa bila sudah ada tiket, supaya tidak tercampur dengan data asli atau berlipat ganda.
 *    Untuk mengulang dari awal: php artisan migrate:fresh --seed, lalu jalankan seeder ini lagi.
 * Butuh akun dan master data dari DatabaseSeeder (php artisan migrate:fresh --seed).
 */
class TiketContohSeeder extends Seeder
{
    /**
     * [karyawan, kode layanan, judul, deskripsi, prioritas, plant, lantai, status akhir, PIC, hari lalu, jumlah revisi, catatan PIC]
     * Status akhir: submitted, in_progress, pending, waiting_review, completed, rejected, revision (diminta revisi,
     * kembali Sedang Diproses), auto_closed (Selesai karena 3 hari kerja tanpa tanggapan).
     *
     * @var list<array{0:string,1:string,2:string,3:string,4:string,5:string,6:string,7:string,8:?string,9:int,10:int,11:string}>
     */
    private const TIKET = [
        ['karyawan.is', 'IS-06', 'Printer lantai 2 tidak bisa mencetak', 'Printer di area staf lantai 2 menampilkan paper jam terus-menerus dan tidak bisa mencetak sejak pagi.', 'tinggi', 'Plant 1', 'Lantai 2', 'completed', 'pic.is1', 9, 1, 'Roller printer diganti dan dibersihkan, sudah diuji cetak 20 lembar.'],
        ['karyawan.is', 'IS-01', 'Permintaan akses VPN untuk supervisor baru', 'Supervisor shift malam yang baru bergabung membutuhkan akses VPN untuk memantau laporan produksi dari rumah.', 'normal', 'Plant 1', 'Lantai 1', 'in_progress', 'pic.is1', 3, 0, ''],
        ['karyawan.is', 'IS-04', 'Koneksi jaringan lambat di ruang meeting B', 'Koneksi Wi-Fi di ruang meeting B sering terputus saat video conference dengan tim luar.', 'tinggi', 'Plant 2', 'Lantai 1', 'waiting_review', 'pic.is2', 2, 0, 'Access point diganti dan kanal diatur ulang, kecepatan stabil di atas 80 Mbps.'],
        ['karyawan.is', 'GA-01', 'AC ruang server mengeluarkan suara bising', 'Unit AC di ruang server bersuara keras dan suhu ruangan naik mendekati 29 derajat.', 'mendesak', 'Plant 1', 'Lantai 1', 'in_progress', 'pic.ga1', 1, 0, ''],
        ['karyawan.is', 'PE-03', 'Kalibrasi timbangan digital loading dock', 'Timbangan digital di loading dock menunjukkan selisih berat lebih dari 2 persen.', 'normal', 'Plant 3', 'Lantai 1', 'completed', 'pic.pe1', 12, 0, 'Timbangan dikalibrasi dengan beban standar, sertifikat terlampir.'],
        ['karyawan.is', 'HR-04', 'Koreksi absensi shift malam tanggal 18', 'Absensi shift malam tanggal 18 tercatat pulang pukul 00.00 padahal lembur sampai 03.00.', 'normal', 'Plant 1', 'Lantai 1', 'completed', 'pic.hr1', 6, 0, 'Data absensi dikoreksi sesuai surat lembur.'],
        ['karyawan.is', 'IS-02', 'Lisensi software CAD hampir habis', 'Lisensi CAD di tiga PC engineering akan berakhir akhir bulan ini.', 'normal', 'Plant 1', 'Lantai 2', 'pending', 'pic.is1', 5, 0, 'Menunggu persetujuan pembelian lisensi dari vendor.'],
        ['karyawan.hr', 'IS-02', 'Instal software desain di PC line 3', 'PC line 3 membutuhkan aplikasi desain label untuk kebutuhan packing.', 'normal', 'Plant 2', 'Lantai 2', 'submitted', null, 0, 0, ''],
        ['karyawan.hr', 'GA-03', 'Penggantian lampu LED area packing', 'Tiga lampu LED di area packing mati dan membuat pencahayaan terlalu redup.', 'normal', 'Plant 2', 'Lantai 2', 'completed', 'pic.ga2', 8, 0, 'Tiga lampu LED diganti, pencahayaan sudah normal.'],
        ['karyawan.hr', 'GA-02', 'Pengadaan kursi ergonomis operator line 2', 'Hidrolik kursi operator line 2 patah, dibutuhkan dua unit kursi ergonomis pengganti.', 'mendesak', 'Plant 3', 'Lantai 2', 'submitted', null, 0, 0, ''],
        ['karyawan.hr', 'PE-01', 'Perbaikan forklift unit 3, daya angkat turun', 'Forklift unit 3 mengalami penurunan daya angkat saat membawa beban di atas 1 ton.', 'tinggi', 'Plant 1', 'Lantai 1', 'waiting_review', 'pic.pe1', 3, 0, 'Pompa hidrolik diperbaiki dan oli diganti, uji angkat 1,5 ton berhasil.'],
        ['karyawan.pe', 'PE-02', 'Sensor PLC conveyor sering error', 'Sensor proximity pada conveyor line 2 sering memberi sinyal palsu sehingga lini berhenti.', 'mendesak', 'Plant 1', 'Lantai 1', 'in_progress', 'pic.pe1', 2, 0, ''],
        ['karyawan.pe', 'PE-04', 'Perbaikan jig fixture station 5', 'Pin penjepit pada jig fixture station 5 aus dan membuat posisi harness bergeser.', 'tinggi', 'Plant 1', 'Lantai 2', 'pending', 'pic.pe1', 4, 0, 'Menunggu suku cadang pin penjepit dari vendor.'],
        ['karyawan.pe', 'IS-05', 'Reset akun email karyawan baru', 'Mohon reset kata sandi email untuk dua karyawan baru yang belum bisa masuk.', 'normal', 'Plant 1', 'Lantai 1', 'rejected', 'pic.is2', 5, 0, 'Akun email karyawan baru dibuat otomatis oleh HR. Silakan ajukan ke Human Resource.'],
        ['karyawan.pe', 'GA-04', 'Kunci loker ruang ganti rusak', 'Lima kunci loker di ruang ganti pria macet dan tidak bisa dikunci.', 'normal', 'Plant 1', 'Lantai 1', 'completed', 'pic.ga1', 7, 0, 'Kunci loker diganti, kunci cadangan diserahkan ke petugas.'],
        ['karyawan.ga', 'ASM-03', 'Penambahan material pendukung line B', 'Line B membutuhkan tambahan 200 kabel tie dan 50 label harness untuk produksi pekan depan.', 'normal', 'Plant 2', 'Lantai 1', 'submitted', null, 1, 0, ''],
        ['karyawan.ga', 'ASM-02', 'Meja kerja station 7 bergoyang', 'Meja kerja pada station 7 bergoyang saat operator bekerja dan mengganggu ketelitian.', 'tinggi', 'Plant 2', 'Lantai 2', 'in_progress', 'pic.asm1', 2, 0, ''],
        ['karyawan.ga', 'HR-01', 'Surat keterangan kerja untuk pengajuan KPR', 'Membutuhkan surat keterangan kerja untuk pengajuan KPR di bank.', 'normal', 'Plant 1', 'Lantai 1', 'completed', 'pic.hr1', 10, 0, 'Surat keterangan kerja sudah diterbitkan dan ditandatangani.'],
        ['karyawan.ga', 'IS-03', 'Monitor PC resepsionis berkedip', 'Monitor di meja resepsionis berkedip dan layar sempat mati sesaat.', 'normal', 'Plant 1', 'Lantai 1', 'revision', 'pic.is2', 4, 1, 'Kabel HDMI diganti dan resolusi diatur ulang.'],
        ['karyawan.asm', 'IS-03', 'Laptop sering restart sendiri', 'Laptop kerja sering restart sendiri saat membuka aplikasi laporan produksi.', 'tinggi', 'Plant 1', 'Lantai 1', 'submitted', null, 0, 0, ''],
        ['karyawan.asm', 'GA-03', 'Lampu koridor gudang redup', 'Dua lampu koridor menuju gudang bahan redup dan menyulitkan pengambilan material malam hari.', 'normal', 'Plant 2', 'Lantai 1', 'auto_closed', 'pic.ga2', 10, 0, 'Lampu koridor diganti dengan LED 18 watt.'],
        ['karyawan.pe', 'HR-03', 'Surat pengantar magang mahasiswa', 'Membutuhkan surat pengantar untuk dua mahasiswa magang di bagian Process Engineering.', 'normal', 'Plant 1', 'Lantai 1', 'auto_closed', 'pic.hr1', 11, 0, 'Surat pengantar magang sudah diterbitkan dan diserahkan ke bagian terkait.'],
        ['karyawan.hr', 'ASM-04', 'Penambahan APD sarung tangan line 1', 'Stok sarung tangan kerja di line 1 menipis, dibutuhkan 30 pasang untuk dua minggu ke depan.', 'normal', 'Plant 3', 'Lantai 1', 'completed', 'pic.asm1', 14, 0, 'Sarung tangan 30 pasang sudah diserahkan ke koordinator line.'],
        ['karyawan.ga', 'PE-05', 'Perubahan layout station inspeksi', 'Station inspeksi akhir perlu digeser 2 meter agar jalur forklift tidak terhalang.', 'normal', 'Plant 3', 'Lantai 2', 'pending', 'pic.pe1', 6, 0, 'Menunggu jadwal henti lini dari bagian produksi.'],
    ];

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('TiketContohSeeder hanya boleh dijalankan di APP_ENV=local. Dibatalkan agar data contoh tidak masuk ke lingkungan lain.');
        }

        if (Permintaan::query()->exists()) {
            $this->command?->warn('Sudah ada tiket di database, seeder dilewati agar tidak tercampur. Untuk mengulang: php artisan migrate:fresh --seed, lalu jalankan seeder ini lagi.');

            return;
        }

        if (! User::query()->where('email', 'admin@sbi.test')->exists() || ! Layanan::query()->exists()) {
            throw new RuntimeException('Akun dan master data belum ada. Jalankan dulu: php artisan migrate:fresh --seed');
        }

        mt_srand(20261129); // acak tetap: hasilnya sama setiap kali dijalankan

        $buat = app(TicketCreator::class);
        $alur = app(TicketWorkflow::class);
        $foto = fn (string $nama): UploadedFile => UploadedFile::fake()->image($nama, 900, 600);
        $lokasiDetail = ['Area staf', 'Ruang kontrol', 'Line produksi', 'Gudang', 'Ruang meeting'];
        $sekarang = now();

        foreach (self::TIKET as $n => [$emailK, $kodeLayanan, $judul, $deskripsi, $prioritas, $namaPlant, $namaLantai, $target, $emailPic, $hari, $revisi, $catatan]) {
            $karyawan = User::query()->where('email', $emailK.'@sbi.test')->firstOrFail();
            $pic = $emailPic ? User::query()->where('email', $emailPic.'@sbi.test')->firstOrFail() : null;
            $plant = Plant::query()->where('nama_plant', $namaPlant)->firstOrFail();
            $lantai = Lantai::query()->where('id_plant', $plant->id)->where('nama_lantai', $namaLantai)->firstOrFail();

            $tiket = $buat->buat($karyawan, [
                'id_layanan' => Layanan::query()->where('kode_layanan', $kodeLayanan)->firstOrFail()->id,
                'id_plant' => $plant->id,
                'id_lantai' => $lantai->id,
                'judul' => $judul,
                'deskripsi' => $deskripsi,
                'prioritas' => $prioritas,
                'lokasi_detail' => $lokasiDetail[$n % 5],
            ], $n % 3 === 0 ? [$foto('kondisi-awal.jpg')] : []);

            $segar = fn (): Permintaan => Permintaan::query()->findOrFail($tiket->id);

            if ($target === 'rejected') {
                $alur->tolak($segar(), $pic, $catatan);
            } elseif ($target !== 'submitted') {
                $alur->terima($segar(), $pic, 'Segera ditangani.');

                if ($target === 'pending') {
                    $alur->ubahStatus($segar(), $pic, StatusPermintaan::Pending, $catatan);
                } elseif (in_array($target, ['waiting_review', 'completed', 'revision', 'auto_closed'], true)) {
                    $alur->kirimHasil($segar(), $pic, [$foto('hasil-1.jpg')], $catatan);

                    for ($i = 0; $i < $revisi; $i++) {
                        $alur->mintaRevisi($segar(), $karyawan, 'Masih ada kendala kecil, mohon dicek ulang.');
                        if ($target !== 'revision') {
                            $alur->kirimHasil($segar(), $pic, [$foto('hasil-revisi.jpg')], 'Sudah diperbaiki sesuai catatan: '.$catatan);
                        }
                    }

                    if ($target === 'completed') {
                        $alur->setujui($segar(), $karyawan);
                    } elseif ($target === 'auto_closed') {
                        // Hasil dianggap dikirim 8 hari lalu agar sudah lewat 3 hari kerja, lalu sistem menutupnya.
                        DB::table('permintaans')->where('id', $tiket->id)->update(['dikirim_pada' => $sekarang->copy()->subDays(8)]);
                        $alur->tutupOtomatis($segar());
                    }
                }
            }

            $this->geserWaktu($tiket->id, $target, $hari, $sekarang);
            $this->command?->line(sprintf('%2d. %-14s %-15s %s', $n + 1, $tiket->kode_tiket, $target, $judul));
        }

        $this->command?->info(count(self::TIKET).' tiket contoh dibuat. Login dengan akun seeder (kata sandi: SEED_DEFAULT_PASSWORD, bawaan "password").');
    }

    /** Memindahkan seluruh jejak waktu satu tiket ke masa lalu, berurutan dan tidak pernah melewati "sekarang". */
    private function geserWaktu(int $idTiket, string $target, int $hari, Carbon $sekarang): void
    {
        $awal = $sekarang->copy()->subDays($hari)->subHours($hari === 0 ? mt_rand(1, 5) : mt_rand(0, 6))->subMinutes(mt_rand(0, 50));
        $riwayat = RiwayatPermintaan::query()->where('id_permintaan', $idTiket)->orderBy('id')->get();
        $batas = $sekarang->copy()->subMinutes(20);

        $jam = [];
        $waktu = $awal->copy();
        foreach ($riwayat as $i => $r) {
            if ($i > 0) {
                $waktu = $waktu->copy()->addMinutes(mt_rand(35, 300));
            }
            if ($waktu->gt($batas)) {
                $waktu = $batas->copy()->subMinutes(max(0, ($riwayat->count() - $i) * 7));
            }
            $jam[$r->id] = $waktu->copy();
        }

        // Tutup otomatis baru terjadi sedikitnya 3 hari kerja setelah hasil dikirim; jangan tampil beberapa menit kemudian.
        $tutup = $riwayat->firstWhere('aksi', AksiRiwayat::AutoClosed);
        $dikirim = $riwayat->where('aksi', AksiRiwayat::ResultSent)->last();
        if ($tutup && $dikirim) {
            $jam[$tutup->id] = $jam[$dikirim->id]->copy()->addDays(4)->min($batas);
        }

        foreach ($jam as $id => $w) {
            DB::table('riwayat_permintaans')->where('id', $id)->update(['created_at' => $w, 'updated_at' => $w]);
        }

        $akhir = $jam[$riwayat->last()->id];
        $set = ['created_at' => $awal, 'updated_at' => $akhir];
        if ($r = $riwayat->firstWhere('aksi', AksiRiwayat::Accepted)) {
            $set['diterima_pada'] = $jam[$r->id];
        }
        if ($dikirim) {
            $set['dikirim_pada'] = $jam[$dikirim->id];
        }
        if ($r = $riwayat->firstWhere('aksi', AksiRiwayat::Approved) ?? $tutup) {
            $set['selesai_pada'] = $jam[$r->id];
        }
        if ($r = $riwayat->firstWhere('aksi', AksiRiwayat::Rejected)) {
            $set['ditolak_pada'] = $jam[$r->id];
        }

        DB::table('permintaans')->where('id', $idTiket)->update($set);
        DB::table('lampirans')->where('id_permintaan', $idTiket)->update(['created_at' => $awal, 'updated_at' => $awal]);
        DatabaseNotification::query()->where('data', 'like', '%"id_permintaan":'.$idTiket.'%')->update(['created_at' => $akhir, 'updated_at' => $akhir]);
    }
}

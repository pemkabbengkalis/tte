<?php

namespace Database\Seeders;

use App\Enums\JenisPermohonan;
use App\Enums\RoleUser;
use App\Enums\StatusPermohonan;
use App\Models\Permohonan;
use App\Models\User;
use App\Services\PermohonanService;
use Illuminate\Database\Seeder;

class DummyPermohonanSeeder extends Seeder
{
    /**
     * Mengisi 25 data permohonan uji coba agar pagination halaman 1-3 dapat dites.
     */
    public function run(): void
    {
        $pemohonList = User::where('role', RoleUser::Pemohon)->get();

        if ($pemohonList->isEmpty()) {
            $pemohonList = collect([
                User::create([
                    'nama_lengkap'      => 'Pemohon Uji Coba',
                    'nip'               => '199001012020011099',
                    'nik'               => '1403010101900099',
                    'email'             => '199001012020011099@bengkaliskab.go.id',
                    'password'          => 'password',
                    'no_hp'             => '081200009999',
                    'pangkat_gol'       => 'Penata Muda / III-a',
                    'jabatan'           => 'Staf Uji Coba',
                    'instansi'          => 'Dinas Komunikasi, Informatika dan Statistik',
                    'unit_kerja'        => 'Sekretariat',
                    'role'              => RoleUser::Pemohon,
                    'email_verified_at' => now(),
                ]),
            ]);
        }

        $verifikatorId = User::where('role', RoleUser::Verifikator)->value('id');
        $service = app(PermohonanService::class);

        $statusPool = [
            StatusPermohonan::MenungguVerifikasi,
            StatusPermohonan::Diproses,
            StatusPermohonan::Diterima,
            StatusPermohonan::Ditolak,
            StatusPermohonan::Selesai,
        ];

        for ($i = 1; $i <= 25; $i++) {
            $status = $statusPool[($i - 1) % count($statusPool)];
            $pemohon = $pemohonList[($i - 1) % $pemohonList->count()];
            $tanggalPengajuan = now()->subHours(26 - $i);

            Permohonan::create([
                'nomor_permohonan'    => $service->generateNomor(),
                'pemohon_id'          => $pemohon->id,
                'jenis_permohonan'    => $i % 4 === 0
                    ? JenisPermohonan::Perpanjangan
                    : JenisPermohonan::SertifikatElektronik,
                'status'              => $status,
                'tanggal_pengajuan'   => $tanggalPengajuan,
                'tanggal_verifikasi'  => in_array($status, [
                    StatusPermohonan::Diproses,
                    StatusPermohonan::Diterima,
                    StatusPermohonan::Ditolak,
                    StatusPermohonan::Selesai,
                ], true) ? $tanggalPengajuan->copy()->addMinutes(30) : null,
                'verifikator_id'      => $status !== StatusPermohonan::MenungguVerifikasi ? $verifikatorId : null,
                'catatan_verifikator' => $status === StatusPermohonan::Ditolak
                    ? 'Data uji coba: berkas kurang jelas.'
                    : null,
                'jumlah_pengajuan'    => 1,
            ]);
        }

        $this->command?->info('Berhasil menambahkan 25 data permohonan uji coba.');
    }
}

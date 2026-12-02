<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Report;
use App\Models\ReportPhoto;
use App\Models\ReportStatusLog;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Categories
        $categoriesData = [
            [
                'name' => 'Jalan Rusak',
                'slug' => 'jalan-rusak',
                'icon' => 'road',
                'sla_hours' => 24,
                'is_active' => true,
            ],
            [
                'name' => 'Lampu Jalan Mati',
                'slug' => 'lampu-mati',
                'icon' => 'lightbulb',
                'sla_hours' => 24,
                'is_active' => true,
            ],
            [
                'name' => 'Banjir & Genangan',
                'slug' => 'banjir',
                'icon' => 'waves',
                'sla_hours' => 12,
                'is_active' => true,
            ],
            [
                'name' => 'Sampah Menumpuk',
                'slug' => 'sampah',
                'icon' => 'trash-2',
                'sla_hours' => 24,
                'is_active' => true,
            ],
            [
                'name' => 'Lainnya',
                'slug' => 'lainnya',
                'icon' => 'help-circle',
                'sla_hours' => 48,
                'is_active' => true,
            ],
        ];

        $categories = [];
        foreach ($categoriesData as $c) {
            $categories[$c['slug']] = Category::firstOrCreate(['slug' => $c['slug']], $c);
        }

        // 2. Seed Wilayah Khusus Desa Suak, Kec. Sidomulyo, Kab. Lampung Selatan 35353
        $kecSidomulyo = Wilayah::firstOrCreate([
            'nama' => 'Kecamatan Sidomulyo',
            'tingkat' => 'kecamatan',
        ]);

        $desaSuak = Wilayah::firstOrCreate([
            'nama' => 'Desa Suak',
            'tingkat' => 'kelurahan',
            'parent_id' => $kecSidomulyo->id,
        ]);

        // 3. Seed Users
        User::firstOrCreate(
            ['email' => 'admin@laporruang.id'],
            [
                'name' => 'Andi (Super Admin)',
                'phone' => '081234567890',
                'role' => User::ROLE_SUPER_ADMIN,
                'password' => Hash::make('password'),
            ]
        );

        $petugas = User::firstOrCreate(
            ['email' => 'petugas@laporruang.id'],
            [
                'name' => 'Sari (Petugas Desa Suak)',
                'phone' => '081298765432',
                'role' => User::ROLE_PETUGAS,
                'wilayah_id' => $desaSuak->id,
                'password' => Hash::make('password'),
            ]
        );

        $warga = User::firstOrCreate(
            ['email' => 'warga@laporruang.id'],
            [
                'name' => 'Rina (Warga Desa Suak)',
                'phone' => '081311223344',
                'role' => User::ROLE_WARGA,
                'password' => Hash::make('password'),
            ]
        );

        if (Report::count() > 0) {
            return;
        }

        // 4. Sample Reports di wilayah Desa Suak, Kec. Sidomulyo, Lampung Selatan 35353
        $sampleReports = [
            [
                'data' => [
                    'category_id' => $categories['jalan-rusak']->id,
                    'user_id' => $warga->id,
                    'title' => 'Jalan berlubang di akses utama Dusun I Desa Suak',
                    'description' => 'Terdapat lubang jalan berdiameter sekitar 70 cm yang membahayakan pengendara motor terutama saat malam hari dan setelah hujan.',
                    'status' => Report::STATUS_DITERIMA,
                    'lat' => -5.628889,
                    'lng' => 105.456111,
                    'address' => 'Jl. Poros Desa Suak, Dusun I, Kec. Sidomulyo 35353',
                    'wilayah_id' => $desaSuak->id,
                    'reporter_name' => 'Anonim',
                    'reported_at' => now()->subHours(2),
                ],
                'initial_photo' => '/images/samples/jalan-rusak.svg',
            ],
            [
                'data' => [
                    'category_id' => $categories['lampu-mati']->id,
                    'user_id' => null,
                    'title' => 'Lampu PJU padam di pertigaan arah Pantai Suak',
                    'description' => 'Dua tiang lampu penerangan jalan umum di sekitar pertigaan Desa Suak padam sejak 2 malam lalu sehingga area persimpangan gelap.',
                    'status' => Report::STATUS_DIVERIFIKASI,
                    'lat' => -5.631200,
                    'lng' => 105.453400,
                    'address' => 'Simpang Pantai Suak, Desa Suak, Kec. Sidomulyo 35353',
                    'wilayah_id' => $desaSuak->id,
                    'reporter_name' => 'Anonim',
                    'reported_at' => now()->subHours(10),
                    'verified_at' => now()->subHours(8),
                ],
                'initial_photo' => '/images/samples/lampu-mati.svg',
            ],
            [
                'data' => [
                    'category_id' => $categories['sampah']->id,
                    'user_id' => $warga->id,
                    'title' => 'Tumpukan sampah di pinggir jalan Dusun II Suak',
                    'description' => 'Sampah rumah tangga dan plastik menumpuk di bahu jalan sejak 3 hari terakhir dan mulai menimbulkan bau tidak sedap.',
                    'status' => Report::STATUS_DITINDAKLANJUTI,
                    'lat' => -5.626500,
                    'lng' => 105.459200,
                    'address' => 'Dusun II Desa Suak, Kec. Sidomulyo 35353',
                    'wilayah_id' => $desaSuak->id,
                    'reporter_name' => 'Anonim',
                    'reported_at' => now()->subHours(30),
                    'verified_at' => now()->subHours(20),
                    'handled_at' => now()->subHours(6),
                ],
                'initial_photo' => '/images/samples/sampah.svg',
            ],
            [
                'data' => [
                    'category_id' => $categories['banjir']->id,
                    'user_id' => null,
                    'title' => 'Genangan air di sekitar saluran irigasi Desa Suak',
                    'description' => 'Saluran drainase tersumbat sedimen dan ranting sehingga air meluap ke badan jalan saat hujan deras.',
                    'status' => Report::STATUS_SELESAI,
                    'lat' => -5.633100,
                    'lng' => 105.458100,
                    'address' => 'Dusun III Desa Suak, Kec. Sidomulyo 35353',
                    'wilayah_id' => $desaSuak->id,
                    'reporter_name' => 'Anonim',
                    'reported_at' => now()->subDays(2),
                    'verified_at' => now()->subDays(2)->addHours(2),
                    'handled_at' => now()->subDays(1),
                    'completed_at' => now()->subHours(5),
                ],
                'initial_photo' => '/images/samples/banjir.svg',
                'proof_photo' => '/images/samples/bukti-selesai.svg',
            ],
            [
                'data' => [
                    'category_id' => $categories['jalan-rusak']->id,
                    'user_id' => null,
                    'title' => 'Bahu jalan tergerus air dekat Balai Desa Suak',
                    'description' => 'Lapisan aspal di tepi jalan mulai amblas selebar 1 meter akibat aliran air hujan yang menggerus tepian.',
                    'status' => Report::STATUS_SELESAI,
                    'lat' => -5.627400,
                    'lng' => 105.454700,
                    'address' => 'Dekat Balai Desa Suak, Kec. Sidomulyo 35353',
                    'wilayah_id' => $desaSuak->id,
                    'reporter_name' => 'Anonim',
                    'reported_at' => now()->subDays(3),
                    'verified_at' => now()->subDays(3)->addHours(1),
                    'handled_at' => now()->subDays(2),
                    'completed_at' => now()->subDays(1)->addHours(4),
                ],
                'initial_photo' => '/images/samples/jalan-rusak.svg',
                'proof_photo' => '/images/samples/bukti-selesai.svg',
            ],
            [
                'data' => [
                    'category_id' => $categories['banjir']->id,
                    'user_id' => null,
                    'title' => 'Gorong-gorong tersumbat di pesisir Dusun IV Suak',
                    'description' => 'Air hujan tertahan di gorong-gorong dan menggenangi akses warga menuju area tambak dan pantai.',
                    'status' => Report::STATUS_DIVERIFIKASI,
                    'lat' => -5.630500,
                    'lng' => 105.451800,
                    'address' => 'Dusun IV Pesisir, Desa Suak, Kec. Sidomulyo 35353',
                    'wilayah_id' => $desaSuak->id,
                    'reporter_name' => 'Anonim',
                    'reported_at' => now()->subHours(18),
                    'verified_at' => now()->subHours(14),
                ],
                'initial_photo' => '/images/samples/banjir.svg',
            ],
        ];

        $firstReport = null;

        foreach ($sampleReports as $index => $item) {
            $repData = $item['data'];
            $report = Report::create($repData);

            if ($index === 0) {
                $firstReport = $report;
            }

            if (! empty($item['initial_photo'])) {
                ReportPhoto::create([
                    'report_id' => $report->id,
                    'type' => 'laporan',
                    'path' => $item['initial_photo'],
                    'caption' => 'Foto laporan awal warga',
                    'uploaded_by' => $repData['user_id'] ?? null,
                ]);
            }

            if (! empty($item['proof_photo'])) {
                ReportPhoto::create([
                    'report_id' => $report->id,
                    'type' => 'penanganan',
                    'path' => $item['proof_photo'],
                    'caption' => 'Bukti penanganan lapangan telah tuntas oleh petugas Desa Suak',
                    'uploaded_by' => $petugas->id,
                ]);
            }

            ReportStatusLog::create([
                'report_id' => $report->id,
                'from_status' => null,
                'to_status' => Report::STATUS_DITERIMA,
                'actor_id' => $repData['user_id'] ?? null,
                'note' => 'Laporan dibuat oleh warga Desa Suak',
                'created_at' => $repData['reported_at'],
            ]);

            if ($report->verified_at) {
                ReportStatusLog::create([
                    'report_id' => $report->id,
                    'from_status' => Report::STATUS_DITERIMA,
                    'to_status' => Report::STATUS_DIVERIFIKASI,
                    'actor_id' => $petugas->id,
                    'note' => 'Lokasi dan kategori laporan telah dikonfirmasi oleh petugas Desa Suak',
                    'created_at' => $report->verified_at,
                ]);
            }

            if ($report->handled_at) {
                ReportStatusLog::create([
                    'report_id' => $report->id,
                    'from_status' => Report::STATUS_DIVERIFIKASI,
                    'to_status' => Report::STATUS_DITINDAKLANJUTI,
                    'actor_id' => $petugas->id,
                    'note' => 'Tim lapangan telah ditugaskan untuk melakukan penanganan di Desa Suak',
                    'created_at' => $report->handled_at,
                ]);
            }

            if ($report->completed_at) {
                ReportStatusLog::create([
                    'report_id' => $report->id,
                    'from_status' => Report::STATUS_DITINDAKLANJUTI,
                    'to_status' => Report::STATUS_SELESAI,
                    'actor_id' => $petugas->id,
                    'note' => 'Penanganan lapangan selesai dan foto bukti telah diunggah',
                    'created_at' => $report->completed_at,
                ]);
            }
        }

        // Contoh laporan duplikat di Desa Suak
        if ($firstReport) {
            $dupReport = Report::create([
                'category_id' => $categories['jalan-rusak']->id,
                'user_id' => null,
                'title' => 'Jalan rusak di depan akses utama Dusun I Suak',
                'description' => 'Lubang di jalan utama Dusun I Desa Suak sangat mengganggu kendaraan roda dua maupun roda empat.',
                'status' => Report::STATUS_DITOLAK,
                'is_duplicate' => true,
                'parent_report_id' => $firstReport->id,
                'rejection_reason' => "Ditandai sebagai duplikat dari laporan induk #{$firstReport->report_no}.",
                'lat' => -5.629050,
                'lng' => 105.456280,
                'address' => 'Jl. Poros Desa Suak, Dusun I, Kec. Sidomulyo 35353',
                'wilayah_id' => $desaSuak->id,
                'reporter_name' => 'Anonim',
                'reported_at' => now()->subHours(1),
            ]);

            ReportPhoto::create([
                'report_id' => $dupReport->id,
                'type' => 'laporan',
                'path' => '/images/samples/jalan-rusak.svg',
                'caption' => 'Foto laporan warga',
            ]);

            ReportStatusLog::create([
                'report_id' => $dupReport->id,
                'from_status' => null,
                'to_status' => Report::STATUS_DITERIMA,
                'note' => 'Laporan dibuat oleh Anonim',
                'created_at' => now()->subHours(1),
            ]);

            ReportStatusLog::create([
                'report_id' => $dupReport->id,
                'from_status' => Report::STATUS_DITERIMA,
                'to_status' => Report::STATUS_DITOLAK,
                'actor_id' => $petugas->id,
                'note' => "Ditandai sebagai duplikat dari laporan #{$firstReport->report_no}. Lokasi kejadian sama.",
                'created_at' => now()->subMinutes(35),
            ]);
        }
    }
}

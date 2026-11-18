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
        // 1. Seed Categories (PRD Section 20.2)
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

        // 2. Seed Wilayah (Kecamatan & Kelurahan di Jakarta Pusat sebagai sampel)
        $kecGambir = Wilayah::firstOrCreate([
            'nama' => 'Kecamatan Gambir',
            'tingkat' => 'kecamatan',
        ]);

        $kelGambir = Wilayah::firstOrCreate([
            'nama' => 'Kelurahan Gambir',
            'tingkat' => 'kelurahan',
            'parent_id' => $kecGambir->id,
        ]);

        $kelPetojo = Wilayah::firstOrCreate([
            'nama' => 'Kelurahan Petojo Selatan',
            'tingkat' => 'kelurahan',
            'parent_id' => $kecGambir->id,
        ]);

        $kecMenteng = Wilayah::firstOrCreate([
            'nama' => 'Kecamatan Menteng',
            'tingkat' => 'kecamatan',
        ]);

        $kelMenteng = Wilayah::firstOrCreate([
            'nama' => 'Kelurahan Menteng',
            'tingkat' => 'kelurahan',
            'parent_id' => $kecMenteng->id,
        ]);

        $kelCikini = Wilayah::firstOrCreate([
            'nama' => 'Kelurahan Cikini',
            'tingkat' => 'kelurahan',
            'parent_id' => $kecMenteng->id,
        ]);

        // 3. Seed Users
        $superAdmin = User::firstOrCreate(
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
                'name' => 'Sari (Petugas Dinas)',
                'phone' => '081298765432',
                'role' => User::ROLE_PETUGAS,
                'wilayah_id' => $kecGambir->id,
                'password' => Hash::make('password'),
            ]
        );

        $warga = User::firstOrCreate(
            ['email' => 'warga@laporruang.id'],
            [
                'name' => 'Rina (Warga)',
                'phone' => '081311223344',
                'role' => User::ROLE_WARGA,
                'password' => Hash::make('password'),
            ]
        );

        // 4. Sample Reports for initial viewing
        $sampleReports = [
            [
                'category_id' => $categories['jalan-rusak']->id,
                'user_id' => $warga->id,
                'title' => 'Lubang jalan cukup dalam di depan halte',
                'description' => 'Ada lubang besar sekitar diameter 60cm dan kedalaman 10cm yang membahayakan pengendara motor saat malam hari atau hujan.',
                'status' => Report::STATUS_DITERIMA,
                'lat' => -6.175392,
                'lng' => 106.827153,
                'address' => 'Jl. Medan Merdeka Barat No. 12, Gambir',
                'wilayah_id' => $kelGambir->id,
                'reporter_name' => 'Rina',
                'reporter_contact' => '081311223344',
                'reported_at' => now()->subHours(2),
            ],
            [
                'category_id' => $categories['lampu-mati']->id,
                'user_id' => null,
                'title' => 'Lampu PJU mati sepanjang 100 meter',
                'description' => 'Tiga tiang lampu penerangan jalan umum mati total sejak 3 malam lalu sehingga jalanan gelap gulita dan rawan kriminalitas.',
                'status' => Report::STATUS_DIVERIFIKASI,
                'lat' => -6.182500,
                'lng' => 106.832000,
                'address' => 'Jl. Kebon Sirih Timur, Menteng',
                'wilayah_id' => $kelMenteng->id,
                'reporter_name' => 'Anonim',
                'reporter_contact' => 'warga_menteng@mail.com',
                'reported_at' => now()->subHours(10),
                'verified_at' => now()->subHours(8),
            ],
            [
                'category_id' => $categories['sampah']->id,
                'user_id' => $warga->id,
                'title' => 'Sampah liar menumpuk di pinggir trotoar',
                'description' => 'Tumpukan sampah plastik dan limbah rumah tangga belum diangkut selama 4 hari dan menimbulkan bau menyengat.',
                'status' => Report::STATUS_DITINDAKLANJUTI,
                'lat' => -6.189000,
                'lng' => 106.840000,
                'address' => 'Jl. Cikini Raya No. 45, Cikini',
                'wilayah_id' => $kelCikini->id,
                'reporter_name' => 'Budi Santoso',
                'reporter_contact' => 'budi@gmail.com',
                'reported_at' => now()->subDays(1),
                'verified_at' => now()->subHours(20),
                'handled_at' => now()->subHours(6),
            ],
            [
                'category_id' => $categories['banjir']->id,
                'user_id' => null,
                'title' => 'Genangan air setinggi 30 cm setelah hujan deras',
                'description' => 'Saluran drainase mampet di persimpangan jalan menyebabkan air meluap ke badan jalan.',
                'status' => Report::STATUS_SELESAI,
                'lat' => -6.170000,
                'lng' => 106.819000,
                'address' => 'Jl. Suryopranoto, Petojo Selatan',
                'wilayah_id' => $kelPetojo->id,
                'reporter_name' => 'Warga Petojo',
                'reporter_contact' => '085712345678',
                'reported_at' => now()->subDays(2),
                'verified_at' => now()->subDays(2)->addHours(2),
                'handled_at' => now()->subDays(1),
                'completed_at' => now()->subHours(5),
            ],
        ];

        foreach ($sampleReports as $index => $repData) {
            $report = Report::create($repData);

            // Create initial status log
            ReportStatusLog::create([
                'report_id' => $report->id,
                'from_status' => null,
                'to_status' => Report::STATUS_DITERIMA,
                'actor_id' => $repData['user_id'] ?? null,
                'note' => 'Laporan dibuat oleh warga',
                'created_at' => $repData['reported_at'],
            ]);

            if ($report->verified_at) {
                ReportStatusLog::create([
                    'report_id' => $report->id,
                    'from_status' => Report::STATUS_DITERIMA,
                    'to_status' => Report::STATUS_DIVERIFIKASI,
                    'actor_id' => $petugas->id,
                    'note' => 'Lokasi dan kategori laporan telah dikonfirmasi oleh petugas',
                    'created_at' => $report->verified_at,
                ]);
            }

            if ($report->handled_at) {
                ReportStatusLog::create([
                    'report_id' => $report->id,
                    'from_status' => Report::STATUS_DIVERIFIKASI,
                    'to_status' => Report::STATUS_DITINDAKLANJUTI,
                    'actor_id' => $petugas->id,
                    'note' => 'Tim lapangan telah ditugaskan untuk melakukan penanganan',
                    'created_at' => $report->handled_at,
                ]);
            }

            if ($report->completed_at) {
                ReportStatusLog::create([
                    'report_id' => $report->id,
                    'from_status' => Report::STATUS_DITINDAKLANJUTI,
                    'to_status' => Report::STATUS_SELESAI,
                    'actor_id' => $petugas->id,
                    'note' => 'Pembersihan saluran dan penyedotan genangan telah selesai dilakukan',
                    'created_at' => $report->completed_at,
                ]);
            }
        }
    }
}

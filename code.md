# PRD — LaporRuang

> Platform Pelaporan Masalah Lingkungan Berbasis Komunitas
> **Dokumen acuan tunggal untuk pengembangan, QA, dan operasional.**

---

## 0. Informasi Dokumen

| Field | Isi |
|---|---|
| Nama produk | LaporRuang |
| Kode proyek | `LPR-V1` |
| Versi dokumen | 2.0 — Final |
| Tanggal | 12 Juni 2025 |
| Status | Disetujui untuk pengembangan |
| Penulis | Product Manager |
| Pihak terkait | Dinas Lingkungan Hidup & PU, Tim Engineering, Tim QA, Legal |
| Stack teknis | Laravel 11 · Vue.js 3 · Inertia.js · PostgreSQL 14 + PostGIS |

### 0.1 Riwayat Revisi

| Versi | Tanggal | Perubahan | Penulis |
|---|---|---|---|
| 0.1 | 02 Jun 2025 | Draf awal: ruang lingkup & tujuan | PM |
| 1.0 | 12 Jun 2025 | Menambahkan kebutuhan fungsional, SLA, dan milestone | PM |
| 2.0 | 12 Jun 2025 | Final: permission matrix, API contract, edge case, analytics plan, QA strategy, DoD | PM |

### 0.2 Definisi & Singkatan (Glossary)

| Istilah | Definisi |
|---|---|
| Laporan | Satu entitas pelaporan masalah lingkungan yang diajukan warga |
| Nomor laporan | Identitas unik publik format `LPR-YYYY-NNNNNN` |
| Status | Tahapan pemrosesan laporan pada state machine |
| SLA | Batas waktu maksimal pemrosesan pada tiap tahap |
| Wilayah | Pembagian administratif (kecamatan/kelurahan) sebagai unit pelaporan |
| Pelapor | Warga yang mengajukan laporan, terdaftar maupun anonim |
| Petugas | Pengguna berperan memproses laporan |
| Audit log | Catatan permanen setiap perubahan data sensitif |
| GeoJSON | Format standar penyimpanan/tukar data geospasial |

---

## Daftar Isi

1. [Ringkasan Eksekutif](#1-ringkasan-eksekutif)
2. [Latar Belakang & Problem Statement](#2-latar-belakang--problem-statement)
3. [Tujuan, Sasaran, dan Non-Tujuan](#3-tujuan-sasaran-dan-non-tujuan)
4. [Persona & User Stories](#4-persona--user-stories)
5. [Peran & Hak Akses](#5-peran--hak-akses)
6. [Ruang Lingkup Fungsional](#6-ruang-lingkup-fungsional)
7. [State Machine & SLA](#7-state-machine--sla)
8. [Kebutuhan Non-Fungsional](#8-kebutuhan-non-fungsional)
9. [Kebutuhan Data & Model](#9-kebutuhan-data--model)
10. [Kontrak API & Integrasi](#10-kontrak-api--integrasi)
11. [Kebutuhan UX & Antarmuka](#11-kebutuhan-ux--antarmuka)
12. [Edge Case & Penanganan Galat](#12-edge-case--penanganan-galat)
13. [Keamanan, Privasi & Kepatuhan](#13-keamanan-privasi--kepatuhan)
14. [Rencana Analitik](#14-rencana-analitik)
15. [Rencana Rilis & Milestone](#15-rencana-rilis--milestone)
16. [Risiko & Mitigasi](#16-risiko--mitigasi)
17. [Strategi QA & Pengujian](#17-strategi-qa--pengujian)
18. [Definition of Done & Release Criteria](#18-definition-of-done--release-criteria)
19. [Asumsi & Pertanyaan Terbuka](#19-asumsi--pertanyaan-terbuka)
20. [Lampiran](#20-lampiran)

---

## 1. Ringkasan Eksekutif

LaporRuang memungkinkan warga melaporkan masalah lingkungan di sekitarnya —
jalan rusak, lampu jalan mati, banjir, dan sampah menumpuk — dalam waktu kurang
dari 90 detik melalui unggah foto, pemilihan kategori, dan penentuan lokasi di
peta. Setiap laporan memperoleh nomor unik yang dapat dipantau publik tanpa
login. Petugas memproses laporan melalui antrean kerja terpusat dan
memperbarui status secara transparan. Peta sebaran dan statistik wilayah
menjadi basis data terbuka untuk perencanaan penanganan.

**Tiga nilai inti:**
1. **Cepat** — pelaporan ringan di perangkat mobile.
2. **Transparan** — status dan bukti penanganan terbuka untuk publik.
3. **Terpercaya** — data terstruktur, terekam audit, dan siap diekspor.

**Ukuran keberhasilan utama:** ≥ 1.000 laporan/bulan, ≥ 75% selesai dalam
30 hari, dan rata-rata waktu verifikasi ≤ 24 jam.

---

## 2. Latar Belakang & Problem Statement

### 2.1 Kondisi saat ini

Pelaporan masalah lingkungan dilakukan melalui kanal yang tidak terstruktur:
media sosial, telepon, surat, atau kedatangan langsung ke kantor. Tidak ada
sistem tunggal yang mencatat, memvalidasi, dan melacak penanganan.

### 2.2 Dampak masalah

| Masalah | Dampak langsung | Dampak jangka panjang |
|---|---|---|
| Laporan tidak tercatat | Laporan hilang, ditangani ulang | Tidak ada data historis |
| Tidak ada status yang terlihat | Warga bertanya berulang ke petugas | Kepercayaan publik menurun |
| Tidak ada antrean kerja | Prioritas penanganan tidak jelas | Penanganan timpang antar wilayah |
| Tidak ada data spasial | Tidak bisa mendeteksi titik rawan | Anggaran tidak berbasis bukti |

### 2.3 Pernyataan masalah

> Warga membutuhkan cara yang cepat dan terpercaya untuk melaporkan masalah
> lingkungan serta memantau penanganannya, sementara petugas membutuhkan
> antrean kerja terpusat dengan data yang akurat dan dapat dipertanggungjawabkan.

### 2.4 Asumsi awal

- Infrastruktur jaringan seluler tersedia di sebagian besar wilayah layanan.
- Minimal satu unit dinas memiliki komitmen untuk memperbarui status laporan.
- Tidak ada kebijakan yang melarang publikasi data laporan agregat per wilayah.

---

## 3. Tujuan, Sasaran, dan Non-Tujuan

### 3.1 Tujuan produk

1. Menurunkan waktu pengisian laporan menjadi **< 90 detik**.
2. Memberikan **nomor laporan dan tautan pelacakan** untuk setiap laporan.
3. Menyediakan **antrean kerja petugas** dengan status yang diperbarui.
4. Menyediakan **peta sebaran dan statistik** yang dapat diakses publik.
5. Menghasilkan **data terstruktur** yang dapat diekspor untuk perencanaan.

### 3.2 Key Results (12 bulan)

| KPI | Definisi metrik | Baseline | Target |
|---|---|---|---|
| Volume laporan | Laporan terkirim per bulan | — | 1.000 |
| Waktu verifikasi | `verified_at - reported_at` (median) | — | ≤ 24 jam |
| Penyelesaian | Laporan `Selesai` dalam 30 hari | — | ≥ 75% |
| Kelengkapan bukti | Laporan dengan ≥1 foto valid | — | ≥ 70% |
| Retensi pelapor | Pelapor mengirim laporan kedua | — | ≥ 30% |
| Akurasi lokasi | Laporan dengan titik valid tersimpan | — | ≥ 95% |
| Kepuasan warga | Skor CSAT halaman pelacakan | — | ≥ 4,0 / 5 |

### 3.3 Non-Tujuan (Out of Scope v1.0)

- Integrasi langsung ke sistem pengadaan/vendor kontraktor.
- Penyelesaian sengketa lahan atau perkara yang memerlukan proses hukum.
- Aplikasi mobile native (v1.0 = web responsif + PWA dasar).
- Pembayaran, retribusi, atau insentif finansial bagi pelapor.
- Penanganan keadaan darurat (bencana, kebakaran) yang mengharuskan kanal darurat.
- Komentar publik terbuka pada laporan (ditunda ke versi berikutnya).

---

## 4. Persona & User Stories

### 4.1 Persona

| ID | Persona | Profil | Kebutuhan utama | Pain point |
|---|---|---|---|---|
| P1 | Rina, warga kota | 28 th, smartphone Android, aktif media sosial | Melapor cepat, tahu status tanpa login | Kapok melapor karena tidak pernah ada kabar |
| P2 | Pak Herman, ketua RT | 52 th, akses terbatas, desktop di kantor keluhan | Pantau wilayahnya, cetak laporan | Laporan warga tercecer di grup WA |
| P3 | Sari, petugas dinas | 35 th, 20–50 laporan/hari | Antrean kerja rapi, filter wilayah | Data tersebar di spreadsheet & WhatsApp |
| P4 | Andi, admin sistem | Pengelola platform | Kelola pengguna & kategori, audit | Tidak ada jejak perubahan data |
| P5 | Ibu Kepala Dinas | Pembuat keputusan | Statistik & tren per wilayah | Laporan kinerja disusun manual |

### 4.2 User Story prioritas tinggi

**US-01 — Mengirim laporan**
*Sebagai warga, saya ingin melaporkan masalah dengan foto dan lokasi, agar dapat segera ditangani.*

Acceptance Criteria:
- AC-01.1 Form hanya membutuhkan 4 input wajib: foto (min. 1), kategori, lokasi, keterangan (20–1.000 karakter).
- AC-01.2 Lokasi terisi otomatis dari GPS; pengguna dapat menggeser penanda peta secara manual.
- AC-01.3 Setelah dikirim, pengguna melihat nomor laporan dan tautan pelacakan dalam 3 detik.
- AC-01.4 Laporan yang gagal terkirim menyimpan isian formulir dan menawarkan percobaan ulang.

**US-02 — Melacak laporan**
*Sebagai warga, saya ingin memantau status laporan saya tanpa login, agar tidak perlu bertanya berulang.*

Acceptance Criteria:
- AC-02.1 Halaman `/laporan/{nomor}` dapat diakses tanpa autentikasi.
- AC-02.2 Timeline menampilkan seluruh perubahan status: waktu, status baru, catatan petugas.
- AC-02.3 Setiap status ditampilkan dengan **ikon + label teks**, bukan warna saja.
- AC-02.4 Halaman menampilkan foto bukti penanganan ketika status `Selesai`.

**US-03 — Memproses laporan**
*Sebagai petugas, saya ingin antrean laporan yang dapat difilter, agar penanganan tepat prioritas.*

Acceptance Criteria:
- AC-03.1 Dasbor menampilkan antrean dengan filter wilayah, kategori, status, dan rentang tanggal.
- AC-03.2 Perubahan status selalu meminta konfirmasi dan mencatat pelaku + waktu.
- AC-03.3 Status `Selesai` tidak dapat disimpan tanpa unggahan foto bukti.
- AC-03.4 Status `Ditolak` memerlukan alasan yang tampil pada halaman publik.

**US-04 — Melihat peta sebaran**
*Sebagai warga, saya ingin melihat masalah di sekitar saya, agar tahu kondisi lingkungan.*

Acceptance Criteria:
- AC-04.1 Peta menampilkan titik laporan dengan cluster pada zoom rendah.
- AC-04.2 Filter kategori, status, wilayah, dan periode berfungsi tanpa memuat ulang halaman.
- AC-04.3 Mengklik titik membuka ringkasan laporan dan tautan ke detail.

**US-05 — Mengunduh data**
*Sebagai pengambil keputusan, saya ingin data terstruktur, agar perencanaan berbasis bukti.*

Acceptance Criteria:
- AC-05.1 Ekspor tersedia dalam format GeoJSON dan CSV.
- AC-05.2 Ekspor mengikuti filter yang sedang aktif.
- AC-05.3 File GeoJSON dapat dibuka langsung di QGIS.

---

## 5. Peran & Hak Akses

| Kemampuan | Warga (anonim) | Warga (terdaftar) | Petugas | Admin Wilayah | Super Admin |
|---|---|---|---|---|---|
| Membuat laporan | ✔ (dengan batas rate) | ✔ | ✔ | ✔ | ✔ |
| Melihat laporan publik | ✔ | ✔ | ✔ | ✔ | ✔ |
| Melihat data kontak pelapor | — | — | ✔ | ✔ | ✔ |
| Mengubah status laporan | — | — | ✔ (wilayahnya) | ✔ | ✔ |
| Menugaskan petugas | — | — | — | ✔ | ✔ |
| Menandai duplikat | — | — | ✔ | ✔ | ✔ |
| Moderasi konten laporan | — | — | — | ✔ | ✔ |
| Kelola kategori & wilayah | — | — | — | ✔ | ✔ |
| Kelola pengguna & peran | — | — | — | — | ✔ |
| Lihat audit log | — | — | — | ✔ (wilayahnya) | ✔ |
| Pengaturan SLA | — | — | — | — | ✔ |

**Aturan:** setiap akses data laporan dibatasi oleh `wilayah_id` kecuali peran
Super Admin. Pelanggaran akses tercatat sebagai peristiwa keamanan.

---

## 6. Ruang Lingkup Fungsional

### 6.1 Modul Laporan Warga

| ID | Kebutuhan | Prioritas |
|---|---|---|
| LPR-01 | Unggah **1–5 foto** per laporan, maks. 5 MB/berkas, format JPEG/PNG/WebP | H |
| LPR-02 | Kategori wajib: Jalan Rusak, Lampu Jalan Mati, Banjir, Sampah Menumpuk, Lainnya | H |
| LPR-03 | Lokasi wajib via peta; GPS otomatis + koreksi manual; tersimpan sebagai titik GeoJSON | H |
| LPR-04 | Keterangan wajib, 20–1.000 karakter | H |
| LPR-05 | Penerbitan **nomor laporan** `LPR-YYYY-NNNNNN` + tautan publik `/laporan/{nomor}` | H |
| LPR-06 | Penyimpanan **draf** untuk dilengkapi nanti (berlaku 30 hari) | M |
| LPR-07 | Kontak (email/WhatsApp) opsional untuk notifikasi | H |
| LPR-08 | Penambahan bukti pendukung setelah laporan terkirim | L |
| LPR-09 | Anti-spam: maks. 10 laporan/jam/IP + captcha setelah 3 percobaan berulang | M |
| LPR-10 | Pra-tinjau sebelum mengirim (foto, lokasi, keterangan) | M |
| LPR-11 | Mode lapor anonim tanpa membuat akun | H |

### 6.2 Modul Pelacakan & Notifikasi

| ID | Kebutuhan | Prioritas |
|---|---|---|
| TRK-01 | Halaman detail: status, timeline, foto, lokasi peta | H |
| TRK-02 | Pelacakan **tanpa login** melalui nomor laporan | H |
| TRK-03 | Timeline permanen mencatat waktu, pelaku peran, dan catatan | H |
| TRK-04 | Notifikasi status via email dan/atau WhatsApp | M |
| TRK-05 | Langganan notifikasi per kategori/wilayah | L |
| TRK-06 | Halaman ringkasan "laporan saya" bagi pengguna terdaftar | M |

### 6.3 Modul Petugas

| ID | Kebutuhan | Prioritas |
|---|---|---|
| PET-01 | Dasbor antrean + filter wilayah, kategori, status, periode | H |
| PET-02 | Transisi status: Diterima → Diverifikasi → Ditindaklanjuti → Selesai / Ditolak | H |
| PET-03 | Penolakan wajib beralasan; alasan tampil publik | H |
| PET-04 | Penugasan laporan ke unit/perorangan | M |
| PET-05 | Unggah **foto bukti penanganan** (sebelum/sesudah) + tanggal penanganan | H |
| PET-06 | Penandaan duplikat (mengacu ke laporan induk) | M |
| PET-07 | Audit log permanen untuk setiap perubahan status | H |
| PET-08 | Pencarian laporan berdasarkan nomor, kata kunci, atau lokasi | M |
| PET-09 | Perubahan status massal untuk kondisi yang sama (mis. genangan di 1 RT) | L |

### 6.4 Modul Peta & Statistik

| ID | Kebutuhan | Prioritas |
|---|---|---|
| MAP-01 | Peta interaktif titik laporan, dikelompokkan per kategori/status | H |
| MAP-02 | Cluster otomatis pada zoom rendah + filter kategori, status, wilayah, periode | H |
| MAP-03 | Statistik wilayah: jumlah per kategori, waktu respons rata-rata, tingkat penyelesaian | H |
| MAP-04 | Tren bulanan per kategori (grafik garis) + corong laporan | M |
| MAP-05 | Ekspor **GeoJSON** dan **CSV** sesuai filter aktif | M |
| MAP-06 | Tautan berbagi dengan gambar pratinjau untuk media sosial | L |
| MAP-07 | Layer heatmap kepadatan laporan | L |

### 6.5 Modul Admin

| ID | Kebutuhan | Prioritas |
|---|---|---|
| ADM-01 | Manajemen pengguna & peran | H |
| ADM-02 | Manajemen kategori & subkategori | H |
| ADM-03 | Manajemen wilayah (kecamatan/kelurahan) | H |
| ADM-04 | Moderasi laporan (sembunyikan/tandai pelanggaran konten) | M |
| ADM-05 | Pengaturan SLA per kategori | M |
| ADM-06 | Ekspor laporan kinerja bulanan (PDF/CSV) | L |
| ADM-07 | Manajemen template notifikasi | M |

---

## 7. State Machine & SLA

### 7.1 Diagram transisi status

```text
                    ┌──────────────────────────────┐
                    │                              ▼
  [ DITERIMA ] ──▶ [ DIVERIFIKASI ] ──▶ [ DITINDAKLANJUTI ] ──▶ [ SELESAI ]
       │                  │                      │
       └──────────────────┴──────────────────────┘
                         ▼
                    [ DITOLAK ]
```

### 7.2 Definisi status & SLA

| Status | Definisi | SLA | Aksi wajib |
|---|---|---|---|
| **Diterima** | Laporan masuk, belum diperiksa | — | — |
| **Diverifikasi** | Foto, lokasi, kategori diperiksa | ≤ 24 jam | Konfirmasi titik & kategori |
| **Ditindaklanjuti** | Dijadwalkan/ditangani unit terkait | ≤ 72 jam | Penugasan unit |
| **Selesai** | Penanganan selesai | — | Foto bukti + tanggal |
| **Ditolak** | Tidak memenuhi syarat / duplikat | ≤ 24 jam | Alasan publik |

### 7.3 Aturan transisi

1. Status hanya dapat maju atau menjadi `Ditolak` — tidak dapat mundur.
2. `Selesai` mensyaratkan minimal **satu foto bukti** dan tanggal penanganan.
3. `Ditolak` mensyaratkan alasan yang tampil di halaman publik.
4. Setiap transisi mencatat `actor_id`, `timestamp`, dan `note` di `report_status_logs`.
5. Laporan duplikat ditandai `is_duplicate` dengan acuan `parent_report_id`; status
   induk mengikuti penanganan laporan induk.
6. Laporan yang tidak bergerak melewati SLA ditandai otomatis sebagai `terlambat`
   dan muncul dengan prioritas merah di antrean petugas.

---

## 8. Kebutuhan Non-Fungsional

| Aspek | Ketentuan | Verifikasi |
|---|---|---|
| Performa | Muat halaman publik ≤ 2,5 detik (4G, HP menengah) | Lighthouse ≥ 85 |
| Performa API | Respons endpoint publik P95 ≤ 400 ms | Load test |
| Responsivitas | Layar 360px – 2560px | Uji lintas perangkat |
| Aksesibilitas | WCAG 2.1 AA; status = ikon + teks, warna bukan satu-satunya penanda | axe-core, uji manual |
| Ketersediaan | Uptime 99,5% per bulan | Monitoring uptime |
| Skala | 50.000 laporan/tahun; 5.000 titik peta tanpa lag | Load test |
| Keamanan | OWASP Top 10; rate limiting; sanitasi gambar; CSRF/Sesi Laravel | Security review |
| Privasi | Data kontak privat; dasar hukum UU No. 25/2009, Perpres No. 54/2010 | Review legal |
| Retensi | Laporan & foto disimpan **5 tahun** | Job terjadwal |
| Audit | Log tak terhapus untuk perubahan status & aksi admin | Audit review |
| Bahasa | Antarmuka Bahasa Indonesia (v1.0) | QA linguistik |
| Offline | Formulir menyimpan isian lokal saat koneksi terputus | Uji airplane mode |
| Backup | Backup basis data harian; retensi backup 30 hari | Uji pemulihan |

---

## 9. Kebutuhan Data & Model

### 9.1 Skema entitas

| Entitas | Field utama | Catatan |
|---|---|---|
| `reports` | id, report_no, category_id, user_id (nullable), title, description, status, lat, lng, address, wilayah_id, reported_at, verified_at, handled_at, completed_at, is_duplicate, parent_report_id | `report_no` unik |
| `report_photos` | id, report_id, type (`laporan`/`penanganan`), path, caption, uploaded_by | Maks. 5 per laporan |
| `report_status_logs` | id, report_id, from_status, to_status, actor_id, note, created_at | Append-only |
| `categories` | id, name, slug, icon, sla_hours, is_active | — |
| `wilayah` | id, nama, tingkat (`kecamatan`/`kelurahan`), parent_id, geom | PostGIS polygon |
| `users` | id, name, email, phone, role, wilayah_id, password | — |
| `notifications` | id, report_id, channel, recipient, sent_at, status | — |
| `audit_logs` | id, actor_id, action, entity, entity_id, payload, created_at | Immutable |

### 9.2 Indeks & performa

- Indeks spasial `GIST` pada `reports.geom` dan `wilayah.geom`.
- Indeks komposit `reports(status, wilayah_id, reported_at)` untuk antrean.
- Indeks `reports.report_no` untuk pencarian publik.
- Agregasi statistik di-cache 15 menit, invalidasi pada transisi status.

### 9.3 Aturan validasi data

| Field | Aturan |
|---|---|
| `report_no` | Format `LPR-YYYY-NNNNNN`, unik, dihasilkan sistem |
| `lat`, `lng` | Wajib, dalam batas koordinat Indonesia |
| `description` | 20–1.000 karakter, disaring XSS |
| `photo` | JPEG/PNG/WebP, ≤ 5 MB, EXIF dilucuti, nama berkas diacak |
| `status` | Hanya nilai enum yang diizinkan |

---

## 10. Kontrak API & Integrasi

### 10.1 Endpoint utama

| Metode | Endpoint | Deskripsi | Autentikasi |
|---|---|---|---|
| `POST` | `/api/v1/reports` | Buat laporan baru | Publik (rate-limited) |
| `GET` | `/api/v1/reports/{report_no}` | Detail laporan publik | Publik |
| `GET` | `/api/v1/reports` | Daftar laporan (filter, paginasi) | Token |
| `PATCH` | `/api/v1/reports/{id}/status` | Ubah status | Petugas/Admin |
| `POST` | `/api/v1/reports/{id}/photos` | Tambah foto (bukti/pendukung) | Token |
| `POST` | `/api/v1/reports/{id}/duplicate` | Tandai duplikat | Petugas/Admin |
| `GET` | `/api/v1/stats/wilayah` | Statistik wilayah | Publik |
| `GET` | `/api/v1/export?format=geojson` | Ekspor data terfilter | Token |
| `GET` | `/api/v1/categories` | Daftar kategori aktif | Publik |
| `GET` | `/api/v1/wilayah` | Daftar wilayah & geometri | Publik |

### 10.2 Format respons

```json
{
  "success": true,
  "data": {
    "report_no": "LPR-2025-000001",
    "status": "diverifikasi",
    "category": "jalan-rusak",
    "location": { "lat": -6.2000, "lng": 106.8166 },
    "timeline": [
      { "status": "diterima", "at": "2025-06-12T09:00:00Z" },
      { "status": "diverifikasi", "at": "2025-06-12T14:20:00Z", "note": "Titik dikonfirmasi" }
    ]
  },
  "meta": { "request_id": "req_8f2a...", "version": "v1" }
}
```

### 10.3 Batas & perilaku

| Aspek | Ketentuan |
|---|---|
| Rate limit publik | 10 laporan/jam/IP; 60 request menit/IP |
| Versi API | Prefix `/api/v1`; perubahan merusak = versi baru |
| Galat | Format `{ success:false, error:{ code, message } }` |
| Idempotensi | `POST /reports` menerima header `Idempotency-Key` |
| Integrasi eksternal | WhatsApp Gateway (notifikasi), Mapbox (peta), S3-compatible (objek) |

---

## 11. Kebutuhan UX & Antarmuka

### 11.1 Layar yang diserahkan

| Kode | Layar | Deskripsi | Estimasi |
|---|---|---|---|
| T-01 | Form laporan warga | 4 langkah: foto → kategori → lokasi → keterangan | 5 hari |
| T-02 | Peta sebaran publik | Cluster, filter, ringkasan titik | 8 hari |
| T-03 | Detail laporan & timeline | Status, foto, peta, bukti | 4 hari |
| T-04 | Dasbor petugas Dinas | Antrean, filter, aksi status | 10 hari |
| T-05 | Statistik wilayah | Grafik, tabel, ekspor | 6 hari |
| T-06 | Arsip & pencarian publik | Pencarian nomor/kata kunci | 4 hari |
| T-07 | Admin panel | Pengguna, kategori, wilayah, moderasi | 8 hari |

### 11.2 Prinsip UX

- **Minim langkah** — 4 input wajib, tanpa akun, alur satu halaman berbagian.
- **Umpan balik jelas** — setiap aksi memberi konfirmasi; nomor laporan langsung terlihat.
- **Terbaca di mana pun** — mobile-first; tautan pelacakan mudah dibagikan.
- **Inklusif** — kontras tinggi, target sentuh ≥ 44 px, dukungan pembaca layar.

### 11.3 Sistem desain

- Design token: warna, tipografi, jarak, radius — sumber tunggal di Tailwind config.
- Komponen inti: Button, Input, Select, Card, Map Container, Status Badge, Timeline, Toast, Modal.
- Setiap Status Badge memuat **ikon + label teks**; warna hanya pelengkap.

---

## 12. Edge Case & Penanganan Galat

| Skenario | Perilaku yang diharapkan |
|---|---|
| GPS tidak tersedia | Ajukan lokasi manual; validasi titik wajib dipilih di peta |
| Unggahan foto gagal di tengah jalan | Simpan isian; tawarkan unggah ulang per berkas |
| Koneksi terputus saat kirim | Simpan draf lokal; kirim otomatis saat daring |
| Nomor laporan tidak ditemukan | Halaman error ramah + tautan ke bantuan |
| Laporan duplikat oleh warga berbeda | Petugas menandai duplikat; pelapor diberi tahu induknya |
| Gambar berisi data pribadi | Sensor otomatis wajah/plat pada tampilan publik |
| Deskripsi mengandung konten kasar | Peringatan saat mengetik; moderasi admin |
| Batas 5 foto terlampaui | Notifikasi jelas saat memilih berkas ke-6 |
| Perubahan status oleh peran salah | Tolak akses 403; catat peristiwa keamanan |
| Beban puncak saat banjir | Antrean Redis menahan beban; prioritas laporan darurat |
| Laporan melewati SLA | Status `terlambat`; muncul di atas antrean petugas |
| Berkas gambar rusak/berbahaya | Deteksi MIME nyata; tolak berkas tidak valid |

---

## 13. Keamanan, Privasi & Kepatuhan

### 13.1 Keamanan aplikasi

- Autentikasi peran dengan Laravel policies; otorisasi per `wilayah_id`.
- Proteksi CSRF, sanitasi output XSS, prepared statement (SQL injection).
- Penyimpanan kata sandi dengan `bcrypt`; dukungan 2FA untuk peran admin (milestone 2).
- Rate limiting per IP & per akun; deteksi pola spam laporan.
- Pelucutan EXIF gambar; nama berkas diacak; akses objek melalui URL bertanda tangan.
- Audit log immutable untuk perubahan status, moderasi, dan aksi admin.

### 13.2 Privasi data

| Data | Klasifikasi | Retensi | Paparan publik |
|---|---|---|---|
| Foto laporan | Publik (setelah moderasi) | 5 tahun | Ya (terfilter) |
| Nama pelapor | Privat | 5 tahun | Tidak |
| Email/telepon | Sangat privat | 5 tahun | Tidak (hanya petugas) |
| Lokasi kejadian | Publik | 5 tahun | Ya (tingkat kelurahan) |
| Audit log | Internal | Permanen | Tidak |

### 13.3 Kepatuhan

- UU No. 25 Tahun 2009 tentang Pelayanan Publik.
- Perpres No. 54 Tahun 2010 tentang Pengaduan Pelayanan Publik.
- PP No. 71 Tahun 2019 tentang Penyelenggaraan Sistem dan Transaksi Elektronik.
- UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (persiapan kepatuhan).

---

## 14. Rencana Analitik

| Peristiwa | Properti | Tujuan |
|---|---|---|
| `report_form_started` | source, category_preselected | Funnel pembuatan laporan |
| `report_form_completed` | duration_seconds, photo_count | Ukur target < 90 detik |
| `report_submitted` | report_no, category, wilayah_id | Volume & sebaran |
| `report_status_changed` | from, to, actor_role, duration_in_status | Ukur SLA |
| `report_tracking_viewed` | report_no, source | Ukur keterlibatan publik |
| `map_filter_used` | filters, result_count | Nilai peta sebaran |
| `export_generated` | format, filters, row_count | Nilai data terbuka |
| `notification_sent` | channel, status | Keandalan notifikasi |

**Ketentuan:** analitik tidak merekam data kontak pribadi; pelaporan agregat
digunakan untuk KPI bulanan.

---

## 15. Rencana Rilis & Milestone

| Tahap | Cakupan | Estimasi | Kriteria naik |
|---|---|---|---|
| **M1 — Rilis pilot** | LPR-01…05, TRK-01…03, PET-01…03, ADM-01…03, T-01/02/03 | Minggu 1–6 | Alur lapor → lacak berfungsi end-to-end |
| **M2 — Operasional** | PET-04…08, TRK-04/06, SAV lengkap, T-04 | Minggu 7–12 | SLA verifikasi ≤ 24 jam tercapai |
| **M3 — Data & publik** | MAP-01…05, T-05/06, ekspor GeoJSON | Minggu 13–18 | Ekspor valid dibuka di QGIS |
| **M4 — Penyempurnaan** | LPR-06/08/09/10, PET-09, MAP-06/07, ADM-04…07 | Minggu 19–24 | Semua acceptance criteria lulus |

**Urutan dependensi:** skema data → API laporan → antrean petugas → statistik →
ekspor. Fitur notifikasi bergantung pada kontrak gateway WhatsApp.

---

## 16. Risiko & Mitigasi

| Risiko | Probabilitas | Dampak | Mitigasi | Pemilik |
|---|---|---|---|---|
| Laporan spam / tidak valid | Tinggi | Antrean tersendat | Rate limiting, verifikasi foto, moderasi, duplikat | Eng + Admin |
| Lokasi tidak akurat | Sedang | Penanganan salah sasaran | Validasi GPS + koreksi manual + cek petugas | Product |
| Adopsi petugas rendah | Sedang | Status tidak diperbarui | Pelatihan, SLA publik, laporan kinerja bulanan | Ops |
| Foto berisi data pribadi | Sedang | Pelanggaran privasi | Sensor otomatis, panduan unggah, moderasi | Eng + Legal |
| Beban puncak saat banjir | Sedang | Performa menurun | Antrean Redis, CDN gambar, indeks spasial | Eng |
| Ketergantungan gateway eksternal | Sedang | Notifikasi terhambat | Fallback email; antrean retry | Eng |
| Perubahan kebijakan wilayah | Rendah | Ruang lingkup berubah | Kontrol versi PRD; revisi terdokumentasi | PM |

---

## 17. Strategi QA & Pengujian

| Jenis | Cakupan | Target |
|---|---|---|
| Unit test | Validasi model, transisi status, generator nomor laporan | Coverage ≥ 80% |
| Feature test | Seluruh endpoint API & hak akses per peran | Semua use case utama |
| Integrasi | Unggahan objek, notifikasi, ekspor GeoJSON | Lulus regresi |
| End-to-end | Alur warga → petugas → selesai | Skenario kunci otomatis |
| Uji performa | 5.000 titik peta; 100 request/detik endpoint publik | P95 ≤ 400 ms |
| Uji keamanan | OWASP Top 10, rate limit, unggahan berkas berbahaya | Tidak ada temuan kritis |
| Uji aksesibilitas | axe-core + uji keyboard + pembaca layar | WCAG 2.1 AA |
| Uji lintas perangkat | Chrome, Safari, Firefox; Android/iOS; 360–2560px | Tidak ada regresi visual |
| Uji pengguna | 5 warga + 2 petugas pada prototipe | Selesai lapor < 90 detik |

**Kriteria masuk QA:** fitur ditandai "siap uji" dengan acceptance criteria
terdokumentasi, data uji tersedia, dan lingkungan staging stabil.

---

## 18. Definition of Done & Release Criteria

### 18.1 Definition of Done (per fitur)

1. Kode ditinjau rekan (code review) dan lolos CI.
2. Unit & feature test ditambahkan, coverage tidak menurun.
3. Acceptance criteria terpenuhi dan diverifikasi QA.
4. Dokumentasi API diperbarui bila kontrak berubah.
5. Tidak ada regresi aksesibilitas (axe-core bersih).
6. Peristiwa analitik terkait diimplementasikan.
7. Catatan rilis diperbarui.

### 18.2 Release Criteria (per milestone)

1. Seluruh acceptance criteria utama lulus di staging.
2. Tidak ada bug tingkat `blocker`/`critical` yang terbuka.
3. Uji performa & keamanan memenuhi ambang batas.
4. Dokumentasi pengguna (panduan warga & petugas) tersedia.
5. Rencana pemulihan & rollback diuji.
6. Persetujuan tertulis dari pemangku kepentingan.

---

## 19. Asumsi & Pertanyaan Terbuka

### 19.1 Asumsi

- Satu unit dinas berkomitmen memperbarui status laporan setiap hari kerja.
- Data laporan agregat aman dipublikasikan tanpa izin khusus.
- Anggaran layanan peta dan penyimpanan objek tersedia untuk 12 bulan.

### 19.2 Pertanyaan terbuka

| # | Pertanyaan | Dampak | Pemilik | Tenggat |
|---|---|---|---|---|
| Q1 | Apakah nomor laporan perlu diberi prefiks per wilayah? | Skema nomor laporan | PM + Dinas | Minggu 1 |
| Q2 | Berapa jumlah petugas aktif dan kapasitas harian? | Batas antrean & SLA | Ops | Minggu 2 |
| Q3 | Apakah perlu integrasi WhatsApp resmi atau cukup email? | Notifikasi | PM + Eng | Minggu 2 |
| Q4 | Siapa pemilik moderasi konten foto? | Alur moderasi | Admin | Minggu 3 |
| Q5 | Berapa lama retensi data sesuai kebijakan daerah? | Kebijakan retensi | Legal | Minggu 3 |

---

## 20. Lampiran

### 20.1 Dasar hukum

- UU No. 25 Tahun 2009 tentang Pelayanan Publik.
- Perpres No. 54 Tahun 2010 tentang Pengaduan Pelayanan Publik.
- PP No. 71 Tahun 2019 tentang Penyelenggaraan Sistem dan Transaksi Elektronik.
- UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.

### 20.2 Kategori bawaan

| Kategori | Slug | SLA verifikasi | Ikon |
|---|---|---|---|
| Jalan Rusak | `jalan-rusak` | 24 jam | jalan |
| Lampu Jalan Mati | `lampu-mati` | 24 jam | lampu |
| Banjir | `banjir` | 12 jam | air |
| Sampah Menumpuk | `sampah` | 24 jam | tong |
| Lainnya | `lainnya` | 48 jam | tanda tanya |

### 20.3 Format nomor laporan

`LPR-{tahun}-{6 digit urut}` — contoh: `LPR-2025-000001`.
Nomor bersifat permanen, tidak dapat diubah, dan menjadi kunci pencarian publik.

### 20.4 Referensi

- WCAG 2.1 — Web Content Accessibility Guidelines.
- OWASP Top 10 (2021).
- GeoJSON — RFC 7946.

---

*Dokumen ini adalah acuan tunggal kebutuhan produk untuk tahap pengembangan.
Setiap perubahan lingkup wajib dicatat sebagai revisi PRD dengan penomoran versi
pada bagian 0.1.*
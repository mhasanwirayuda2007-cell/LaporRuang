<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Report;
use App\Models\ReportPhoto;
use App\Models\ReportStatusLog;
use App\Models\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    /**
     * T-02 & Landing: Peta Sebaran Publik & Ringkasan Laporan
     */
    public function index(Request $request): Response
    {
        $region = config('laporruang.region');
        $centerLat = (float) $region['center_lat'];
        $centerLng = (float) $region['center_lng'];
        $latDelta = 0.05;
        $lngDelta = 0.05;

        $scopeToDesaSuak = function ($q) use ($centerLat, $centerLng, $latDelta, $lngDelta) {
            $q->whereBetween('lat', [$centerLat - $latDelta, $centerLat + $latDelta])
              ->whereBetween('lng', [$centerLng - $lngDelta, $centerLng + $lngDelta]);
        };

        $categories = Category::where('is_active', true)
            ->withCount(['reports' => $scopeToDesaSuak])
            ->get();
        $wilayahList = Wilayah::where('tingkat', 'kecamatan')->with('children')->get();

        $query = Report::with(['category', 'wilayah', 'photos'])
            ->where($scopeToDesaSuak);

        // Filter kategori
        if ($request->filled('category')) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->category);
            });
        }

        // Filter status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter wilayah
        if ($request->filled('wilayah_id')) {
            $query->where(function ($q) use ($request) {
                $q->where('wilayah_id', $request->wilayah_id)
                  ->orWhereHas('wilayah', function ($sub) use ($request) {
                      $sub->where('parent_id', $request->wilayah_id);
                  });
            });
        }

        // Search query
        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($q) use ($search) {
                $q->where('report_no', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $reports = $query->latest('reported_at')->limit(100)->get()
            ->each(fn (Report $report) => $report->makeHidden(['reporter_contact', 'user_id']));

        // Summary stats khusus wilayah Desa Suak
        $statsBase = Report::query()->where($scopeToDesaSuak);
        $totalReports = (clone $statsBase)->count();
        $completedReports = (clone $statsBase)->where('status', Report::STATUS_SELESAI)->count();
        $validReports = (clone $statsBase)->where('status', '!=', Report::STATUS_DITOLAK)->count();

        $stats = [
            'total' => $totalReports,
            'diterima' => (clone $statsBase)->where('status', Report::STATUS_DITERIMA)->count(),
            'proses' => (clone $statsBase)->whereIn('status', [Report::STATUS_DIVERIFIKASI, Report::STATUS_DITINDAKLANJUTI])->count(),
            'selesai' => $completedReports,
            'completion_rate' => $validReports > 0 ? round(($completedReports / $validReports) * 100) : 0,
        ];

        return Inertia::render('Reports/Index', [
            'reports' => $reports,
            'categories' => $categories,
            'wilayahList' => $wilayahList,
            'filters' => $request->only(['category', 'status', 'wilayah_id', 'q']),
            'stats' => $stats,
        ]);
    }

    /**
     * T-01: Form Pelaporan Masalah Warga
     */
    public function create(): Response
    {
        $categories = Category::where('is_active', true)->get();
        $wilayahList = Wilayah::all();
        $defaultWilayahId = Wilayah::where('nama', 'Desa Suak')->value('id');

        return Inertia::render('Reports/Create', [
            'categories' => $categories,
            'wilayahList' => $wilayahList,
            'defaultWilayahId' => $defaultWilayahId,
        ]);
    }

    /**
     * Hitung jarak antar dua koordinat dalam kilometer (Rumus Haversine).
     */
    private function haversineDistanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $earthRadiusKm * asin(min(1.0, sqrt($a)));
    }

    /**
     * Simpan Laporan Warga Baru (Khusus Wilayah Desa Suak, Kec. Sidomulyo)
     */
    public function store(Request $request)
    {
        $isDemoMode = (bool) config('laporruang.demo_mode', false) && ! $request->boolean('disable_demo');
        $userCoordRule = $isDemoMode ? 'nullable' : 'required';

        $validated = $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:5'],
            'photos.*' => ['required', 'file', 'image', 'mimes:jpeg,png,webp,jpg', 'max:5120'], // max 5MB
            'category_id' => ['required', 'exists:categories,id'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'user_lat' => [$userCoordRule, 'numeric', 'between:-90,90'],
            'user_lng' => [$userCoordRule, 'numeric', 'between:-180,180'],
            'disable_demo' => ['nullable', 'boolean'],
            'address' => ['nullable', 'string', 'max:255'],
            'wilayah_id' => ['nullable', 'exists:wilayah,id'],
            'description' => ['required', 'string', 'min:20', 'max:1000'],
        ], [
            'photos.required' => 'Wajib mengambil minimal 1 foto bukti masalah melalui kamera.',
            'photos.min' => 'Wajib mengambil minimal 1 foto bukti masalah melalui kamera.',
            'photos.max' => 'Maksimal 5 foto per laporan.',
            'photos.*.max' => 'Ukuran setiap berkas foto maksimal 5 MB.',
            'category_id.required' => 'Pilih kategori masalah.',
            'lat.required' => 'Titik lokasi di peta wajib ditentukan.',
            'lng.required' => 'Titik lokasi di peta wajib ditentukan.',
            'user_lat.required' => 'Verifikasi lokasi GPS perangkat wajib diaktifkan untuk melapor.',
            'user_lng.required' => 'Verifikasi lokasi GPS perangkat wajib diaktifkan untuk melapor.',
            'description.required' => 'Keterangan masalah wajib diisi.',
            'description.min' => 'Keterangan masalah minimal 20 karakter.',
            'description.max' => 'Keterangan masalah maksimal 1.000 karakter.',
        ]);

        $region = config('laporruang.region');
        $centerLat = (float) $region['center_lat'];
        $centerLng = (float) $region['center_lng'];
        $radiusKm = (float) $region['radius_km'];
        $regionName = $region['full_name'];

        if (! $isDemoMode) {
            $userDistance = $this->haversineDistanceKm(
                (float) $validated['user_lat'],
                (float) $validated['user_lng'],
                $centerLat,
                $centerLng
            );

            if ($userDistance > $radiusKm) {
                throw ValidationException::withMessages([
                    'user_location' => 'Anda terdeteksi berada di luar wilayah ' . $regionName . ' (jarak ' . number_format($userDistance, 1) . ' km). Anda tidak dapat melapor di luar wilayah tersebut.',
                ]);
            }
        }

        $pinDistance = $this->haversineDistanceKm(
            (float) $validated['lat'],
            (float) $validated['lng'],
            $centerLat,
            $centerLng
        );

        if ($pinDistance > $radiusKm) {
            throw ValidationException::withMessages([
                'lat' => 'Titik lokasi pada peta berada di luar batas wilayah ' . $regionName . '.',
            ]);
        }

        $desaSuakId = Wilayah::where('nama', 'Desa Suak')->value('id') ?? ($validated['wilayah_id'] ?? null);

        return DB::transaction(function () use ($request, $validated, $desaSuakId) {
            $cleanDescription = trim(strip_tags($validated['description']));
            $cleanAddress = isset($validated['address']) ? trim(strip_tags($validated['address'])) : null;
            $autoTitle = mb_substr($cleanDescription, 0, 60) . (mb_strlen($cleanDescription) > 60 ? '...' : '');

            $report = Report::create([
                'category_id' => $validated['category_id'],
                'user_id' => auth()->id() ?? null,
                'title' => $autoTitle,
                'description' => $cleanDescription,
                'status' => Report::STATUS_DITERIMA,
                'lat' => $validated['lat'],
                'lng' => $validated['lng'],
                'address' => $cleanAddress !== '' ? $cleanAddress : null,
                'wilayah_id' => $desaSuakId,
                'reporter_name' => auth()->check() ? auth()->user()->name : 'Anonim',
                'reporter_contact' => auth()->check() ? auth()->user()->email : null,
                'reported_at' => now(),
            ]);

            // Simpan foto-foto bukti awal
            if ($request->hasFile('photos')) {
                foreach ($request->file('photos') as $photoFile) {
                    $path = $photoFile->store('reports', 'public');
                    ReportPhoto::create([
                        'report_id' => $report->id,
                        'type' => 'laporan',
                        'path' => $path,
                        'uploaded_by' => auth()->id() ?? null,
                    ]);
                }
            }

            // Catat log status awal
            ReportStatusLog::create([
                'report_id' => $report->id,
                'from_status' => null,
                'to_status' => Report::STATUS_DITERIMA,
                'actor_id' => auth()->id() ?? null,
                'note' => 'Laporan dibuat oleh ' . ($report->reporter_name ?: 'Warga'),
                'created_at' => now(),
            ]);

            // Audit log
            AuditLog::create([
                'actor_id' => auth()->id() ?? null,
                'action' => 'create_report',
                'entity' => 'Report',
                'entity_id' => $report->id,
                'payload' => [
                    'report_no' => $report->report_no,
                    'category_id' => $report->category_id,
                    'ip' => $request->ip(),
                ],
            ]);

            return redirect()->route('reports.show', $report->report_no)
                ->with('success', 'Laporan berhasil diajukan dengan nomor ' . $report->report_no);
        });
    }

    /**
     * T-03: Pelacakan Publik Laporan (US-02 / TRK-01..03) Tanpa Login
     */
    public function show(string $report_no): Response
    {
        $report = Report::where('report_no', $report_no)
            ->with([
                'category',
                'wilayah',
                'photos',
                'statusLogs.actor',
                'parentReport',
                'duplicates',
            ])
            ->firstOrFail();

        // Lindungi privasi pelapor & petugas di halaman publik
        $report->makeHidden(['reporter_contact', 'user_id']);
        $report->statusLogs->each(function ($log) {
            $log->actor?->makeHidden(['email', 'phone', 'email_verified_at', 'wilayah_id']);
        });

        // Pisahkan foto laporan dan foto bukti penanganan
        $initialPhotos = $report->photos->where('type', 'laporan')->values();
        $proofPhotos = $report->photos->where('type', 'penanganan')->values();

        return Inertia::render('Reports/Show', [
            'report' => $report,
            'initialPhotos' => $initialPhotos,
            'proofPhotos' => $proofPhotos,
        ]);
    }

    /**
     * Cari nomor laporan cepat
     */
    public function search(Request $request)
    {
        $reportNo = trim($request->input('report_no', ''));
        if (empty($reportNo)) {
            return redirect()->back()->with('error', 'Silakan masukkan nomor laporan.');
        }

        $report = Report::where('report_no', 'like', "%{$reportNo}%")->first();
        if ($report) {
            return redirect()->route('reports.show', $report->report_no);
        }

        return redirect()->back()->with('error', "Laporan dengan nomor '{$reportNo}' tidak ditemukan.");
    }
}

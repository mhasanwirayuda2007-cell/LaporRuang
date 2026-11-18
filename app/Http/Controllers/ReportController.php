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
        $categories = Category::where('is_active', true)->get();
        $wilayahList = Wilayah::where('tingkat', 'kecamatan')->with('children')->get();

        $query = Report::with(['category', 'wilayah', 'photos']);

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

        $reports = $query->latest('reported_at')->limit(100)->get();

        // Summary stats
        $stats = [
            'total' => Report::count(),
            'diterima' => Report::where('status', Report::STATUS_DITERIMA)->count(),
            'proses' => Report::whereIn('status', [Report::STATUS_DIVERIFIKASI, Report::STATUS_DITINDAKLANJUTI])->count(),
            'selesai' => Report::where('status', Report::STATUS_SELESAI)->count(),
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

        return Inertia::render('Reports/Create', [
            'categories' => $categories,
            'wilayahList' => $wilayahList,
        ]);
    }

    /**
     * Simpan Laporan Warga Baru (US-01 / LPR-01..11)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:5'],
            'photos.*' => ['required', 'file', 'image', 'mimes:jpeg,png,webp,jpg', 'max:5120'], // max 5MB
            'category_id' => ['required', 'exists:categories,id'],
            'lat' => ['required', 'numeric', 'between:-11.0,6.5'],
            'lng' => ['required', 'numeric', 'between:95.0,141.0'],
            'address' => ['nullable', 'string', 'max:255'],
            'wilayah_id' => ['nullable', 'exists:wilayah,id'],
            'title' => ['nullable', 'string', 'max:150'],
            'description' => ['required', 'string', 'min:20', 'max:1000'],
            'reporter_name' => ['nullable', 'string', 'max:100'],
            'reporter_contact' => ['nullable', 'string', 'max:100'],
        ], [
            'photos.required' => 'Wajib mengunggah minimal 1 foto bukti masalah.',
            'photos.min' => 'Wajib mengunggah minimal 1 foto bukti masalah.',
            'photos.max' => 'Maksimal 5 foto per laporan.',
            'photos.*.max' => 'Ukuran setiap berkas foto maksimal 5 MB.',
            'category_id.required' => 'Pilih kategori masalah.',
            'lat.required' => 'Titik lokasi di peta wajib ditentukan.',
            'lng.required' => 'Titik lokasi di peta wajib ditentukan.',
            'description.required' => 'Keterangan masalah wajib diisi.',
            'description.min' => 'Keterangan masalah minimal 20 karakter.',
            'description.max' => 'Keterangan masalah maksimal 1.000 karakter.',
        ]);

        return DB::transaction(function () use ($request, $validated) {
            $cleanDescription = strip_tags($validated['description']);

            $report = Report::create([
                'category_id' => $validated['category_id'],
                'user_id' => auth()->id() ?? null,
                'title' => $validated['title'] ?? (mb_substr($cleanDescription, 0, 60) . '...'),
                'description' => $cleanDescription,
                'status' => Report::STATUS_DITERIMA,
                'lat' => $validated['lat'],
                'lng' => $validated['lng'],
                'address' => $validated['address'] ?? null,
                'wilayah_id' => $validated['wilayah_id'] ?? null,
                'reporter_name' => $validated['reporter_name'] ?? (auth()->check() ? auth()->user()->name : 'Anonim'),
                'reporter_contact' => $validated['reporter_contact'] ?? (auth()->check() ? auth()->user()->email : null),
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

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
use Inertia\Inertia;
use Inertia\Response;

class OfficerReportController extends Controller
{
    /**
     * Terapkan batas wilayah kerja petugas jika bukan Super Admin.
     */
    private function applyOfficerScope($query, $user): void
    {
        if (! $user->isSuperAdmin() && $user->wilayah_id) {
            $query->where(function ($q) use ($user) {
                $q->where('wilayah_id', $user->wilayah_id)
                  ->orWhereHas('wilayah', function ($sub) use ($user) {
                      $sub->where('parent_id', $user->wilayah_id);
                  });
            });
        }
    }

    /**
     * Pastikan petugas memiliki akses ke laporan pada wilayah kerjanya.
     */
    private function authorizeReportAccess($user, Report $report): void
    {
        if ($user->isSuperAdmin() || ! $user->wilayah_id) {
            return;
        }

        $report->loadMissing('wilayah');
        $inScope = $report->wilayah_id === $user->wilayah_id
            || ($report->wilayah && $report->wilayah->parent_id === $user->wilayah_id);

        if (! $inScope) {
            abort(403, 'Laporan ini berada di luar wilayah tugas Anda.');
        }
    }

    /**
     * T-04: Antrean Kerja Petugas (PET-01)
     */
    public function index(Request $request): Response
    {
        $user = auth()->user();

        $query = Report::with(['category', 'wilayah', 'photos'])
            ->withCount('duplicates');

        $this->applyOfficerScope($query, $user);

        // Filter status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter kategori
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Filter wilayah
        if ($request->filled('wilayah_id')) {
            $query->where('wilayah_id', $request->wilayah_id);
        }

        // Filter pencarian
        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($q) use ($search) {
                $q->where('report_no', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filter terlambat / overdue
        if ($request->boolean('overdue_only')) {
            $query->whereNotIn('status', [Report::STATUS_SELESAI, Report::STATUS_DITOLAK])
                  ->where('reported_at', '<', now()->subHours(24));
        }

        $mapReports = (clone $query)->latest('reported_at')->limit(100)->get();
        $reports = $query->latest('reported_at')->paginate(15)->withQueryString();

        // Hitung metrik antrean sesuai cakupan wilayah petugas
        $statsBase = Report::query();
        $this->applyOfficerScope($statsBase, $user);

        $totalCount = (clone $statsBase)->count();
        $selesaiCount = (clone $statsBase)->where('status', Report::STATUS_SELESAI)->count();
        $ditolakCount = (clone $statsBase)->where('status', Report::STATUS_DITOLAK)->count();
        $validCount = max(0, $totalCount - $ditolakCount);

        $queueStats = [
            'total' => $totalCount,
            'diterima' => (clone $statsBase)->where('status', Report::STATUS_DITERIMA)->count(),
            'diverifikasi' => (clone $statsBase)->where('status', Report::STATUS_DIVERIFIKASI)->count(),
            'ditindaklanjuti' => (clone $statsBase)->where('status', Report::STATUS_DITINDAKLANJUTI)->count(),
            'selesai' => $selesaiCount,
            'ditolak' => $ditolakCount,
            'terlambat' => (clone $statsBase)->whereNotIn('status', [Report::STATUS_SELESAI, Report::STATUS_DITOLAK])
                                ->where('reported_at', '<', now()->subHours(24))->count(),
            'completion_rate' => $validCount > 0 ? round(($selesaiCount / $validCount) * 100) : 0,
        ];

        return Inertia::render('Officer/Dashboard', [
            'reports' => $reports,
            'mapReports' => $mapReports,
            'categories' => Category::where('is_active', true)->get(),
            'wilayahList' => Wilayah::all(),
            'filters' => $request->only(['status', 'category_id', 'wilayah_id', 'q', 'overdue_only']),
            'queueStats' => $queueStats,
        ]);
    }

    /**
     * Detail Laporan untuk Petugas
     */
    public function show(Report $report): Response
    {
        $this->authorizeReportAccess(auth()->user(), $report);

        $report->load([
            'category',
            'wilayah',
            'photos',
            'statusLogs.actor',
            'parentReport',
            'duplicates',
        ]);

        return Inertia::render('Officer/Show', [
            'report' => $report,
            'categories' => Category::where('is_active', true)->get(),
            'wilayahList' => Wilayah::all(),
        ]);
    }

    /**
     * Pembaruan Status Laporan (PET-02 & PET-03 & PET-05)
     */
    public function updateStatus(Request $request, Report $report)
    {
        $this->authorizeReportAccess(auth()->user(), $report);

        $validated = $request->validate([
            'status' => ['required', 'in:diterima,diverifikasi,ditindaklanjuti,selesai,ditolak'],
            'note' => ['required', 'string', 'min:5', 'max:500'],
            'rejection_reason' => ['required_if:status,ditolak', 'nullable', 'string', 'min:10', 'max:500'],
            'proof_photos' => ['required_if:status,selesai', 'nullable', 'array', 'min:1', 'max:5'],
            'proof_photos.*' => ['file', 'image', 'mimes:jpeg,png,webp,jpg', 'max:5120'],
        ], [
            'status.required' => 'Status baru wajib dipilih.',
            'note.required' => 'Catatan petugas wajib diisi untuk rekam audit.',
            'rejection_reason.required_if' => 'Alasan penolakan wajib diisi bila status Ditolak.',
            'proof_photos.required_if' => 'Minimal 1 foto bukti penanganan wajib diunggah untuk status Selesai.',
        ]);

        return DB::transaction(function () use ($request, $report, $validated) {
            $fromStatus = $report->status;
            $toStatus = $validated['status'];

            $updateData = [
                'status' => $toStatus,
            ];

            if ($toStatus === Report::STATUS_DIVERIFIKASI && empty($report->verified_at)) {
                $updateData['verified_at'] = now();
            } elseif ($toStatus === Report::STATUS_DITINDAKLANJUTI && empty($report->handled_at)) {
                $updateData['handled_at'] = now();
            } elseif ($toStatus === Report::STATUS_SELESAI) {
                $updateData['completed_at'] = now();
            } elseif ($toStatus === Report::STATUS_DITOLAK) {
                $updateData['rejection_reason'] = $validated['rejection_reason'] ?? $validated['note'];
            }

            $report->update($updateData);

            // Simpan foto bukti penanganan jika status selesai
            if ($toStatus === Report::STATUS_SELESAI && $request->hasFile('proof_photos')) {
                foreach ($request->file('proof_photos') as $file) {
                    $path = $file->store('reports/proofs', 'public');
                    ReportPhoto::create([
                        'report_id' => $report->id,
                        'type' => 'penanganan',
                        'path' => $path,
                        'caption' => 'Bukti penanganan oleh petugas',
                        'uploaded_by' => auth()->id(),
                    ]);
                }
            }

            // Append status log
            ReportStatusLog::create([
                'report_id' => $report->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'actor_id' => auth()->id(),
                'note' => $validated['note'],
                'created_at' => now(),
            ]);

            // Audit log
            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'update_status',
                'entity' => 'Report',
                'entity_id' => $report->id,
                'payload' => [
                    'report_no' => $report->report_no,
                    'from_status' => $fromStatus,
                    'to_status' => $toStatus,
                    'note' => $validated['note'],
                ],
            ]);

            return redirect()->back()->with('success', "Status laporan {$report->report_no} berhasil diperbarui menjadi {$toStatus}.");
        });
    }

    /**
     * Tandai Duplikat (PET-06)
     */
    public function markDuplicate(Request $request, Report $report)
    {
        $this->authorizeReportAccess(auth()->user(), $report);

        $validated = $request->validate([
            'parent_report_no' => ['required', 'exists:reports,report_no'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $parent = Report::where('report_no', $validated['parent_report_no'])->firstOrFail();

        if ($parent->id === $report->id) {
            return redirect()->back()->withErrors(['parent_report_no' => 'Laporan tidak bisa menjadi duplikat dirinya sendiri.']);
        }

        DB::transaction(function () use ($report, $parent, $validated) {
            $fromStatus = $report->status;
            $report->update([
                'is_duplicate' => true,
                'parent_report_id' => $parent->id,
                'status' => Report::STATUS_DITOLAK,
                'rejection_reason' => "Ditandai sebagai duplikat dari laporan induk #{$parent->report_no}.",
            ]);

            ReportStatusLog::create([
                'report_id' => $report->id,
                'from_status' => $fromStatus,
                'to_status' => Report::STATUS_DITOLAK,
                'actor_id' => auth()->id(),
                'note' => "Ditandai sebagai duplikat dari laporan #{$parent->report_no}. " . ($validated['note'] ?? ''),
                'created_at' => now(),
            ]);

            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'mark_duplicate',
                'entity' => 'Report',
                'entity_id' => $report->id,
                'payload' => [
                    'parent_report_id' => $parent->id,
                    'parent_report_no' => $parent->report_no,
                ],
            ]);
        });

        return redirect()->back()->with('success', "Laporan ditandai sebagai duplikat dari #{$parent->report_no}.");
    }

    /**
     * Hapus Laporan yang Sudah Ditindaklanjuti atau Selesai
     */
    public function destroy(Report $report)
    {
        $this->authorizeReportAccess(auth()->user(), $report);

        if (! in_array($report->status, [Report::STATUS_SELESAI, Report::STATUS_DITINDAKLANJUTI], true)) {
            return redirect()->back()->with('error', 'Laporan hanya dapat dihapus apabila berstatus Ditindaklanjuti atau Selesai.');
        }

        $reportNo = $report->report_no;

        DB::transaction(function () use ($report) {
            $report->loadMissing('photos');

            foreach ($report->photos as $photo) {
                $path = $photo->path;
                if ($path && ! str_starts_with($path, '/') && ! str_starts_with($path, 'http://') && ! str_starts_with($path, 'https://')) {
                    Storage::disk('public')->delete($path);
                }
            }

            // Lepas referensi laporan duplikat jika ada yang merujuk ke laporan ini
            Report::where('parent_report_id', $report->id)->update(['parent_report_id' => null]);

            $report->photos()->delete();
            $report->statusLogs()->delete();

            AuditLog::create([
                'actor_id' => auth()->id(),
                'action' => 'delete_report',
                'entity' => 'Report',
                'entity_id' => $report->id,
                'payload' => [
                    'report_no' => $report->report_no,
                    'title' => $report->title,
                    'status' => $report->status,
                ],
                'created_at' => now(),
            ]);

            $report->delete();
        });

        return redirect()->route('dashboard')->with('success', "Laporan {$reportNo} berhasil dihapus.");
    }
}

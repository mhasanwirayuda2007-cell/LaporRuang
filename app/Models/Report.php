<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Report extends Model
{
    use HasFactory;

    public const STATUS_DITERIMA = 'diterima';
    public const STATUS_DIVERIFIKASI = 'diverifikasi';
    public const STATUS_DITINDAKLANJUTI = 'ditindaklanjuti';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DITOLAK = 'ditolak';

    protected $fillable = [
        'report_no',
        'category_id',
        'user_id',
        'title',
        'description',
        'status',
        'lat',
        'lng',
        'address',
        'wilayah_id',
        'reporter_name',
        'reporter_contact',
        'rejection_reason',
        'is_duplicate',
        'parent_report_id',
        'reported_at',
        'verified_at',
        'handled_at',
        'completed_at',
    ];

    protected $casts = [
        'lat' => 'float',
        'lng' => 'float',
        'is_duplicate' => 'boolean',
        'reported_at' => 'datetime',
        'verified_at' => 'datetime',
        'handled_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    protected $appends = [
        'is_overdue',
    ];

    protected static function booted(): void
    {
        static::creating(function (Report $report) {
            if (empty($report->report_no)) {
                $report->report_no = self::generateReportNo();
            }
            if (empty($report->reported_at)) {
                $report->reported_at = now();
            }
            if (empty($report->status)) {
                $report->status = self::STATUS_DITERIMA;
            }
        });
    }

    public static function generateReportNo(): string
    {
        $year = date('Y');
        $prefix = "LPR-{$year}-";

        return DB::transaction(function () use ($prefix, $year) {
            $lastReport = self::where('report_no', 'like', "{$prefix}%")
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            $nextSequence = 1;
            if ($lastReport && preg_match('/-(\d+)$/', $lastReport->report_no, $matches)) {
                $nextSequence = ((int) $matches[1]) + 1;
            }

            return sprintf('LPR-%s-%06d', $year, $nextSequence);
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ReportPhoto::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(ReportStatusLog::class)->orderBy('created_at', 'asc');
    }

    public function parentReport(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'parent_report_id');
    }

    public function duplicates(): HasMany
    {
        return $this->hasMany(Report::class, 'parent_report_id');
    }

    public function getIsOverdueAttribute(): bool
    {
        if (in_array($this->status, [self::STATUS_SELESAI, self::STATUS_DITOLAK])) {
            return false;
        }

        $slaHours = $this->category?->sla_hours ?? 24;
        $reportedAt = $this->reported_at ?? $this->created_at;

        return Carbon::parse($reportedAt)->addHours($slaHours)->isPast();
    }
}

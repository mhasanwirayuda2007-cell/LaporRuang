<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wilayah extends Model
{
    use HasFactory;

    protected $table = 'wilayah';

    protected $fillable = [
        'nama',
        'tingkat',
        'parent_id',
        'geom',
    ];

    protected $casts = [
        'geom' => 'array',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Wilayah::class, 'parent_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'wilayah_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'wilayah_id');
    }
}

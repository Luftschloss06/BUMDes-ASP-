<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnitTemplate extends Model
{
    use HasFactory;

    protected $table = 'unit_template';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'unit_usaha_id',
        'template_id',
        'diaktifkan_oleh',
        'tgl_aktif',
    ];

    protected $casts = [
        'tgl_aktif' => 'date',
    ];

    public function unitUsaha(): BelongsTo
    {
        return $this->belongsTo(UnitUsaha::class, 'unit_usaha_id', 'unit_usaha_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(TemplateLayanan::class, 'template_id', 'template_id');
    }

    public function diaktifkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diaktifkan_oleh', 'pengguna_id');
    }
}

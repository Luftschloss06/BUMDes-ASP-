<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TemplateLayanan extends Model
{
    use HasFactory;

    protected $table = 'template_layanan';

    protected $primaryKey = 'template_id';

    public $timestamps = false;

    protected $fillable = [
        'kode_template',
        'nama_template',
        'deskripsi',
        'status',
    ];

    public function unitUsahas(): BelongsToMany
    {
        return $this->belongsToMany(UnitUsaha::class, 'unit_template', 'template_id', 'unit_usaha_id')
            ->withPivot(['diaktifkan_oleh', 'tgl_aktif']);
    }
}

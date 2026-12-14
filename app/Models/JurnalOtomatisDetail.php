<?php

namespace App\Models;

use App\Models\Concerns\TenantScoped;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JurnalOtomatisDetail extends Model
{
    use HasFactory, TenantScoped;

    protected $table = 'jurnal_otomatis_details';

    protected $fillable = [
        'jurnal_otomatis_id',
        'line_order',
        'account_code',
        'account_name',
        'account_sub_info',
        'classification',
        'debit',
        'credit',
    ];

    protected $casts = [
        'line_order' => 'integer',
        'debit' => 'integer',
        'credit' => 'integer',
    ];

    public function jurnal(): BelongsTo
    {
        return $this->belongsTo(JurnalOtomatis::class, 'jurnal_otomatis_id');
    }
}

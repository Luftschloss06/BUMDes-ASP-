<?php

namespace App\Models;

use App\Models\Concerns\TenantScoped;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class JurnalOtomatis extends Model
{
    use HasFactory, TenantScoped;

    protected $table = 'jurnal_otomatis';

    protected $fillable = [
        'bumdes_code',
        'journal_number',
        'journal_date',
        'journal_time',
        'period_code',
        'source_transaction_number',
        'unit_usaha',
        'description',
        'sub_description',
        'entry_type',
        'reversed_journal_number',
        'total_debit',
        'total_credit',
        'status',
        'posting_engine',
        'audit_hash',
        'audit_note',
        'sort_order',
    ];

    protected $casts = [
        'journal_date' => 'date',
        'total_debit' => 'integer',
        'total_credit' => 'integer',
        'sort_order' => 'integer',
    ];

    public function details(): HasMany
    {
        return $this->hasMany(JurnalOtomatisDetail::class, 'jurnal_otomatis_id')
            ->orderBy('line_order');
    }

    public function scopeForTenant(Builder $query, string $bumdesCode = 'TMS-5301-PROV'): Builder
    {
        return $query->where('bumdes_code', $bumdesCode);
    }

    public function getIsBalancedAttribute(): bool
    {
        return $this->total_debit === $this->total_credit && $this->total_debit > 0;
    }

    public function getDifferenceAmountAttribute(): int
    {
        return abs($this->total_debit - $this->total_credit);
    }

    public function getShortAuditHashAttribute(): string
    {
        $hash = (string) $this->audit_hash;
        if (strlen($hash) <= 12) {
            return $hash;
        }

        return substr($hash, 0, 6) . '...' . substr($hash, -4);
    }

    public function getFormattedDateAttribute(): string
    {
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $date = $this->journal_date;
        if (!$date) {
            return '-';
        }

        return $date->format('d') . ' ' . ($months[(int) $date->format('n')] ?? $date->format('M')) . ' ' . $date->format('Y');
    }

    /**
     * Mesin Posting Jurnal Otomatis (Double-Entry SAK-ETAP).
     * Dapat dipanggil oleh modul Transaksi Keuangan / Kasir Loket saat transaksi divalidasi.
     *
     * @param array<string, mixed> $header
     * @param array<int, array<string, mixed>> $lines
     */
    public static function recordFromTransaction(array $header, array $lines): self
    {
        $totalDebit = collect($lines)->sum(fn ($l) => (int) ($l['debit'] ?? 0));
        $totalCredit = collect($lines)->sum(fn ($l) => (int) ($l['credit'] ?? 0));

        if ($totalDebit <= 0 || $totalDebit !== $totalCredit) {
            throw new InvalidArgumentException('Jurnal otomatis ditolak: Total Debit dan Kredit harus seimbang (> 0).');
        }

        return DB::transaction(function () use ($header, $lines, $totalDebit, $totalCredit) {
            $payloadToHash = json_encode([
                'journal_number' => $header['journal_number'],
                'source_transaction_number' => $header['source_transaction_number'],
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'lines' => $lines,
            ]);

            $journal = self::create([
                'bumdes_code' => $header['bumdes_code'] ?? 'TMS-5301-PROV',
                'journal_number' => $header['journal_number'],
                'journal_date' => $header['journal_date'],
                'journal_time' => $header['journal_time'] ?? now()->format('H:i:s'),
                'period_code' => $header['period_code'] ?? substr((string) $header['journal_date'], 0, 7),
                'source_transaction_number' => $header['source_transaction_number'],
                'unit_usaha' => $header['unit_usaha'],
                'description' => $header['description'],
                'sub_description' => $header['sub_description'] ?? null,
                'entry_type' => $header['entry_type'] ?? 'AUTO',
                'reversed_journal_number' => $header['reversed_journal_number'] ?? null,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'status' => $header['status'] ?? 'BALANCED',
                'posting_engine' => $header['posting_engine'] ?? 'Auto-Post v2.1 (Instant)',
                'audit_hash' => hash('sha256', (string) $payloadToHash),
                'audit_note' => $header['audit_note'] ?? null,
                'sort_order' => $header['sort_order'] ?? 100,
            ]);

            foreach ($lines as $idx => $line) {
                $journal->details()->create([
                    'line_order' => $idx + 1,
                    'account_code' => $line['account_code'],
                    'account_name' => $line['account_name'],
                    'account_sub_info' => $line['account_sub_info'] ?? null,
                    'classification' => $line['classification'] ?? 'Akun Umum',
                    'debit' => (int) ($line['debit'] ?? 0),
                    'credit' => (int) ($line['credit'] ?? 0),
                ]);
            }

            return $journal->load('details');
        });
    }
}

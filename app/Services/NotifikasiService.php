<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\TagihanLayanan;
use App\Models\User;
use App\Support\Tenant;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Notifikasi operasional untuk dropdown lonceng di topbar.
 *
 * Sumber data diambil langsung dari database (bukan data statis):
 * - tagihan yang sudah melewati jatuh tempo dan belum dibayar;
 * - koreksi/pembatalan transaksi terbaru dari audit log.
 *
 * Status baca disimpan pada kolom `pengguna.notifikasi_dibaca_at`, sehingga
 * tetap tersimpan setelah redeploy Railway.
 */
class NotifikasiService
{
    /**
     * @return list<array{key:string,icon:string,tone:string,title:string,description:string,time:string,timestamp:Carbon,url:string}>
     */
    public function items(User $user, int $limit = 8): array
    {
        $kode = $user->bumdes_id ? Tenant::code() : 'PLATFORM';
        $items = [];

        if ($user->bumdes_id) {
            $bills = TagihanLayanan::query()
                ->where('bumdes_code', $kode)
                ->whereNull('paid_at')
                ->whereDate('jatuh_tempo', '<', now()->toDateString())
                ->with('pelanggan')
                ->orderBy('jatuh_tempo')
                ->limit(5)
                ->get();

            foreach ($bills as $bill) {
                $timestamp = Carbon::parse($bill->created_at ?? $bill->jatuh_tempo);

                $items[] = [
                    'key' => 'tagihan-' . $bill->id,
                    'icon' => 'receipt_long',
                    'tone' => 'error',
                    'title' => 'Tagihan menunggak ' . $bill->nomor_invoice,
                    'description' => trim(
                        ($bill->pelanggan?->nama_pelanggan ?? 'Pelanggan')
                        . ' • Rp ' . number_format((float) $bill->total, 0, ',', '.')
                        . ' • jatuh tempo ' . optional($bill->jatuh_tempo)->translatedFormat('d M Y')
                    ),
                    'time' => $timestamp->locale('id')->diffForHumans(),
                    'timestamp' => $timestamp,
                    'url' => $this->tagihanUrl($user),
                ];
            }
        }

        $logs = AuditLog::query()
            ->where('bumdes_code', $kode)
            ->whereIn('action_category', ['updated', 'void'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        foreach ($logs as $log) {
            $timestamp = Carbon::parse($log->created_at);

            $items[] = [
                'key' => 'audit-' . $log->id,
                'icon' => $log->action_category === 'void' ? 'cancel' : 'edit_note',
                'tone' => $log->action_category === 'void' ? 'error' : 'tertiary',
                'title' => (string) $log->action_label,
                'description' => trim(($log->actor_name ?? 'Sistem') . ' • ' . ($log->object_ref ?? '')),
                'time' => $timestamp->locale('id')->diffForHumans(),
                'timestamp' => $timestamp,
                'url' => $this->auditUrl($user, (string) $log->log_code),
            ];
        }

        usort($items, fn (array $a, array $b): int => $b['timestamp']->timestamp <=> $a['timestamp']->timestamp);

        return array_slice($items, 0, $limit);
    }

    /**
     * Jumlah notifikasi yang lebih baru dari waktu baca terakhir.
     *
     * @param  list<array{timestamp:Carbon}>|null  $items
     */
    public function unreadCount(User $user, ?array $items = null): int
    {
        $items ??= $this->items($user);

        if (! $user->notifikasi_dibaca_at) {
            return count($items);
        }

        $readAt = Carbon::parse($user->notifikasi_dibaca_at);

        return count(array_filter($items, fn (array $item): bool => $item['timestamp']->gt($readAt)));
    }

    public function tandaiDibaca(User $user): void
    {
        $now = now();

        DB::table('pengguna')
            ->where('pengguna_id', $user->getKey())
            ->update(['notifikasi_dibaca_at' => $now]);

        $user->setAttribute('notifikasi_dibaca_at', $now);
    }

    private function tagihanUrl(User $user): string
    {
        return in_array($user->role, ['pengelola', 'direktur'], true)
            ? route('daftar-tunggakan')
            : route('transaksi-keuangan.index');
    }

    private function auditUrl(User $user, string $logCode): string
    {
        return in_array($user->role, ['pengelola', 'admin', 'direktur'], true)
            ? route('audit-log.index', ['search' => $logCode])
            : route('transaksi-keuangan.index');
    }
}

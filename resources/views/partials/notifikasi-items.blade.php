@forelse($notifikasiItems as $item)
    @php
        $toneClass = match ($item['tone']) {
            'error' => 'bg-error-container text-error',
            'tertiary' => 'bg-tertiary-container text-on-tertiary-container',
            default => 'bg-surface-container-high text-primary',
        };
    @endphp
    <a href="{{ $item['url'] }}" class="flex items-start gap-3 px-4 py-3 border-b border-surface-container last:border-b-0 hover:bg-surface-container transition-colors">
        <span class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 {{ $toneClass }}">
            <span class="material-symbols-outlined text-[19px]">{{ $item['icon'] }}</span>
        </span>
        <span class="min-w-0 flex-1 flex flex-col">
            <span class="font-body-semibold text-body-semibold text-on-surface leading-tight">{{ $item['title'] }}</span>
            <span class="font-caption text-caption text-on-surface-variant mt-0.5 line-clamp-2">{{ $item['description'] }}</span>
            <span class="font-caption text-caption text-outline mt-1">{{ $item['time'] }}</span>
        </span>
    </a>
@empty
    <div class="px-4 py-10 flex flex-col items-center justify-center text-center text-on-surface-variant">
        <span class="material-symbols-outlined text-[34px] text-outline mb-2">notifications_off</span>
        <span class="font-body-semibold text-body-semibold text-on-surface">Belum ada notifikasi</span>
        <span class="font-caption text-caption text-outline mt-1">Tagihan menunggak dan koreksi transaksi akan muncul di sini.</span>
    </div>
@endforelse

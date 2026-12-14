@props(['name', 'filled' => false])
@php
    $map = [
        'droplet' => 'water_drop',
        'layout-grid' => 'grid_view',
        'grid-dots' => 'app_registration',
        'store' => 'storefront',
        'wallet' => 'account_balance_wallet',
        'file-text' => 'receipt_long',
        'user-cog' => 'manage_accounts',
        'users' => 'group',
        'user-plus' => 'person_add',
        'user-x' => 'person_off',
        'user-circle' => 'person',
        'circle-check' => 'check_circle',
        'shield' => 'shield',
        'shield-check' => 'verified_user',
        'search' => 'search',
        'download' => 'download',
        'printer' => 'print',
        'log-out' => 'logout',
        'building' => 'corporate_fare',
        'landmark' => 'account_balance',
        'home' => 'water_damage',
        'eye' => 'visibility',
        'lock' => 'lock_open',
        'check-check' => 'done_all',
        'chevron-down' => 'expand_more',
        'x' => 'close',
    ];
    $symbol = $map[$name] ?? $name;
@endphp
<span {{ $attributes->merge(['class' => 'material-symbols-outlined' . ($filled ? ' material-symbols-filled' : '')]) }}>{{ $symbol }}</span>

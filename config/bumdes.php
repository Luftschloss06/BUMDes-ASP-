<?php
// Peta peran dan layar Figma "BUMDes Desa Ibru"
return [
    'roles' => [
        'admin'     => ['label'=>'Admin',     'home'=>'bumdes.create',       'goal'=>'Registrasi BUMDes',           'desc'=>'Daftarkan BUMDes baru'],
        'pengelola' => ['label'=>'Pengelola', 'home'=>'dashboard.pengelola', 'goal'=>'Dashboard Operasional Unit', 'desc'=>'Pencatatan kas harian & inventaris'],
        'direktur'  => ['label'=>'Direktur',  'home'=>'dashboard.direktur',  'goal'=>'Dashboard Direktur BUMDes',   'desc'=>'Ringkasan kinerja & laporan'],
        'pemdes'    => ['label'=>'Pemdes',    'home'=>'dashboard.pemdes',    'goal'=>'Dashboard Pemerintah Desa',   'desc'=>'Pemantauan keuangan desa'],
    ],
];

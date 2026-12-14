<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Kop Surat Resmi - {{ $profil->nama_bumdes }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page { size: A4; margin: 20mm; }
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; }
            .sheet { box-shadow: none !important; margin: 0 !important; width: 100% !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 font-['Inter'] antialiased py-8">
    <div class="max-w-[210mm] mx-auto mb-4 px-4 flex items-center justify-between no-print">
        <a href="{{ route('profil-bumdes.index') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-white text-slate-700 text-sm font-semibold shadow-sm hover:bg-slate-50">
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            Kembali ke Profil BUMDes
        </a>
        <button onclick="window.print()"
                class="inline-flex items-center gap-2 px-5 py-2 rounded-lg bg-[#1e3527] text-white text-sm font-semibold shadow-sm hover:bg-[#344c3d]">
            <span class="material-symbols-outlined text-[18px]">print</span>
            Cetak / Simpan PDF
        </button>
    </div>

    <div class="sheet max-w-[210mm] min-h-[297mm] mx-auto bg-white p-12 shadow-md">
        {{-- Kop Surat Resmi --}}
        <div class="flex items-center gap-5">
            <div class="w-20 h-20 rounded-xl border border-slate-200 flex items-center justify-center p-2 shrink-0">
                <img src="{{ $profil->logo_url }}" alt="Logo {{ $profil->nama_bumdes }}" class="w-16 h-16 object-contain"/>
            </div>
            <div class="flex-1 text-center leading-snug">
                <p class="text-xs font-medium tracking-widest uppercase text-slate-700">
                    PEMERINTAH {{ strtoupper($profil->kabupaten) }}
                </p>
                <p class="text-sm font-semibold uppercase text-slate-800">
                    {{ strtoupper($profil->kecamatan) }} - {{ strtoupper($profil->nama_desa) }}
                </p>
                <h1 class="font-['Plus_Jakarta_Sans'] text-lg font-bold text-[#1e3527] tracking-tight mt-0.5">
                    BADAN USAHA MILIK DESA "{{ strtoupper(preg_replace('/^BUMDes\s+/i', '', $profil->nama_bumdes)) }}"
                </h1>
                <p class="text-xs text-slate-600 mt-1">
                    {{ $profil->alamat }} &bull; Telp: {{ $profil->kontak }} &bull; Email: {{ $profil->email }}
                </p>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    {{ $profil->nomor_perdes }} &bull; Badan Hukum: {{ $profil->nomor_ahu }} &bull; NIB: {{ $profil->nib }}
                </p>
            </div>
        </div>

        {{-- Garis Ganda Standar Tata Naskah Dinas --}}
        <div class="mt-4 mb-6 space-y-[3px]">
            <div class="w-full h-[3px] bg-[#1e3527]"></div>
            <div class="w-full h-[1px] bg-slate-500"></div>
        </div>

        {{-- Contoh Kerangka Surat Resmi --}}
        <div class="flex justify-between text-xs text-slate-700 mb-8">
            <div>
                <p>Nomor : 014/TMS-SKM/LAP/{{ now()->format('Y') }}</p>
                <p>Lampiran : -</p>
                <p>Perihal : <strong>Template Kop Surat Resmi BUMDes</strong></p>
            </div>
            <div>
                <p>{{ str_replace('Desa ', '', $profil->nama_desa) }}, {{ now()->translatedFormat('d F Y') }}</p>
            </div>
        </div>

        <div class="text-sm text-slate-700 leading-relaxed space-y-4">
            <p>Kepada Yth.<br/><strong>Kepala {{ $profil->nama_desa }} / Mitra Kerja</strong><br/>di Tempat</p>
            <p>Dengan hormat,</p>
            <p>
                Dokumen ini merupakan template kepala naskah dinas resmi (Kop Surat) milik
                <strong>{{ $profil->nama_bumdes }}</strong> yang terdaftar dengan Nomor Induk Berusaha
                <strong>{{ $profil->nib }}</strong> dan Sertifikat Badan Hukum <strong>{{ $profil->nomor_ahu }}</strong>.
            </p>
            <p>Demikian template kop surat resmi ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
        </div>

        <div class="mt-16 flex justify-end">
            <div class="text-center text-sm text-slate-800 w-64">
                <p>Direktur Utama,</p>
                <p class="font-semibold">{{ $profil->nama_bumdes }}</p>
                <div class="h-20"></div>
                <p class="font-bold underline">{{ $profil->direktur_utama }}</p>
            </div>
        </div>
    </div>
</body>
</html>

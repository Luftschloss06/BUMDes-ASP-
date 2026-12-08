<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi BUMDes {{ $kodeBumdes }}</title>
</head>
<body style="margin:0; padding:0; background-color:#f3f6f3; font-family:Arial, Helvetica, sans-serif; color:#1f2d22;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f3f6f3; padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:620px; background-color:#ffffff; border:1px solid #d9e4da; border-radius:12px; overflow:hidden;">
                    <tr>
                        <td style="background-color:#1f4d2b; padding:20px 28px;">
                            <h1 style="margin:0; font-size:20px; line-height:1.4; color:#ffffff;">
                                Registrasi BUMDes Berhasil
                            </h1>
                            <p style="margin:6px 0 0; font-size:13px; color:#d7e7da;">
                                {{ $kodeBumdes }} &middot; {{ $namaBumdes }}
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 16px; font-size:14px; line-height:1.6;">
                                BUMDes <strong>{{ $namaBumdes }}</strong> di {{ $desa }} telah berhasil
                                didaftarkan pada platform. Tiga akun pengguna dan daftar akun standar
                                sudah disiapkan sehingga BUMDes dapat langsung digunakan.
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; margin:0 0 20px;">
                                <tr>
                                    <td style="padding:8px 0; font-size:13px; color:#5b6b5e; width:140px;">Kode BUMDes</td>
                                    <td style="padding:8px 0; font-size:13px; font-weight:bold;">{{ $kodeBumdes }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0; font-size:13px; color:#5b6b5e;">Nama BUMDes</td>
                                    <td style="padding:8px 0; font-size:13px;">{{ $namaBumdes }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0; font-size:13px; color:#5b6b5e;">Desa</td>
                                    <td style="padding:8px 0; font-size:13px;">{{ $desa }}</td>
                                </tr>
                            </table>

                            <p style="margin:0 0 8px; font-size:13px; font-weight:bold; color:#1f4d2b;">
                                Akun yang dibuat
                            </p>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; margin:0 0 20px; border:1px solid #d9e4da;">
                                <tr style="background-color:#eef5ef;">
                                    <th align="left" style="padding:10px 12px; font-size:12px; color:#3f5a45; border-bottom:1px solid #d9e4da;">Peran</th>
                                    <th align="left" style="padding:10px 12px; font-size:12px; color:#3f5a45; border-bottom:1px solid #d9e4da;">Nama</th>
                                    <th align="left" style="padding:10px 12px; font-size:12px; color:#3f5a45; border-bottom:1px solid #d9e4da;">Username</th>
                                </tr>
                                @foreach ($accounts as $akun)
                                    <tr>
                                        <td style="padding:10px 12px; font-size:12px; border-bottom:1px solid #edf2ed;">{{ $akun['label'] }}</td>
                                        <td style="padding:10px 12px; font-size:12px; border-bottom:1px solid #edf2ed;">{{ $akun['nama'] }}</td>
                                        <td style="padding:10px 12px; font-size:12px; font-family:Consolas, monospace; border-bottom:1px solid #edf2ed;">{{ $akun['username'] }}</td>
                                    </tr>
                                @endforeach
                            </table>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#fff8e6; border:1px solid #f0d58c; border-radius:8px; margin:0 0 20px;">
                                <tr>
                                    <td style="padding:14px 16px; font-size:13px; line-height:1.6;">
                                        <strong>Password awal:</strong>
                                        <span style="font-family:Consolas, monospace; font-size:14px;">{{ $password }}</span>
                                        <br>
                                        Gunakan password ini untuk login pertama, lalu segera ganti password
                                        melalui menu profil/administrasi akun.
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 8px; font-size:13px; line-height:1.6;">
                                Silakan masuk melalui tautan berikut:
                            </p>
                            <p style="margin:0 0 20px;">
                                <a href="{{ $loginUrl }}" style="display:inline-block; background-color:#1f4d2b; color:#ffffff; text-decoration:none; padding:10px 18px; border-radius:8px; font-size:13px; font-weight:bold;">
                                    Masuk ke Aplikasi
                                </a>
                            </p>
                            <p style="margin:0; font-size:12px; color:#6b7d6f; line-height:1.6;">
                                Jika tombol tidak dapat diklik, salin tautan ini ke browser:<br>
                                <span style="font-family:Consolas, monospace;">{{ $loginUrl }}</span>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#f7faf7; padding:14px 28px; border-top:1px solid #e4ece5;">
                            <p style="margin:0; font-size:11px; color:#829286; line-height:1.5;">
                                Email ini dikirim otomatis oleh sistem informasi BUMDes. Jangan membagikan
                                kredensial kepada pihak yang tidak berwenang.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

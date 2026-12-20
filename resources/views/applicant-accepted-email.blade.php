<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Informasi Akun Presensi V2</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;color:#0f172a;font-family:Arial,Helvetica,sans-serif;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">
        Selamat bergabung di {{ $companyName }}. Akun Presensi V2 Anda sudah siap digunakan.
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
           style="width:100%;background-color:#f1f5f9;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                       style="width:100%;max-width:680px;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:18px;overflow:hidden;">
                    <tr>
                        <td style="padding:36px 40px;background-color:#2563eb;color:#ffffff;">
                            <div style="margin-bottom:18px;font-size:12px;font-weight:700;letter-spacing:2px;text-transform:uppercase;opacity:0.85;">
                                Presensi V2
                            </div>
                            <h1 style="margin:0;font-size:28px;line-height:1.3;font-weight:700;color:#ffffff;">
                                Selamat Bergabung di {{ $companyName }}!
                            </h1>
                            <p style="margin:10px 0 0;font-size:15px;line-height:1.6;color:#dbeafe;">
                                Informasi akun untuk akses pertama ke sistem Presensi V2.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:36px 40px;">
                            <p style="margin:0 0 18px;font-size:16px;line-height:1.7;color:#0f172a;">
                                Yth. <strong>{{ $user->name }}</strong>,
                            </p>

                            <p style="margin:0 0 22px;font-size:15px;line-height:1.75;color:#334155;">
                                Selamat bergabung di <strong>{{ $companyName }}</strong>!
                            </p>

                            <p style="margin:0 0 18px;font-size:15px;line-height:1.75;color:#334155;">
                                Dengan senang hati kami informasikan bahwa Anda telah resmi diterima
                                sebagai bagian dari tim <strong>{{ $companyName }}</strong>.
                            </p>

                            <p style="margin:0 0 28px;font-size:15px;line-height:1.75;color:#334155;">
                                Sebagai bagian dari proses administrasi dan persiapan kerja, kami telah
                                menyediakan akun untuk mengakses sistem <strong>Presensi V2</strong>.
                                Berikut adalah informasi akun yang dapat Anda gunakan untuk login pertama kali.
                            </p>

                            <h2 style="margin:0 0 12px;font-size:17px;line-height:1.4;font-weight:700;color:#0f172a;">
                                Informasi Akun
                            </h2>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                                   style="width:100%;margin:0 0 28px;border:1px solid #cbd5e1;border-collapse:separate;border-spacing:0;border-radius:12px;overflow:hidden;">
                                <tr>
                                    <th align="left" style="width:34%;padding:13px 16px;background-color:#f8fafc;border-bottom:1px solid #e2e8f0;font-size:13px;line-height:1.5;font-weight:700;color:#475569;">
                                        Keterangan
                                    </th>
                                    <th align="left" style="padding:13px 16px;background-color:#f8fafc;border-bottom:1px solid #e2e8f0;font-size:13px;line-height:1.5;font-weight:700;color:#475569;">
                                        Informasi
                                    </th>
                                </tr>
                                <tr>
                                    <td style="padding:14px 16px;border-bottom:1px solid #e2e8f0;font-size:14px;line-height:1.5;color:#475569;">
                                        Email
                                    </td>
                                    <td style="padding:14px 16px;border-bottom:1px solid #e2e8f0;font-size:14px;line-height:1.5;color:#0f172a;word-break:break-word;">
                                        <a href="mailto:{{ $user->email }}" style="color:#1d4ed8;text-decoration:underline;">{{ $user->email }}</a>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:14px 16px;border-bottom:1px solid #e2e8f0;font-size:14px;line-height:1.5;color:#475569;">
                                        NIP
                                    </td>
                                    <td style="padding:14px 16px;border-bottom:1px solid #e2e8f0;font-size:14px;line-height:1.5;font-weight:700;color:#0f172a;">
                                        {{ $user->nip }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:14px 16px;font-size:14px;line-height:1.5;color:#475569;">
                                        Password sementara
                                    </td>
                                    <td style="padding:14px 16px;font-size:14px;line-height:1.5;color:#0f172a;">
                                        <span style="display:inline-block;padding:4px 9px;background-color:#eff6ff;border:1px solid #bfdbfe;border-radius:7px;font-family:Consolas,Monaco,monospace;font-size:14px;font-weight:700;color:#1d4ed8;word-break:break-all;">{{ $temporaryPassword }}</span>
                                    </td>
                                </tr>
                            </table>

                            <h2 style="margin:0 0 12px;font-size:17px;line-height:1.4;font-weight:700;color:#0f172a;">
                                Akses Sistem Presensi
                            </h2>

                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 18px;">
                                <tr>
                                    <td align="center" bgcolor="#2563eb" style="border-radius:10px;">
                                        <a href="{{ $loginUrl }}" target="_blank" rel="noopener noreferrer"
                                           style="display:inline-block;padding:14px 28px;font-size:15px;line-height:1.2;font-weight:700;color:#ffffff;text-decoration:none;">
                                            Masuk ke Presensi V2
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 8px;font-size:13px;line-height:1.65;color:#64748b;">
                                Apabila tombol di atas tidak dapat diakses, silakan salin dan buka tautan
                                berikut melalui browser:
                            </p>
                            <p style="margin:0 0 28px;font-size:13px;line-height:1.65;word-break:break-all;">
                                <a href="{{ $loginUrl }}" target="_blank" rel="noopener noreferrer" style="color:#1d4ed8;text-decoration:underline;">{{ $loginUrl }}</a>
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
                                   style="width:100%;margin:0 0 28px;background-color:#fff7ed;border:1px solid #fed7aa;border-radius:12px;">
                                <tr>
                                    <td style="padding:18px 20px;color:#9a3412;">
                                        <p style="margin:0 0 9px;font-size:14px;font-weight:700;">
                                            Penting – Keamanan Akun
                                        </p>
                                        <p style="margin:0 0 8px;font-size:13px;line-height:1.7;">
                                            Untuk menjaga keamanan akun Anda, harap perhatikan hal-hal berikut:
                                        </p>
                                        <ul style="margin:0;padding-left:20px;font-size:13px;line-height:1.8;">
                                            <li>Segera ganti password sementara setelah berhasil login untuk pertama kali.</li>
                                            <li>Jaga kerahasiaan email dan password Anda. Jangan membagikan informasi login kepada siapa pun.</li>
                                            <li>Apabila mengalami kendala saat login atau mengakses sistem, silakan hubungi Admin HR atau Payroll.</li>
                                        </ul>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 24px;font-size:15px;line-height:1.75;color:#334155;">
                                Sekali lagi, selamat bergabung di <strong>{{ $companyName }}</strong>.
                                Kami berharap Anda dapat memberikan kontribusi terbaik dan berkembang
                                bersama perusahaan.
                            </p>

                            <p style="margin:0;font-size:14px;line-height:1.7;color:#475569;">
                                Salam hangat,<br>
                                <strong style="color:#0f172a;font-size:15px;">Tim HR &amp; Payroll</strong><br>
                                <strong style="color:#0f172a;font-size:15px;">{{ $companyName }}</strong>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td align="center" style="padding:20px 30px;background-color:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;line-height:1.6;color:#94a3b8;">
                            Email ini dikirim otomatis setelah akun Presensi Anda dibuat.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

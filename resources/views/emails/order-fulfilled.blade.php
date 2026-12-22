<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>License Key ArcMove Anda</title>
</head>
<body style="margin:0;padding:0;background-color:#f8fafc;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f8fafc;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background-color:#ffffff;border-radius:16px;border:1px solid #e2e8f0;overflow:hidden;">
                    <tr>
                        <td style="background-color:#0f172a;padding:28px 32px;text-align:left;">
                            <table role="presentation" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="padding-right:14px;vertical-align:middle;">
                                        <img src="{{ asset('images/arcmove-logo.png') }}" alt="Logo ArcMove" width="42" height="42" style="display:block;width:42px;height:42px;border-radius:12px;border:1px solid rgba(255,255,255,0.15);">
                                    </td>
                                    <td style="vertical-align:middle;">
                                        <p style="margin:0;font-size:20px;font-weight:700;color:#ffffff;letter-spacing:-0.02em;">
                                            ArcMove <span style="color:#38bdf8;">Android</span>
                                        </p>
                                        <p style="margin:4px 0 0;font-size:13px;color:#94a3b8;">
                                            Aplikasi Analisis Papan Catur Lebih Cepat dengan 3 Panah Langkah Terbaik
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#334155;">
                                Halo <strong>{{ $order->buyer_name ?: 'Pembeli ArcMove' }}</strong>,
                            </p>
                            <p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#334155;">
                                Terima kasih! Pembayaran Anda telah terkonfirmasi lunas. Berikut adalah <strong>License Key</strong> resmi beserta tautan unduhan aplikasi ArcMove Android Anda:
                            </p>

                            @if ($order->license)
                                <div style="background-color:#0f172a;border-radius:12px;padding:20px;text-align:center;margin-bottom:24px;">
                                    <p style="margin:0 0 8px;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.1em;color:#94a3b8;">
                                        License Key Anda
                                    </p>
                                    <p style="margin:0;font-family:'JetBrains Mono',Consolas,Monaco,monospace;font-size:22px;font-weight:700;letter-spacing:0.08em;color:#38bdf8;">
                                        {{ $order->license->license_key }}
                                    </p>
                                </div>
                            @endif

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin-bottom:24px;font-size:14px;">
                                <tr>
                                    <td style="padding:8px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Nomor Pesanan</td>
                                    <td style="padding:8px 0;border-bottom:1px solid #e2e8f0;text-align:right;font-family:Consolas,monospace;font-weight:600;color:#0f172a;">{{ $order->order_code }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Paket Lisensi</td>
                                    <td style="padding:8px 0;border-bottom:1px solid #e2e8f0;text-align:right;font-weight:600;color:#0f172a;">{{ $order->package?->name }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0;border-bottom:1px solid #e2e8f0;color:#64748b;">Total Pembayaran</td>
                                    <td style="padding:8px 0;border-bottom:1px solid #e2e8f0;text-align:right;font-weight:600;color:#0f172a;">Rp {{ number_format($order->amount_idr, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0;color:#64748b;">Waktu Pelunasan</td>
                                    <td style="padding:8px 0;text-align:right;color:#0f172a;">{{ $order->paid_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</td>
                                </tr>
                            </table>

                            <div style="text-align:center;margin-bottom:28px;">
                                <a href="{{ $orderUrl }}" style="display:inline-block;background-color:#2563eb;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;padding:14px 28px;border-radius:12px;">
                                    Buka Halaman Pesanan &amp; Unduh Aplikasi
                                </a>
                            </div>

                            <div style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:18px 20px;margin-bottom:24px;">
                                <p style="margin:0 0 10px;font-size:14px;font-weight:700;color:#0f172a;">
                                    Panduan Aktivasi Singkat (3 Langkah)
                                </p>
                                <ol style="margin:0;padding-left:18px;font-size:13px;line-height:1.7;color:#475569;">
                                    <li>Buka tautan halaman pesanan di atas, lalu unduh <strong>ArcMove Android (.apk)</strong> dan/atau <strong>ArcMove Windows (.exe)</strong> versi terbaru.</li>
                                    <li>Untuk Android, izinkan <em>Install Unknown Apps</em> bila diminta. Untuk Windows, jika muncul pop-up <em>Windows protected your PC</em> (SmartScreen), klik <strong>More info</strong> lalu <strong>Run anyway</strong>.</li>
                                    <li>Buka ArcMove dan masukkan <strong>License Key</strong> di atas. Masa aktif dihitung sejak aktivasi pertama di perangkat Anda.</li>
                                </ol>
                            </div>

                            <p style="margin:0;font-size:12px;line-height:1.6;color:#64748b;">
                                Catatan: <strong>1 License Key berlaku untuk 1 perangkat Android + 1 PC Windows</strong>. Apabila Anda berganti perangkat, silakan hubungi tim dukungan kami untuk bantuan <strong>Reset Device</strong>.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#f1f5f9;padding:20px 32px;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;">
                            <p style="margin:0 0 4px;">Butuh bantuan? Hubungi dukungan resmi ArcMove:</p>
                            <p style="margin:0;">
                                Email: <a href="mailto:{{ $appConfig->support_email }}" style="color:#2563eb;text-decoration:none;">{{ $appConfig->support_email }}</a>
                                &nbsp;&bull;&nbsp;
                                WhatsApp: <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $appConfig->support_whatsapp) }}" style="color:#2563eb;text-decoration:none;">+{{ preg_replace('/[^0-9]/', '', $appConfig->support_whatsapp) }}</a>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

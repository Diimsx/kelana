<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tautan Reset Password - KELANA</title>
</head>
<body style="margin:0;padding:0;background-color:#fffaf5;font-family:'Plus Jakarta Sans',Arial,sans-serif;color:#26170e;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;background-color:#ffffff;border:1px solid #ead9c9;border-radius:24px;padding:32px;">
                    <tr>
                        <td align="center" style="padding-bottom:20px;">
                            <span style="display:inline-block;background-color:#cc440a;color:#ffffff;font-weight:800;font-size:18px;letter-spacing:0.04em;padding:10px 22px;border-radius:999px;">
                                KELANA
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <h1 style="margin:0 0 12px;font-size:22px;font-weight:800;color:#26170e;text-align:center;">
                                Atur Ulang Password Anda
                            </h1>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#5e4b3f;">
                                Halo <strong><?= esc($user->username ?? $email) ?></strong>, kami menerima permintaan pengaturan ulang password untuk akun KELANA Anda. Klik tombol di bawah ini untuk membuat password baru:
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:8px 0 24px;">
                            <a href="<?= esc($resetUrl) ?>" style="display:inline-block;background-color:#cc440a;color:#ffffff;text-decoration:none;font-weight:700;font-size:14px;padding:14px 28px;border-radius:999px;">
                                Buat Password Baru
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:14px 16px;background-color:#fffaf5;border:1px solid #ead9c9;border-radius:12px;">
                            <p style="margin:0 0 6px;font-size:12px;font-weight:700;color:#26170e;">
                                Jika tombol tidak berfungsi, salin tautan ini ke browser Anda:
                            </p>
                            <p style="margin:0;font-size:11px;line-height:1.5;word-break:break-all;color:#5e4b3f;">
                                <?= esc($resetUrl) ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="border-top:1px solid #ead9c9;padding-top:18px;margin-top:20px;">
                            <p style="margin:0;font-size:12px;line-height:1.6;color:#736054;">
                                Tautan ini bersifat rahasia, hanya dapat digunakan <strong>satu kali</strong>, dan berlaku selama <strong><?= esc($expiresMinutes ?? 30) ?> menit</strong>. Jika Anda tidak mengajukan permintaan ini, abaikan email ini dan akun Anda tetap aman.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

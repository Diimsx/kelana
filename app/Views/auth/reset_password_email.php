<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kode Reset Password - KELANA</title>
</head>
<body style="margin:0;padding:0;background-color:#fffaf5;font-family:'Plus Jakarta Sans',Arial,sans-serif;color:#26170e;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:480px;background-color:#ffffff;border:1px solid #f5e6d8;border-radius:24px;padding:32px;">
                    <tr>
                        <td align="center" style="padding-bottom:20px;">
                            <div style="display:inline-block;background-color:#f97316;color:#ffffff;font-weight:800;font-size:18px;letter-spacing:0.04em;padding:10px 20px;border-radius:999px;">
                                KELANA
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <h1 style="margin:0 0 12px;font-size:22px;font-weight:800;color:#26170e;text-align:center;">
                                Kode Reset Password
                            </h1>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#6e5a4c;text-align:center;">
                                Gunakan kode verifikasi di bawah ini untuk mengatur ulang password akun KELANA Anda (<strong><?= esc($email) ?></strong>).
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:16px 0 24px;">
                            <div style="display:inline-block;background-color:#fff7ed;border:2px dashed #fb923c;border-radius:16px;padding:16px 28px;font-family:monospace;font-size:32px;font-weight:800;letter-spacing:8px;color:#ea580c;">
                                <?= esc($code) ?>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding-bottom:24px;">
                            <a href="<?= esc($resetUrl) ?>" style="display:inline-block;background-color:#f97316;color:#ffffff;text-decoration:none;font-weight:700;font-size:14px;padding:12px 28px;border-radius:999px;">
                                Reset Password Sekarang
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="border-top:1px solid #f5e6d8;padding-top:16px;">
                            <p style="margin:0;font-size:12px;line-height:1.6;color:#a8958a;text-align:center;">
                                Kode ini berlaku selama <?= esc($expiresMinutes ?? 15) ?> menit. Jika Anda tidak merasa meminta reset password, abaikan email ini dengan aman.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi Perubahan Password - KELANA</title>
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
                                Password Anda Berhasil Diubah
                            </h1>
                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#5e4b3f;">
                                Halo <strong><?= esc($user->username ?? $email) ?></strong>, email ini adalah konfirmasi bahwa password untuk akun KELANA Anda (<strong><?= esc($email) ?></strong>) baru saja diperbarui.
                            </p>
                            <div style="background-color:#fffaf5;border:1px solid #ead9c9;border-radius:12px;padding:14px 16px;margin-bottom:20px;font-size:12px;line-height:1.6;color:#26170e;">
                                <div><strong>Waktu perubahan:</strong> <?= esc($changedAt ?? date('Y-m-d H:i:s')) ?> WIB</div>
                                <div><strong>Alamat IP:</strong> <?= esc($ipAddress ?? '-') ?></div>
                                <div><strong>Tindakan keamanan:</strong> Seluruh sesi aktif di perangkat lain telah dihentikan secara otomatis.</div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding-bottom:20px;">
                            <a href="<?= esc($loginUrl) ?>" style="display:inline-block;background-color:#cc440a;color:#ffffff;text-decoration:none;font-weight:700;font-size:14px;padding:12px 28px;border-radius:999px;">
                                Masuk dengan Password Baru
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="border-top:1px solid #ead9c9;padding-top:16px;">
                            <p style="margin:0;font-size:12px;line-height:1.6;color:#b91c1c;">
                                Jika Anda tidak melakukan perubahan ini, segera ajukan reset password ulang dan amankan akses email Anda.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

<?php
// File: forgot_password.php
// Halaman permintaan tautan reset password via email.

session_start();
require 'config/database.php';
require 'includes/mailer.php';

$message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Masukkan alamat email yang valid.';
    } else {
        $stmt = $pdo->prepare('SELECT id_user, nama_lengkap FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM password_resets WHERE id_user = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
            $stmt->execute([$user['id_user']]);

            if ((int) $stmt->fetchColumn() < 3) {
                $token = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);

                $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id_user = ? AND used_at IS NULL')->execute([$user['id_user']]);
                $pdo->prepare('INSERT INTO password_resets (id_user, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 60 MINUTE))')
                    ->execute([$user['id_user'], $tokenHash]);

                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $baseUrl = getenv('APP_URL') ?: $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
                $link = $baseUrl . '/reset_password.php?token=' . $token;

                $safeName = htmlspecialchars($user['nama_lengkap'], ENT_QUOTES, 'UTF-8');
                $safeLink = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
                $year = date('Y');
                $html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
</head>
<body style="margin:0;padding:24px 12px;background-color:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;border-collapse:collapse;background-color:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e5e7eb;">
                    <tr>
                        <td style="background-color:#2563eb;padding:28px 32px;color:#ffffff;">
                            <h1 style="margin:0;font-size:20px;line-height:1.4;font-weight:700;">PT. Jaya Pratama Groserindo</h1>
                            <p style="margin:6px 0 0;font-size:13px;line-height:1.5;color:#dbeafe;">Sistem Informasi Manajemen Stok &amp; Pemesanan</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 16px;font-size:16px;line-height:1.6;">Halo, <strong>{$safeName}</strong></p>
                            <p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#4b5563;">Kami menerima permintaan untuk mengatur ulang password akun Anda. Klik tombol di bawah ini untuk membuat password baru.</p>
                            <table role="presentation" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin:0 auto 24px;">
                                <tr>
                                    <td align="center" style="border-radius:8px;background-color:#2563eb;">
                                        <a href="{$safeLink}" target="_blank" style="display:inline-block;padding:14px 28px;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:8px;">Reset Password</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:0 0 8px;font-size:13px;line-height:1.5;color:#6b7280;">Jika tombol tidak berfungsi, salin dan buka tautan berikut di browser Anda:</p>
                            <p style="margin:0 0 24px;font-size:13px;line-height:1.5;word-break:break-all;"><a href="{$safeLink}" target="_blank" style="color:#2563eb;">{$safeLink}</a></p>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;background-color:#eff6ff;border-left:4px solid #3b82f6;border-radius:6px;">
                                <tr>
                                    <td style="padding:14px 16px;font-size:13px;line-height:1.6;color:#1e40af;">
                                        Tautan ini berlaku selama <strong>60 menit</strong> dan hanya dapat digunakan <strong>satu kali</strong>.
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:24px 0 0;font-size:14px;line-height:1.6;color:#4b5563;">Jika Anda tidak meminta reset password, abaikan email ini. Password Anda tidak akan berubah.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 32px;background-color:#f9fafb;border-top:1px solid #e5e7eb;font-size:12px;line-height:1.6;color:#6b7280;text-align:center;">
                            Email ini dikirim otomatis oleh Sistem Informasi JPT Groserindo. Jangan balas email ini.<br>&copy; {$year} PT. Jaya Pratama Groserindo
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;

                try {
                    send_mail($email, 'Reset Password - Sistem Informasi JPT Groserindo', $html);
                } catch (Throwable $e) {
                    error_log('Gagal mengirim email reset password: ' . $e->getMessage());
                }
            }
        }

        // Selalu respons sama agar keberadaan email tidak bisa ditebak.
        $message = 'Jika email terdaftar, tautan reset password telah dikirim. Periksa kotak masuk Anda.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - Sistem Informasi JPT Groserindo</title>
    <link href="assets/css/style.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>

<body class="bg-gray-100">
    <div class="flex items-center justify-center h-screen">
        <div class="w-full max-w-md bg-white p-8 rounded-xl shadow-lg">
            <div class="text-center mb-8">
                <h1 class="text-2xl font-bold text-gray-800">PT. Jaya Pratama Groserindo</h1>
                <p class="text-gray-500">Reset Password Akun</p>
            </div>
            <form action="forgot_password.php" method="POST">
                <div class="mb-6">
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                    <input type="email" id="email" name="email" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                </div>
                <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-md hover:bg-blue-700 transition duration-300">Kirim Tautan Reset</button>
                <?php if ($message): ?>
                    <p class="text-green-600 text-sm mt-4 text-center"><?php echo htmlspecialchars($message); ?></p>
                <?php endif; ?>
                <?php if ($error_message): ?>
                    <p class="text-red-500 text-sm mt-4 text-center"><?php echo htmlspecialchars($error_message); ?></p>
                <?php endif; ?>
            </form>
            <p class="text-center text-sm mt-4">
                <a href="login.php" class="text-blue-600 hover:underline">&larr; Kembali ke halaman login</a>
            </p>
        </div>
    </div>
</body>

</html>

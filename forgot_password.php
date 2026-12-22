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
                $html = "<p>Halo {$safeName},</p>"
                    . "<p>Kami menerima permintaan reset password untuk akun Anda.</p>"
                    . "<p><a href=\"{$safeLink}\">Reset Password</a></p>"
                    . "<p>Tautan ini berlaku selama 60 menit dan hanya bisa digunakan sekali. Abaikan email ini jika Anda tidak memintanya.</p>";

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

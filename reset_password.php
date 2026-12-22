<?php
// File: reset_password.php
// Halaman untuk mengatur ulang password menggunakan token dari email.

session_start();
require 'config/database.php';

$token = $_POST['token'] ?? $_GET['token'] ?? '';
$token = is_string($token) ? $token : '';
$error_message = '';
$reset = null;

if (strlen($token) === 64 && ctype_xdigit($token)) {
    $stmt = $pdo->prepare(
        'SELECT id_user
         FROM password_resets
         WHERE token_hash = ?
           AND used_at IS NULL
           AND expires_at > NOW()
         LIMIT 1'
    );
    $stmt->execute([hash('sha256', $token)]);
    $reset = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$reset) {
        $error_message = 'Tautan reset tidak valid atau sudah kedaluwarsa.';
    } else {
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';

        if (strlen($password) < 8) {
            $error_message = 'Password minimal 8 karakter.';
        } elseif ($password !== $password_confirm) {
            $error_message = 'Konfirmasi password tidak sama.';
        } else {
            $pdo->beginTransaction();
            try {
                $pdo->prepare('UPDATE users SET password = ? WHERE id_user = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $reset['id_user']]);
                $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id_user = ? AND used_at IS NULL')
                    ->execute([$reset['id_user']]);
                $pdo->commit();

                header('Location: login.php?reset=1');
                exit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                error_log('Gagal reset password: ' . $e->getMessage());
                $error_message = 'Gagal menyimpan password baru. Silakan coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Sistem Informasi JPT Groserindo</title>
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
                <p class="text-gray-500">Buat Password Baru</p>
            </div>

            <?php if ($reset): ?>
                <form action="reset_password.php" method="POST">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    <div class="mb-4">
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password Baru</label>
                        <input type="password" id="password" name="password" minlength="8" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>
                    <div class="mb-6">
                        <label for="password_confirm" class="block text-sm font-medium text-gray-700 mb-1">Konfirmasi Password Baru</label>
                        <input type="password" id="password_confirm" name="password_confirm" minlength="8" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                    </div>
                    <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-md hover:bg-blue-700 transition duration-300">Simpan Password Baru</button>
                    <?php if ($error_message): ?>
                        <p class="text-red-500 text-sm mt-4 text-center"><?php echo htmlspecialchars($error_message); ?></p>
                    <?php endif; ?>
                </form>
            <?php else: ?>
                <p class="text-red-500 text-sm text-center">
                    <?php echo htmlspecialchars($error_message ?: 'Tautan reset tidak valid atau sudah kedaluwarsa.'); ?>
                </p>
                <p class="text-center text-sm mt-4">
                    <a href="forgot_password.php" class="text-blue-600 hover:underline">Minta tautan reset baru</a>
                </p>
            <?php endif; ?>

            <p class="text-center text-sm mt-4">
                <a href="login.php" class="text-blue-600 hover:underline">&larr; Kembali ke halaman login</a>
            </p>
        </div>
    </div>
</body>

</html>

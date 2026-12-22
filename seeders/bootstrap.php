<?php
declare(strict_types=1);

/**
 * Bootstrap bersama untuk semua seeder data dummy.
 * Jalankan lewat CLI: php seeders/seed_all.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Seeder hanya dapat dijalankan melalui terminal (CLI).\n");
}

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../config/database.php';

function seeder_log(string $message): void
{
    echo "[seeder] {$message}\n";
}

/**
 * Tanggal acak pada bulan tertentu (monthsAgo = 0 berarti bulan berjalan).
 * Tidak pernah menghasilkan tanggal di masa depan.
 */
function seeder_random_date(DateTimeImmutable $today, int $monthsAgo, int $minDay = 1, int $maxDay = 28): string
{
    $monthStart = $today->modify("first day of -{$monthsAgo} month");
    $daysInMonth = (int) $monthStart->format('t');
    $max = min($maxDay, $daysInMonth);

    if ($monthsAgo === 0) {
        $max = min($max, (int) $today->format('j'));
    }

    $min = min($minDay, $max);
    $day = mt_rand($min, $max);

    return $monthStart
        ->setDate((int) $monthStart->format('Y'), (int) $monthStart->format('n'), $day)
        ->format('Y-m-d');
}

function seeder_add_days(string $date, int $days): string
{
    return (new DateTimeImmutable($date))->modify("+{$days} day")->format('Y-m-d');
}

/**
 * Timestamp yang aman (tidak pernah melewati waktu sekarang).
 */
function seeder_past_datetime(string $date, int $hour = 10, int $minute = 0): string
{
    $dt = new DateTimeImmutable($date . sprintf(' %02d:%02d:00', $hour, $minute));
    $now = new DateTimeImmutable();

    if ($dt > $now) {
        return $now->modify('-' . mt_rand(5, 55) . ' minutes')->format('Y-m-d H:i:s');
    }

    return $dt->format('Y-m-d H:i:s');
}

/**
 * Tanggal persetujuan: beberapa hari setelah tanggal transaksi, maksimal hari ini.
 */
function seeder_approval_date(DateTimeImmutable $today, string $baseDate, int $delayDays = 1): string
{
    $candidate = seeder_add_days($baseDate, $delayDays);
    return $candidate > $today->format('Y-m-d') ? $today->format('Y-m-d') : $candidate;
}

function seeder_pick(array $items)
{
    return $items[mt_rand(0, count($items) - 1)];
}

function seeder_weighted_index(array $weights): int
{
    $total = array_sum($weights);
    $roll = mt_rand(1, $total);
    $cumulative = 0;

    foreach ($weights as $index => $weight) {
        $cumulative += $weight;
        if ($roll <= $cumulative) {
            return $index;
        }
    }

    return array_key_last($weights);
}

/**
 * Kosongkan seluruh tabel transaksi dan kembalikan stok ke kondisi awal dump.
 *
 * @param array<string,int> $baselineStock
 */
function seeder_reset_transactions(PDO $pdo, array $baselineStock): void
{
    $tables = [
        'notifications',
        'barang_keluar_detail',
        'barang_keluar',
        'barang_masuk_detail',
        'barang_masuk',
        'delivery_orders',
        'po_details',
        'purchase_orders',
    ];

    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($tables as $table) {
        $pdo->exec("TRUNCATE TABLE `{$table}`");
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

    $stmt = $pdo->prepare('UPDATE barang SET stok = ? WHERE id_barang = ?');
    foreach ($baselineStock as $idBarang => $stok) {
        $stmt->execute([(int) $stok, $idBarang]);
    }
}

function seeder_user_id(PDO $pdo, string $role, int $fallback): int
{
    $stmt = $pdo->prepare('SELECT id_user FROM users WHERE role = ? ORDER BY id_user LIMIT 1');
    $stmt->execute([$role]);
    $id = $stmt->fetchColumn();

    return $id !== false ? (int) $id : $fallback;
}

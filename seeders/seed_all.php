<?php
declare(strict_types=1);

/**
 * Runner utama seeder data dummy.
 *
 * Cara pakai (dari root proyek):
 *   php seeders/seed_all.php
 *
 * Script ini akan:
 * 1. Mengosongkan semua tabel transaksi (PO, BM, BK, delivery order, notifikasi).
 * 2. Mengembalikan stok barang ke kondisi awal (barang_stok_awal.json).
 * 3. Menjalankan seluruh seeder secara berurutan dalam satu transaksi.
 *
 * Aman dijalankan berulang kali dengan hasil yang konsisten.
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/seed_purchase_orders.php';
require_once __DIR__ . '/seed_barang_masuk.php';
require_once __DIR__ . '/seed_barang_keluar.php';
require_once __DIR__ . '/seed_notifications.php';

$baselineFile = __DIR__ . '/barang_stok_awal.json';
if (!is_file($baselineFile)) {
    fwrite(STDERR, "File baseline stok tidak ditemukan: {$baselineFile}\n");
    exit(1);
}

$baselineStock = json_decode((string) file_get_contents($baselineFile), true);
if (!is_array($baselineStock) || !$baselineStock) {
    fwrite(STDERR, "Format baseline stok tidak valid.\n");
    exit(1);
}

try {
    seeder_log('Mengosongkan tabel transaksi dan mereset stok ke baseline...');
    seeder_reset_transactions($pdo, $baselineStock);
    // Reset kapasitas: default 999, JB0034 diberi 800 agar dashboard mendemokan peringatan overstock setelah seeder.
    $pdo->exec('UPDATE barang SET stok_maksimal = 999');
    $pdo->exec("UPDATE barang SET stok_maksimal = 800 WHERE id_barang = 'JB0034'");

    $today = new DateTimeImmutable('today');

    $pdo->beginTransaction();

    $poCount = seedPurchaseOrders($pdo, $today);
    seeder_log("Purchase Order dibuat: {$poCount}");

    $bm = seedBarangMasuk($pdo, $today);
    seeder_log("Barang Masuk dibuat: {$bm['approved']} Approved, {$bm['pending']} Pending");

    $bk = seedBarangKeluar($pdo, $today);
    seeder_log("Barang Keluar dibuat: {$bk['approved']} Approved, {$bk['pending']} Pending, {$bk['declined']} Declined");

    $notifCount = seedNotifications($pdo, $today);
    seeder_log("Notifikasi dibuat: {$notifCount}");

    $pdo->commit();
    seeder_log('Selesai. Data dummy berhasil di-seed.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, '[seeder] GAGAL: ' . $e->getMessage() . "\n");
    exit(1);
}

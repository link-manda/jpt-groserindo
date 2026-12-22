<?php
declare(strict_types=1);

/**
 * Seeder Purchase Order (PO) + detailnya untuk 12 bulan terakhir.
 *
 * Status yang dihasilkan:
 * - Bulan lampau: mayoritas Approved + Selesai Diterima, sisanya Declined + Dibatalkan.
 * - Bulan berjalan: kombinasi Pending (menunggu approval), Approved menunggu
 *   penerimaan, Selesai Diterima, dan Dibatalkan agar dashboard/approval hidup.
 */
function seedPurchaseOrders(PDO $pdo, DateTimeImmutable $today): int
{
    mt_srand(20260101);

    $supplierIds = $pdo->query('SELECT id_supplier FROM suppliers ORDER BY id_supplier')->fetchAll(PDO::FETCH_COLUMN);
    if (!$supplierIds) {
        throw new RuntimeException('Data suppliers kosong. Import db_jpt_grosir.sql terlebih dahulu.');
    }

    $barangBySupplier = [];
    $allBarang = $pdo->query('SELECT id_barang, id_supplier, satuan, harga FROM barang ORDER BY id_barang')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($allBarang as $barang) {
        $barangBySupplier[(int) $barang['id_supplier']][] = $barang;
    }

    $purchasingId = seeder_user_id($pdo, 'Staf Purchasing', 2);
    $directorId = seeder_user_id($pdo, 'Direktur', 1);

    $baseWeights = [14, 12, 10, 9, 8, 7, 6, 5, 4, 3, 2, 1];
    $weights = [];
    foreach (array_keys($supplierIds) as $index) {
        $weights[] = $baseWeights[$index] ?? 1;
    }

    // Jumlah PO per bulan (key = bulan lalu, 0 = bulan berjalan).
    $monthlyCounts = [
        11 => 4,
        10 => 3,
        9 => 4,
        8 => 3,
        7 => 4,
        6 => 5,
        5 => 3,
        4 => 4,
        3 => 2,
        2 => 4,
        1 => 3,
        0 => 6,
    ];

    $declineReasons = [
        'Harga di atas anggaran.',
        'Spesifikasi barang belum sesuai kebutuhan.',
        'Supplier belum melengkapi dokumen penawaran.',
        'Pengajuan duplikat dengan PO sebelumnya.',
    ];

    $currentPatterns = [
        'pending',
        'approved_waiting',
        'pending',
        'approved_waiting',
        'completed',
        'declined',
    ];

    $stmtPo = $pdo->prepare(
        'INSERT INTO purchase_orders
            (kode_po, tanggal_po, id_supplier, id_user, status, status_approval, approved_by, approved_at, approval_notes)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmtDetail = $pdo->prepare(
        'INSERT INTO po_details (id_po, id_barang, jumlah_pesan, satuan, harga_satuan, subtotal)
         VALUES (?, ?, ?, ?, ?, ?)'
    );

    $monthCounters = [];
    $inserted = 0;

    foreach ($monthlyCounts as $monthsAgo => $count) {
        $dates = [];
        for ($i = 0; $i < $count; $i++) {
            $dates[] = seeder_random_date($today, $monthsAgo);
        }
        sort($dates);

        foreach ($dates as $position => $tanggalPo) {
            $supplierId = (int) $supplierIds[seeder_weighted_index($weights)];
            $supplierBarang = $barangBySupplier[$supplierId] ?? $allBarang;

            $itemCount = min(count($supplierBarang), mt_rand(2, 3));
            $keys = (array) array_rand($supplierBarang, $itemCount);

            $status = 'Selesai Diterima';
            $statusApproval = 'Approved';
            $notes = 'Disetujui oleh Direktur.';

            if ($monthsAgo === 0) {
                $pattern = $currentPatterns[$position] ?? 'pending';
                if ($pattern === 'pending') {
                    $status = 'Menunggu Penerimaan';
                    $statusApproval = 'Pending';
                    $notes = null;
                } elseif ($pattern === 'approved_waiting') {
                    $status = 'Menunggu Penerimaan';
                    $statusApproval = 'Approved';
                } elseif ($pattern === 'declined') {
                    $status = 'Dibatalkan';
                    $statusApproval = 'Declined';
                    $notes = seeder_pick($declineReasons);
                }
            } elseif (mt_rand(1, 100) > 88) {
                $status = 'Dibatalkan';
                $statusApproval = 'Declined';
                $notes = seeder_pick($declineReasons);
            }

            $approvedBy = $statusApproval === 'Pending' ? null : $directorId;
            $approvedAt = $statusApproval === 'Pending'
                ? null
                : seeder_past_datetime(seeder_approval_date($today, $tanggalPo), 10, 0);

            $ym = substr(str_replace('-', '', $tanggalPo), 0, 6);
            $monthCounters[$ym] = ($monthCounters[$ym] ?? 0) + 1;
            $kodePo = sprintf('PO-%s-%03d', $ym, $monthCounters[$ym]);

            $stmtPo->execute([
                $kodePo,
                $tanggalPo,
                $supplierId,
                $purchasingId,
                $status,
                $statusApproval,
                $approvedBy,
                $approvedAt,
                $notes,
            ]);
            $idPo = (int) $pdo->lastInsertId();

            foreach ($keys as $key) {
                $barang = $supplierBarang[$key];
                $harga = (float) $barang['harga'];

                if ($harga >= 150000) {
                    $jumlah = mt_rand(5, 25);
                } elseif ($harga >= 50000) {
                    $jumlah = mt_rand(10, 45);
                } else {
                    $jumlah = mt_rand(20, 100);
                }

                $subtotal = $jumlah * $harga;
                $stmtDetail->execute([
                    $idPo,
                    $barang['id_barang'],
                    $jumlah,
                    $barang['satuan'] ?: 'PCS',
                    $harga,
                    $subtotal,
                ]);
            }

            $inserted++;
        }
    }

    return $inserted;
}

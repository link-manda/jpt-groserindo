<?php
declare(strict_types=1);

/**
 * Seeder notifikasi yang konsisten dengan transaksi Pending/Approved.
 * - Transaksi Pending -> notifikasi belum dibaca untuk Direktur.
 * - PO Approved terbaru -> notifikasi untuk Staf Gudang.
 * - Riwayat lama -> notifikasi yang sudah dibaca (arsip).
 */
function seedNotifications(PDO $pdo, DateTimeImmutable $today): int
{
    mt_srand(20260404);

    $pdo->exec('DELETE FROM notifications');

    $directorId = seeder_user_id($pdo, 'Direktur', 1);
    $gudangId = seeder_user_id($pdo, 'Staf Gudang', 3);
    $purchasingId = seeder_user_id($pdo, 'Staf Purchasing', 2);

    $stmt = $pdo->prepare(
        'INSERT INTO notifications (type, reference_id, id_user_target, title, message, is_read, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );

    $inserted = 0;

    // 1. PO Pending -> Direktur (unread).
    $pendingPo = $pdo->query(
        "SELECT po.id_po, po.kode_po, po.tanggal_po, u.nama_lengkap
         FROM purchase_orders po
         JOIN users u ON u.id_user = po.id_user
         WHERE po.status_approval = 'Pending'
         ORDER BY po.tanggal_po ASC, po.id_po ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($pendingPo as $po) {
        $stmt->execute([
            'PO',
            $po['id_po'],
            $directorId,
            'Purchase Order Baru Menunggu Persetujuan',
            "PO #{$po['kode_po']} telah dibuat oleh {$po['nama_lengkap']} dan memerlukan persetujuan Anda.",
            0,
            seeder_past_datetime($po['tanggal_po'], 9, 15),
        ]);
        $inserted++;
    }

    // 2. Barang Masuk Pending -> Direktur (unread).
    $pendingBm = $pdo->query(
        "SELECT bm.id_bm, bm.nomor_bm, bm.tanggal_terima, po.kode_po, u.nama_lengkap
         FROM barang_masuk bm
         JOIN purchase_orders po ON po.id_po = bm.id_po
         JOIN users u ON u.id_user = bm.id_user
         WHERE bm.status_approval = 'Pending'
         ORDER BY bm.tanggal_terima ASC, bm.id_bm ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($pendingBm as $bm) {
        $stmt->execute([
            'Barang_Masuk',
            $bm['id_bm'],
            $directorId,
            'Barang Masuk Menunggu Verifikasi',
            "Barang dari PO {$bm['kode_po']} (#{$bm['nomor_bm']}) telah diterima gudang oleh {$bm['nama_lengkap']}. Mohon verifikasi kelengkapan barang.",
            0,
            seeder_past_datetime($bm['tanggal_terima'], 14, 20),
        ]);
        $inserted++;
    }

    // 3. Barang Keluar Pending -> Direktur (unread).
    $pendingBk = $pdo->query(
        "SELECT bk.id_bk, bk.tanggal_bk, u.nama_lengkap
         FROM barang_keluar bk
         JOIN users u ON u.id_user = bk.id_user
         WHERE bk.status_approval = 'Pending'
         ORDER BY bk.tanggal_bk ASC, bk.id_bk ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($pendingBk as $bk) {
        $stmt->execute([
            'Barang_Keluar',
            $bk['id_bk'],
            $directorId,
            'Barang Keluar Menunggu Approval',
            "Transaksi Barang Keluar #{$bk['id_bk']} dicatat oleh {$bk['nama_lengkap']} dan menunggu persetujuan Anda.",
            0,
            seeder_past_datetime($bk['tanggal_bk'], 10, 0),
        ]);
        $inserted++;
    }

    // 4. PO Approved terbaru yang belum selesai -> notifikasi untuk Staf Gudang (unread).
    $approvedWaiting = $pdo->query(
        "SELECT po.id_po, po.kode_po, po.approved_at, po.tanggal_po
         FROM purchase_orders po
         WHERE po.status = 'Menunggu Penerimaan'
           AND po.status_approval = 'Approved'
         ORDER BY po.tanggal_po DESC, po.id_po DESC
         LIMIT 2"
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($approvedWaiting as $po) {
        $createdAt = $po['approved_at']
            ? (new DateTimeImmutable($po['approved_at']))->format('Y-m-d H:i:s')
            : seeder_past_datetime(seeder_add_days($po['tanggal_po'], 1), 10, 15);
        $now = new DateTimeImmutable();
        if (new DateTimeImmutable($createdAt) > $now) {
            $createdAt = $now->modify('-15 minutes')->format('Y-m-d H:i:s');
        }

        $stmt->execute([
            'PO',
            $po['id_po'],
            $gudangId,
            'PO Disetujui',
            "PO {$po['kode_po']} telah disetujui. Silakan proses penerimaan.",
            0,
            $createdAt,
        ]);
        $inserted++;
    }

    // 5. Arsip notifikasi yang sudah dibaca.
    $recentCompletedPo = $pdo->query(
        "SELECT id_po, kode_po, approved_at
         FROM purchase_orders
         WHERE status = 'Selesai Diterima' AND status_approval = 'Approved'
         ORDER BY tanggal_po DESC, id_po DESC
         LIMIT 6"
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($recentCompletedPo as $po) {
        $createdAt = $po['approved_at']
            ? (new DateTimeImmutable($po['approved_at']))->format('Y-m-d H:i:s')
            : seeder_past_datetime($today->format('Y-m-d'), 9, 0);

        $stmt->execute([
            'PO',
            $po['id_po'],
            $gudangId,
            'PO Disetujui',
            "PO {$po['kode_po']} telah disetujui. Silakan proses penerimaan.",
            1,
            $createdAt,
        ]);
        $inserted++;
    }

    $recentDeclinedPo = $pdo->query(
        "SELECT po.id_po, po.kode_po, po.id_user, po.approved_at
         FROM purchase_orders po
         WHERE po.status_approval = 'Declined'
         ORDER BY po.tanggal_po DESC, po.id_po DESC
         LIMIT 4"
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($recentDeclinedPo as $po) {
        $target = (int) $po['id_user'] ?: $purchasingId;
        $createdAt = $po['approved_at']
            ? (new DateTimeImmutable($po['approved_at']))->format('Y-m-d H:i:s')
            : seeder_past_datetime($today->format('Y-m-d'), 9, 0);

        $stmt->execute([
            'PO',
            $po['id_po'],
            $target,
            'PO Ditolak',
            "PO {$po['kode_po']} ditolak. Alasan: tidak sesuai kebutuhan.",
            1,
            $createdAt,
        ]);
        $inserted++;
    }

    return $inserted;
}

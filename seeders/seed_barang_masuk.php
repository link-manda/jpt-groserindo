<?php
declare(strict_types=1);

/**
 * Seeder Barang Masuk (penerimaan barang) + delivery_orders.
 *
 * - PO berstatus "Selesai Diterima" dibuatkan BM Approved, stok bertambah,
 *   dan tercatat di delivery_orders (laporan penerimaan).
 * - PO "Menunggu Penerimaan" yang sudah Approved: satu PO dibuatkan BM Pending
 *   (menunggu verifikasi Direktur), satu PO dibiarkan belum diterima agar
 *   muncul di daftar PO siap terima pada halaman Penerimaan Barang.
 */
function seedBarangMasuk(PDO $pdo, DateTimeImmutable $today): array
{
    mt_srand(20260202);

    $todayStr = $today->format('Y-m-d');
    $gudangId = seeder_user_id($pdo, 'Staf Gudang', 3);
    $directorId = seeder_user_id($pdo, 'Direktur', 1);

    $poList = $pdo->query(
        "SELECT po.*
         FROM purchase_orders po
         WHERE po.status_approval = 'Approved'
           AND po.status IN ('Selesai Diterima', 'Menunggu Penerimaan')
         ORDER BY po.tanggal_po ASC, po.id_po ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    $stmtDetailsPo = $pdo->prepare('SELECT * FROM po_details WHERE id_po = ?');
    $stmtBm = $pdo->prepare(
        'INSERT INTO barang_masuk
            (id_po, nomor_bm, tanggal_terima, id_supplier, id_user, catatan, status_approval, approved_by, approved_at, approval_notes)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmtBmDetail = $pdo->prepare(
        'INSERT INTO barang_masuk_detail (id_bm, id_barang, jumlah_masuk, satuan) VALUES (?, ?, ?, ?)'
    );
    $stmtStockIn = $pdo->prepare('UPDATE barang SET stok = stok + ? WHERE id_barang = ?');
    $stmtDelivery = $pdo->prepare(
        'INSERT INTO delivery_orders (id_po, tanggal_terima, id_user_penerima) VALUES (?, ?, ?)'
    );

    $notesApproved = [
        'Penerimaan sesuai PO.',
        'Barang diterima lengkap.',
        'Pengiriman sesuai jadwal.',
        'Dokumen pengiriman lengkap.',
    ];

    $approvedCount = 0;
    $pendingCount = 0;
    $waitingPos = [];
    $nomorPerHari = [];

    foreach ($poList as $po) {
        $stmtDetailsPo->execute([$po['id_po']]);
        $details = $stmtDetailsPo->fetchAll(PDO::FETCH_ASSOC);
        if (!$details) {
            continue;
        }

        if ($po['status'] === 'Menunggu Penerimaan') {
            $waitingPos[] = ['po' => $po, 'details' => $details];
            continue;
        }

        // PO selesai diterima -> BM Approved.
        $tanggalTerima = seeder_add_days($po['tanggal_po'], mt_rand(2, 6));
        if ($tanggalTerima > $todayStr) {
            $tanggalTerima = $todayStr;
        }
        if ($tanggalTerima < $po['tanggal_po']) {
            $tanggalTerima = $po['tanggal_po'];
        }

        $ymd = str_replace('-', '', $tanggalTerima);
        $nomorPerHari[$ymd] = ($nomorPerHari[$ymd] ?? 0) + 1;
        $nomorBm = sprintf('BM-%s-%03d', $ymd, $nomorPerHari[$ymd]);
        $approvedAt = seeder_past_datetime(seeder_approval_date($today, $tanggalTerima), 14, 0);
        $catatan = seeder_pick($notesApproved);

        $stmtBm->execute([
            $po['id_po'],
            $nomorBm,
            $tanggalTerima,
            $po['id_supplier'],
            $gudangId,
            $catatan,
            'Approved',
            $directorId,
            $approvedAt,
            'Diverifikasi lengkap oleh Direktur.',
        ]);
        $idBm = (int) $pdo->lastInsertId();

        foreach ($details as $detail) {
            $stmtBmDetail->execute([
                $idBm,
                $detail['id_barang'],
                $detail['jumlah_pesan'],
                $detail['satuan'],
            ]);
            $stmtStockIn->execute([(int) $detail['jumlah_pesan'], $detail['id_barang']]);
        }

        $stmtDelivery->execute([$po['id_po'], $tanggalTerima, $gudangId]);
        $approvedCount++;
    }

    // PO Approved yang masih menunggu penerimaan:
    // semua kecuali PO terakhir dibuatkan BM Pending, PO terakhir dibiarkan siap diterima.
    $lastIndex = count($waitingPos) - 1;
    foreach ($waitingPos as $index => $entry) {
        if ($index === $lastIndex) {
            continue;
        }

        $po = $entry['po'];
        $details = $entry['details'];

        $tanggalTerima = $today->modify('-' . mt_rand(0, 2) . ' day')->format('Y-m-d');
        if ($tanggalTerima < $po['tanggal_po']) {
            $tanggalTerima = $po['tanggal_po'];
        }
        if ($tanggalTerima > $todayStr) {
            $tanggalTerima = $todayStr;
        }

        $ymd = str_replace('-', '', $tanggalTerima);
        $nomorPerHari[$ymd] = ($nomorPerHari[$ymd] ?? 0) + 1;
        $nomorBm = sprintf('BM-%s-%03d', $ymd, $nomorPerHari[$ymd]);

        $stmtBm->execute([
            $po['id_po'],
            $nomorBm,
            $tanggalTerima,
            $po['id_supplier'],
            $gudangId,
            'Barang sudah tiba di gudang, menunggu verifikasi Direktur.',
            'Pending',
            null,
            null,
            null,
        ]);
        $idBm = (int) $pdo->lastInsertId();

        foreach ($details as $detail) {
            $stmtBmDetail->execute([
                $idBm,
                $detail['id_barang'],
                $detail['jumlah_pesan'],
                $detail['satuan'],
            ]);
        }
        $pendingCount++;
    }

    return ['approved' => $approvedCount, 'pending' => $pendingCount];
}

<?php
declare(strict_types=1);

/**
 * Seeder Barang Keluar (BK) + detailnya.
 *
 * - Sebagian besar Approved (stok berkurang), sebagian kecil Declined.
 * - Bulan berjalan berisi transaksi Approved dan 2 transaksi Pending untuk
 *   ditampilkan pada Approval Dashboard Direktur.
 * - Di akhir ditambahkan beberapa pengeluaran Approved agar ada 5 item stok
 *   kritis (stok < 30) seperti kondisi nyata di dashboard.
 */
function seedBarangKeluar(PDO $pdo, DateTimeImmutable $today): array
{
    mt_srand(20260303);

    $gudangId = seeder_user_id($pdo, 'Staf Gudang', 3);
    $directorId = seeder_user_id($pdo, 'Direktur', 1);
    $todayStr = $today->format('Y-m-d');

    $stmtInsert = $pdo->prepare(
        'INSERT INTO barang_keluar
            (tanggal_bk, catatan, id_user, status_approval, approved_by, approved_at, approval_notes)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmtDetail = $pdo->prepare(
        'INSERT INTO barang_keluar_detail (id_bk, id_barang, jumlah_keluar, satuan) VALUES (?, ?, ?, ?)'
    );
    $stmtStock = $pdo->prepare('UPDATE barang SET stok = stok - ? WHERE id_barang = ?');
    $stmtBarang = $pdo->query('SELECT id_barang, nama_barang, satuan, stok FROM barang ORDER BY id_barang');

    $barangRows = $stmtBarang->fetchAll(PDO::FETCH_ASSOC);
    if (!$barangRows) {
        throw new RuntimeException('Data barang kosong.');
    }

    $notesList = [
        'Pengeluaran untuk proyek renovasi.',
        'Permintaan lapangan proyek.',
        'Kebutuhan operasional gudang.',
        'Distribusi ke lokasi proyek.',
        'Pengambilan material untuk pekerjaan harian.',
        'Pemenuhan permintaan tim lapangan.',
    ];
    $declineNotes = [
        'Stok tidak mencukupi.',
        'Pengajuan tidak sesuai kebutuhan proyek.',
        'Dokumen permintaan belum lengkap.',
    ];

    /**
     * @param list<array{id_barang:string,jumlah:int,satuan:string}> $items
     */
    $createTransaction = function (
        string $tanggal,
        string $status,
        array $items,
        string $catatan
    ) use ($pdo, $today, $gudangId, $directorId, $stmtInsert, $stmtDetail, $stmtStock): int {
        $approvedBy = null;
        $approvedAt = null;
        $approvalNotes = null;

        if ($status === 'Approved') {
            $approvedBy = $directorId;
            $approvedAt = seeder_past_datetime(seeder_approval_date($today, $tanggal, mt_rand(1, 2)), 11, 0);
            $approvalNotes = 'Disetujui oleh Direktur.';
        } elseif ($status === 'Declined') {
            $approvedBy = $directorId;
            $approvedAt = seeder_past_datetime(seeder_approval_date($today, $tanggal, 1), 13, 0);
            $approvalNotes = 'Pengajuan ditolak oleh Direktur.';
        }

        $stmtInsert->execute([
            $tanggal,
            $catatan,
            $gudangId,
            $status,
            $approvedBy,
            $approvedAt,
            $approvalNotes,
        ]);
        $idBk = (int) $pdo->lastInsertId();

        foreach ($items as $item) {
            $stmtDetail->execute([$idBk, $item['id_barang'], $item['jumlah'], $item['satuan']]);
            if ($status === 'Approved') {
                $stmtStock->execute([$item['jumlah'], $item['id_barang']]);
            }
        }

        return $idBk;
    };

    $makeItems = function (bool $affectsStock, int $count) use ($pdo, $barangRows): array {
        $candidates = [];
        foreach ($barangRows as $barang) {
            $stmt = $pdo->prepare('SELECT stok FROM barang WHERE id_barang = ?');
            $stmt->execute([$barang['id_barang']]);
            $stok = (int) $stmt->fetchColumn();

            if ($affectsStock && $stok <= 30) {
                continue;
            }
            if ($stok <= 0) {
                continue;
            }

            $candidates[] = [
                'id_barang' => $barang['id_barang'],
                'satuan' => $barang['satuan'] ?: 'PCS',
                'stok' => $stok,
            ];
        }

        if (!$candidates) {
            return [];
        }

        $max = min($count, count($candidates));
        $pickedKeys = (array) array_rand($candidates, max(1, $max));
        $items = [];

        foreach ($pickedKeys as $key) {
            $candidate = $candidates[$key];
            $stok = $candidate['stok'];

            if ($affectsStock) {
                // Sisakan minimal 25 unit untuk transaksi historis.
                $available = $stok - 25;
                if ($available < 1) {
                    continue;
                }
                $maxQty = min(18, $available);
                $qty = mt_rand(min(3, $maxQty), $maxQty);
            } else {
                $maxQty = min(15, $stok);
                $qty = mt_rand(min(2, $maxQty), $maxQty);
            }

            $items[] = [
                'id_barang' => $candidate['id_barang'],
                'jumlah' => $qty,
                'satuan' => $candidate['satuan'],
            ];
        }

        return $items;
    };

    $approvedCount = 0;
    $pendingCount = 0;
    $declinedCount = 0;

    // Bulan-bulan lampau (11 bulan lalu s/d bulan lalu).
    $monthlyCounts = [
        11 => 1,
        10 => 2,
        9 => 1,
        8 => 2,
        7 => 2,
        6 => 1,
        5 => 3,
        4 => 2,
        3 => 2,
        2 => 1,
        1 => 3,
    ];

    foreach ($monthlyCounts as $monthsAgo => $count) {
        $dates = [];
        for ($i = 0; $i < $count; $i++) {
            $dates[] = seeder_random_date($today, $monthsAgo);
        }
        sort($dates);

        foreach ($dates as $tanggal) {
            $isDeclined = mt_rand(1, 100) <= 15;
            $status = $isDeclined ? 'Declined' : 'Approved';
            $items = $makeItems($status === 'Approved', mt_rand(1, 2));
            if (!$items) {
                continue;
            }

            $createTransaction(
                $tanggal,
                $status,
                $items,
                $isDeclined ? seeder_pick($declineNotes) : seeder_pick($notesList)
            );

            if ($status === 'Approved') {
                $approvedCount++;
            } else {
                $declinedCount++;
            }
        }
    }

    // Bulan berjalan: 2 Approved + 2 Pending (pending untuk approval dashboard).
    $dayOfMonth = (int) $today->format('j');
    $monthStart = $today->modify('first day of this month');

    $currentApprovedOffsets = [min(6, max(0, $dayOfMonth - 1)), min(3, max(0, $dayOfMonth - 1))];
    foreach ($currentApprovedOffsets as $offset) {
        $tanggal = $offset === 0 ? $todayStr : $monthStart->modify("+{$offset} day")->format('Y-m-d');
        if ($tanggal > $todayStr) {
            $tanggal = $todayStr;
        }

        $items = $makeItems(true, mt_rand(1, 2));
        if (!$items) {
            continue;
        }

        $createTransaction($tanggal, 'Approved', $items, seeder_pick($notesList));
        $approvedCount++;
    }

    $pendingDates = [
        $todayStr,
        $today->modify('-1 day')->format('Y-m-d'),
    ];
    foreach ($pendingDates as $tanggal) {
        if ($tanggal < $monthStart->format('Y-m-d')) {
            $tanggal = $todayStr;
        }
        $items = $makeItems(false, mt_rand(1, 2));
        if (!$items) {
            continue;
        }

        $createTransaction($tanggal, 'Pending', $items, seeder_pick($notesList));
        $pendingCount++;
    }

    // Adjustment terakhir: buat 5 item stok kritis (< 30) untuk dashboard.
    $lowStockTargets = [
        'JB0014' => 8,
        'JB0021' => 18,
        'JB0028' => 24,
        'JB0033' => 12,
        'JB0047' => 27,
    ];

    $stmtBarangById = $pdo->prepare('SELECT id_barang, satuan, stok FROM barang WHERE id_barang = ?');
    foreach ($lowStockTargets as $idBarang => $targetStok) {
        $stmtBarangById->execute([$idBarang]);
        $barang = $stmtBarangById->fetch(PDO::FETCH_ASSOC);
        if (!$barang) {
            continue;
        }

        $qty = (int) $barang['stok'] - $targetStok;
        if ($qty <= 0) {
            continue;
        }

        $createTransaction(
            $todayStr,
            'Approved',
            [[
                'id_barang' => $barang['id_barang'],
                'jumlah' => $qty,
                'satuan' => $barang['satuan'] ?: 'PCS',
            ]],
            'Penyesuaian distribusi proyek berjalan.'
        );
        $approvedCount++;
    }

    return [
        'approved' => $approvedCount,
        'pending' => $pendingCount,
        'declined' => $declinedCount,
    ];
}

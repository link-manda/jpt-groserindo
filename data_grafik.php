<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['Direktur', 'Staf Purchasing', 'Staf Gudang'], true)) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

require_once 'config/database.php';

$chart = $_GET['chart'] ?? '';

try {
    switch ($chart) {
        case 'tren_pembelian':
            $stmt = $pdo->query("
                SELECT DATE_FORMAT(tanggal_po, '%Y-%m') as periode,
                       DATE_FORMAT(tanggal_po, '%b %Y') as bulan,
                       COUNT(*) as total
                FROM purchase_orders
                WHERE tanggal_po >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                GROUP BY DATE_FORMAT(tanggal_po, '%Y-%m'), DATE_FORMAT(tanggal_po, '%b %Y')
                ORDER BY periode ASC
            ");
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode([
                'labels' => array_column($data, 'bulan'),
                'values' => array_column($data, 'total')
            ]);
            break;

        case 'supplier_distribusi':
            $stmt = $pdo->query("
                SELECT s.nama_supplier, COUNT(po.id_po) as total
                FROM suppliers s
                LEFT JOIN purchase_orders po ON s.id_supplier = po.id_supplier
                GROUP BY s.id_supplier
                ORDER BY total DESC
                LIMIT 10
            ");
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode([
                'labels' => array_column($data, 'nama_supplier'),
                'values' => array_column($data, 'total')
            ]);
            break;

        default:
            echo json_encode(['error' => 'Invalid chart type']);
    }
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}

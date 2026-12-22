<?php
// File: index.php
// Ini adalah file utama yang berfungsi sebagai router dan controller.

// Memulai session
session_start();

// Wajib login sebelum controller/aksi apa pun dijalankan
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Memanggil controller untuk menangani semua aksi form SEBELUM output HTML
require_once 'config/controller.php';

// Fungsi untuk mendapatkan halaman default berdasarkan role
function get_default_page($role)
{
    switch ($role) {
        case 'Direktur':
        case 'Staf Purchasing':
        case 'Staf Gudang':
            return 'dashboard';
        case 'Administrator IT':
            return 'pengguna';
        default:
            return 'unauthorized';
    }
}

// Peta hak akses halaman berdasarkan role (satu sumber otorisasi route)
$page_roles = [
    'dashboard' => ['Direktur', 'Staf Purchasing', 'Staf Gudang'],
    'approval-dashboard' => ['Direktur'],
    'barang' => ['Direktur', 'Staf Purchasing', 'Staf Gudang'],
    'supplier' => ['Direktur', 'Staf Purchasing'],
    'purchase-order' => ['Direktur', 'Staf Purchasing'],
    'po-detail' => ['Direktur', 'Staf Purchasing'],
    'delivery-order' => ['Direktur', 'Staf Gudang'],
    'bm-detail' => ['Direktur', 'Staf Gudang'],
    'barang-keluar' => ['Direktur', 'Staf Gudang'],
    'bk-detail' => ['Direktur', 'Staf Gudang'],
    'laporan' => ['Direktur'],
    'laporan-stok' => ['Direktur'],
    'laporan-po' => ['Direktur'],
    'laporan-penerimaan' => ['Direktur'],
    'laporan-barang-keluar' => ['Direktur'],
    'pengguna' => ['Administrator IT'],
    'unauthorized' => ['Direktur', 'Staf Purchasing', 'Staf Gudang', 'Administrator IT'],
];

// Mengambil halaman aktif saat ini dari URL
$page = isset($_GET['page']) ? $_GET['page'] : get_default_page($_SESSION['role']);

// Tolak akses halaman yang bukan hak role pengguna
if (isset($page_roles[$page]) && !in_array($_SESSION['role'], $page_roles[$page], true)) {
    header("Location: index.php?page=unauthorized");
    exit();
}

// Memasukkan file koneksi database
require_once 'config/database.php';

// Memasukkan header
include 'includes/header.php';

// Mengambil judul halaman untuk ditampilkan di header mobile
$page_title = ucwords(str_replace('-', ' ', $page));

?>

<body class="bg-gray-100">
    <div class="flex h-screen bg-gray-200">
        <?php
        // Memasukkan sidebar
        include 'includes/sidebar.php';
        ?>

        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- PEMBARUAN: Header khusus untuk mobile -->
            <header class="lg:hidden bg-white shadow-md p-4 flex justify-between items-center">
                <button id="btn-toggle-sidebar" class="text-gray-600 focus:outline-none">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                <h1 class="text-lg font-semibold text-gray-800"><?php echo $page_title; ?></h1>
                <div></div> <!-- Spacer -->
            </header>

            <!-- Main Content -->
            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100 p-6">
                <div id="page-content" class="container mx-auto">
                    <?php
                    // Logika routing sederhana (allowlist diambil dari peta role di atas)
                    $allowed_pages = array_keys($page_roles);

                    if (in_array($page, $allowed_pages)) {
                        $page_file = "pages/" . str_replace('-', '_', $page) . ".php";
                        if (file_exists($page_file)) {
                            include $page_file;
                        } else {
                            echo "<h1 class='text-2xl font-bold'>Error 404: Halaman tidak ditemukan.</h1>";
                        }
                    } else {
                        echo "<h1 class='text-2xl font-bold'>Error 404: Halaman tidak ditemukan.</h1>";
                    }
                    ?>
                </div>
            </main>
        </div>
    </div>

    <!-- PEMBARUAN: Overlay untuk latar belakang saat sidebar mobile aktif -->
    <div id="sidebar-overlay" class="hidden fixed inset-0 bg-black bg-opacity-50 z-30 lg:hidden"></div>

    <?php
    // Memasukkan footer
    include 'includes/footer.php';
    ?>

    <?php
    // Setelah section content, pastikan tidak ada script yang bentrok
    // Hapus atau komentari script lama yang mungkin masih ada
    // Pastikan tidak ada script inline yang inject onclick
    // Periksa bagian sebelum closing </body>
    ?>
</body>

</html>
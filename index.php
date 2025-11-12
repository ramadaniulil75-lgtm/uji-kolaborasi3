<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $nama = mysqli_real_escape_string($conn, $_POST['nama']);
                $nominal = floatval($_POST['nominal']);
                $sisa_hutang = floatval($_POST['sisa_hutang']);
                $status = mysqli_real_escape_string($conn, $_POST['status']);
                
                $sql = "INSERT INTO keuangan (nama, nominal, sisa_hutang, status) VALUES ('$nama', $nominal, $sisa_hutang, '$status')";
                if (mysqli_query($conn, $sql)) {
                    $success = "Data berhasil ditambahkan!";
                } else {
                    $error = "Error: " . mysqli_error($conn);
                }
                break;
                
            case 'update':
                $id = intval($_POST['id']);
                $nama = mysqli_real_escape_string($conn, $_POST['nama']);
                $nominal = floatval($_POST['nominal']);
                $sisa_hutang = floatval($_POST['sisa_hutang']);
                $status = mysqli_real_escape_string($conn, $_POST['status']);
                
                $sql = "UPDATE keuangan SET nama='$nama', nominal=$nominal, sisa_hutang=$sisa_hutang, status='$status' WHERE id=$id";
                if (mysqli_query($conn, $sql)) {
                    $success = "Data berhasil diupdate!";
                } else {
                    $error = "Error: " . mysqli_error($conn);
                }
                break;
                
            case 'delete':
                $id = intval($_POST['id']);
                $sql = "UPDATE keuangan SET status='Hapus' WHERE id=$id";
                if (mysqli_query($conn, $sql)) {
                    $success = "Status berhasil diubah menjadi Hapus!";
                } else {
                    $error = "Error: " . mysqli_error($conn);
                }
                break;
        }
    }
}

// Get edit data if edit mode
$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $result = mysqli_query($conn, "SELECT * FROM keuangan WHERE id=$edit_id");
    $edit_data = mysqli_fetch_assoc($result);
}

// Handle search
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Fetch all records with optional search
$where_clause = $search ? "WHERE nama LIKE '%$search%'" : "";
$sql = "SELECT * FROM keuangan $where_clause ORDER BY id DESC";
$result = mysqli_query($conn, $sql);

// Calculate totals
$total_nominal = 0;
$total_sisa_hutang = 0;
$total_lunas = 0;

$sql_totals = "SELECT SUM(nominal) as total_nominal, SUM(sisa_hutang) as total_sisa_hutang FROM keuangan WHERE status != 'Hapus'";
$result_totals = mysqli_query($conn, $sql_totals);
if ($result_totals && mysqli_num_rows($result_totals) > 0) {
    $totals = mysqli_fetch_assoc($result_totals);
    $total_nominal = $totals['total_nominal'] ?? 0;
    $total_sisa_hutang = $totals['total_sisa_hutang'] ?? 0;
    $total_lunas = $total_nominal - $total_sisa_hutang;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Keuangan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h3>Menu Navigasi</h3>
            <button class="sidebar-close" id="sidebar-close">&times;</button>
        </div>
        <div class="sidebar-content">
            <a href="#dashboard-section" class="sidebar-link" onclick="showSection('dashboard')">
                <span class="sidebar-icon">📊</span>
                Dashboard
            </a>
            <a href="#form-section" class="sidebar-link" onclick="showSection('form')">
                <span class="sidebar-icon">➕</span>
                Tambah Data
            </a>
            <a href="#summary-section" class="sidebar-link" onclick="showSection('summary')">
                <span class="sidebar-icon">📈</span>
                Ringkasan
            </a>
            <a href="#table-section" class="sidebar-link" onclick="showSection('table')">
                <span class="sidebar-icon">📋</span>
                Data Keuangan
            </a>
            <div class="sidebar-divider"></div>
            <a href="logout.php" class="sidebar-link logout-link">
                <span class="sidebar-icon">🚪</span>
                Logout
            </a>
        </div>
    </div>

    <!-- Overlay -->
    <div class="sidebar-overlay" id="sidebar-overlay"></div>

    <div class="container">
        <div class="header">
            <button class="menu-toggle" id="menu-toggle">
                <span class="menu-icon">☰</span>
            </button>
            <h1>Aplikasi Manajemen Keuangan</h1>
            <div class="user-info">
                <span>Selamat datang, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <a href="logout.php" class="btn btn-logout">Logout</a>
            </div>
        </div>
        
        <?php if (!$search): ?>
        <!-- Dashboard -->
        <div class="dashboard">
            <h2>Dashboard Keuangan</h2>
            <div class="dashboard-grid">
                <a href="#form-section" class="dashboard-card total-pinjaman">
                    <div class="card-icon">💰</div>
                    <div class="card-content">
                        <div class="card-title">Total Pinjaman</div>
                        <div class="card-value">Rp <?php echo number_format($total_nominal, 2, ',', '.'); ?></div>
                        <div class="card-progress">
                            <div class="card-progress-bar" style="--progress: 100%"></div>
                        </div>
                    </div>
                </a>
                <a href="#summary-section" class="dashboard-card total-sisa-hutang">
                    <div class="card-icon">📊</div>
                    <div class="card-content">
                        <div class="card-title">Total Sisa Hutang</div>
                        <div class="card-value">Rp <?php echo number_format($total_sisa_hutang, 2, ',', '.'); ?></div>
                        <?php
                        $hutang_percentage = $total_nominal > 0 ? ($total_sisa_hutang / $total_nominal) * 100 : 0;
                        ?>
                        <div class="card-progress">
                            <div class="card-progress-bar" style="--progress: <?php echo $hutang_percentage; ?>%"></div>
                        </div>
                    </div>
                </a>
                <a href="#table-section" class="dashboard-card total-lunas">
                    <div class="card-icon">✅</div>
                    <div class="card-content">
                        <div class="card-title">Total Lunas</div>
                        <div class="card-value">Rp <?php echo number_format($total_lunas, 2, ',', '.'); ?></div>
                        <?php
                        $lunas_percentage = $total_nominal > 0 ? ($total_lunas / $total_nominal) * 100 : 0;
                        ?>
                        <div class="card-progress">
                            <div class="card-progress-bar" style="--progress: <?php echo $lunas_percentage; ?>%"></div>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Form Input/Edit -->
        <div id="form-section" class="form-container">
            <h2><?php echo $edit_data ? 'Edit Data' : 'Tambah Data Baru'; ?></h2>
            <form method="POST" action="index.php">
                <input type="hidden" name="action" value="<?php echo $edit_data ? 'update' : 'add'; ?>">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="id" value="<?php echo $edit_data['id']; ?>">
                <?php endif; ?>

                <div class="form-group">
                    <input type="text" id="nama" name="nama" placeholder=" " value="<?php echo $edit_data ? htmlspecialchars($edit_data['nama']) : ''; ?>" required>
                    <label for="nama">Nama</label>
                </div>

                <div class="form-group">
                    <input type="number" id="nominal" name="nominal" step="0.01" placeholder=" " value="<?php echo $edit_data ? $edit_data['nominal'] : ''; ?>" required>
                    <label for="nominal">Nominal</label>
                </div>

                <div class="form-group">
                    <input type="number" id="sisa_hutang" name="sisa_hutang" step="0.01" placeholder=" " value="<?php echo $edit_data ? $edit_data['sisa_hutang'] : ''; ?>" required>
                    <label for="sisa_hutang">Sisa Hutang</label>
                </div>

                <div class="form-group">
                    <select id="status" name="status" required>
                        <option value="" <?php echo !$edit_data ? 'selected' : ''; ?> disabled hidden></option>
                        <option value="Belum" <?php echo ($edit_data && $edit_data['status'] == 'Belum') ? 'selected' : ''; ?>>Belum</option>
                        <option value="Hapus" <?php echo ($edit_data && $edit_data['status'] == 'Hapus') ? 'selected' : ''; ?>>Sudah</option>
                    </select>
                    <label for="status">Status</label>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?php echo $edit_data ? 'Update' : 'Tambah'; ?></button>
                    <?php if ($edit_data): ?>
                        <a href="index.php" class="btn btn-secondary">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Summary Section -->
        <div id="summary-section" class="summary-container">
            <h2>Ringkasan Keuangan</h2>
            <div class="summary-grid">
                <div class="summary-item">
                    <div class="summary-label">Total Pinjaman</div>
                    <div class="summary-value">Rp <?php echo number_format($total_nominal, 2, ',', '.'); ?></div>
                </div>
                <div class="summary-item">
                    <div class="summary-label">Total Sisa Hutang</div>
                    <div class="summary-value">Rp <?php echo number_format($total_sisa_hutang, 2, ',', '.'); ?></div>
                </div>
                <div class="summary-item">
                    <div class="summary-label">Total Lunas</div>
                    <div class="summary-value">Rp <?php echo number_format($total_lunas, 2, ',', '.'); ?></div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Search Bar -->
        <div class="search-container">
            <form method="GET" action="index.php" class="search-form">
                <input type="text" name="search" placeholder="Cari berdasarkan nama..." value="<?php echo htmlspecialchars($search); ?>" class="search-input">
                <button type="submit" class="btn btn-primary">Cari</button>
                <?php if ($search): ?>
                    <a href="index.php" class="btn btn-secondary">Tampilkan Semua</a>
                <?php endif; ?>
            </form>
            <?php if ($search): ?>
                <div class="search-info">
                    <p>🔍 Menampilkan hasil pencarian untuk: <strong>"<?php echo htmlspecialchars($search); ?>"</strong></p>
                    <p>Ditemukan: <strong><?php echo mysqli_num_rows($result); ?> data</strong></p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Data Table -->
        <div id="table-section" class="table-container">
            <h2>Daftar Keuangan <?php echo $search ? "(Pencarian: '$search')" : ''; ?></h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama</th>
                        <th>Nominal</th>
                        <th>Sisa Hutang</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($result) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr class="<?php echo $row['status'] == 'Hapus' ? 'status-hapus' : ''; ?>">
                                <td><?php echo $row['id']; ?></td>
                                <td><?php echo htmlspecialchars($row['nama']); ?></td>
                                <td>Rp <?php echo number_format($row['nominal'], 2, ',', '.'); ?></td>
                                <td>Rp <?php echo number_format($row['sisa_hutang'], 2, ',', '.'); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $row['status'] == 'Belum' ? 'belum' : 'lunas'; ?>">
                                        <?php echo $row['status'] == 'Belum' ? 'Belum Lunas' : 'Lunas'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                <td class="actions">
                                    <a href="index.php?edit=<?php echo $row['id']; ?>" class="btn btn-edit" title="Edit">
                                        <i class="icon-edit">✏️</i>
                                    </a>
                                    <?php if ($row['status'] != 'Hapus'): ?>
                                        <form method="POST" action="index.php" style="display: inline;" onsubmit="return confirm('Yakin ingin menghapus data ini?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                            <button type="submit" class="btn btn-delete" title="Hapus">
                                                <i class="icon-delete">🗑️</i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center;">Tidak ada data</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // Sidebar functionality
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebar-overlay');
        const menuToggle = document.getElementById('menu-toggle');
        const sidebarClose = document.getElementById('sidebar-close');

        // Toggle sidebar
        menuToggle.addEventListener('click', () => {
            sidebar.classList.add('active');
            sidebarOverlay.classList.add('active');
        });

        // Close sidebar
        sidebarClose.addEventListener('click', () => {
            sidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');
        });

        sidebarOverlay.addEventListener('click', () => {
            sidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');
        });

        // Section navigation
        function showSection(sectionName) {
            // Close sidebar
            sidebar.classList.remove('active');
            sidebarOverlay.classList.remove('active');

            // If in search mode, clear search first
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('search')) {
                window.location.href = 'index.php';
                return;
            }

            // Scroll to section
            const section = document.getElementById(sectionName + '-section');
            if (section) {
                section.scrollIntoView({ behavior: 'smooth' });
            }
        }

        // Add back button to sections (except dashboard)
        const sections = ['form-section', 'summary-section', 'table-section'];
        sections.forEach(sectionId => {
            const section = document.getElementById(sectionId);
            if (section) {
                const backButton = document.createElement('button');
                backButton.className = 'btn btn-secondary back-btn';
                backButton.innerHTML = '⬅️ Kembali ke Dashboard';
                backButton.onclick = () => window.location.href = 'index.php';
                section.insertBefore(backButton, section.firstChild);
            }
        });
    </script>
</body>
</html>
<?php mysqli_close($conn); ?>

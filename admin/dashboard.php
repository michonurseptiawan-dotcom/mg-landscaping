<?php
/* ==================================================
DATABASE CONNECTION & SESSION
================================================== */
require_once "../config/database.php";
session_start();
if (!isset($_SESSION["admin_username"])) {
    header("Location: login.php");
    exit;
}

/* ==================================================
HANDLE PROJECT SEARCH & FILTER (GET REQUEST)
================================================== */
$search_query = isset($_GET["search"]) ? trim($_GET["search"]) : "";
$from_date = isset($_GET["from_date"]) ? $_GET["from_date"] : "";
$to_date = isset($_GET["to_date"]) ? $_GET["to_date"] : "";

/* ==================================================
FETCH PROJECTS
================================================== */
$sql = "SELECT * FROM tb_projects WHERE 1=1";
$params = [];
$types = "";

if (!empty($search_query)) {
    $sql .= " AND (project_name LIKE ? OR client_name LIKE ? OR location LIKE ?)";
    $search_param = "%" . $search_query . "%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

if (!empty($from_date)) {
    $sql .= " AND start_date >= ?";
    $params[] = $from_date;
    $types .= "s";
}

if (!empty($to_date)) {
    $sql .= " AND start_date <= ?";
    $params[] = $to_date;
    $types .= "s";
}

$sql .= " ORDER BY start_date DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$projects = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | MG Landscaping</title>
    <link rel="stylesheet" href="admin-style.css">
    <!-- Font Awesome untuk Icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* =========================================
           CARD BACKGROUND UNTUK TABEL PROJECT
        ========================================== */
        .project-table-card {
            background-color: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
            margin-top: 20px;
        }

        /* =========================================
           ROW YANG BISA DIKLIK (CLICKABLE ROW)
        ========================================== */
        .clickable-row {
            cursor: pointer;
            transition: background-color 0.2s ease;
        }

        .clickable-row:hover {
            background-color: #f0f4ec !important;
        }

        /* Nama project tidak perlu lagi jadi link biru, karena seluruh baris bisa diklik */
        .clickable-row td:first-child {
            font-weight: bold;
            color: #263326;
        }

        /* Tombol action tidak boleh terpengaruh klik baris */
        .action-btn {
            pointer-events: auto !important;
            position: relative;
            z-index: 2;
        }
    </style>
</head>
<body>

<div class="dashboard-container">
    <!-- =========================================
         HEADER + NAVBAR
    ========================================== -->
    <div class="dashboard-header">
        <div>
            <h1>MG Landscaping</h1>
            <p>Welcome, <?php echo htmlspecialchars($_SESSION["admin_username"]); ?></p>
        </div>
        <nav class="horizontal-nav">
            <a href="dashboard.php" class="nav-link active">Projects</a>
            <a href="general-journal.php" class="nav-link">General Journal</a>
            <a href="coa.php" class="nav-link">COA</a>
            <div class="nav-dropdown">
                <a href="#" class="nav-link">Reports ▾</a>
                <div class="dropdown-content">
                    <a href="general-ledger.php">General Ledger</a>
                    <a href="trial-balance.php">Trial Balance</a>
                    <a href="profit-loss.php">Profit & Loss</a>
                    <a href="cash-flow.php">Cash Flow</a>
                </div>
            </div>
            <a href="logout.php" class="nav-link logout-link">Logout</a>
        </nav>
    </div>

    <!-- Notifikasi Sukses/Error -->
    <?php if (isset($_GET["success"])): ?>
        <div class="alert alert-success">✅ <?php echo htmlspecialchars($_GET["success"]); ?></div>
    <?php endif; ?>
    <?php if (isset($_GET["error"])): ?>
        <div class="alert alert-error">❌ <?php echo htmlspecialchars($_GET["error"]); ?></div>
    <?php endif; ?>

    <!-- =========================================
         PROJECTS HEADER (Judul + Add Project di Kanan)
    ========================================== -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2 style="margin: 0;">Projects</h2>
        <button type="button" class="add-project-button" onclick="openAddProjectModal()" style="border: none; cursor: pointer;">+ Add Project</button>
    </div>

    <!-- Search & Filter Form (COMPACT SATU BARIS) -->
    <div style="margin-bottom: 20px;">
        <form method="GET" action="dashboard.php" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
            <!-- Search -->
            <input type="text" name="search" placeholder="Search project name..." value="<?php echo htmlspecialchars($search_query); ?>" 
                style="padding: 10px 12px; border: 1px solid #d5d8d1; border-radius: 8px; font-size: 14px; outline: none; background-color: white; width: 220px;">
            <button type="submit" class="filter-button" style="background-color: #6c757d;">Search</button>
            
            <!-- From Date -->
            <span style="font-weight: bold; color: #263326; font-size: 14px;">From</span>
            <input type="date" name="from_date" value="<?php echo $from_date; ?>" 
                style="padding: 10px 12px; border: 1px solid #d5d8d1; border-radius: 8px; font-size: 14px; outline: none; background-color: white;">
            
            <!-- To Date -->
            <span style="font-weight: bold; color: #263326; font-size: 14px;">To</span>
            <input type="date" name="to_date" value="<?php echo $to_date; ?>" 
                style="padding: 10px 12px; border: 1px solid #d5d8d1; border-radius: 8px; font-size: 14px; outline: none; background-color: white;">
            
            <!-- Filter Button -->
            <button type="submit" class="filter-button" style="background-color: #6c757d;">Filter</button>
            
            <!-- Clear Button (Muncul jika ada filter aktif) -->
            <?php if (!empty($search_query) || !empty($from_date) || !empty($to_date)): ?>
                <a href="dashboard.php" class="filter-button" style="background-color: #e74c3c; text-decoration: none; display: inline-flex; align-items: center; padding: 10px 16px;">
                    <i class="fa-solid fa-xmark" style="margin-right: 5px;"></i> Clear
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- =========================================
         PROJECTS TABLE (DENGAN CARD PUTIH)
    ========================================== -->
    <?php if (count($projects) > 0): ?>
        <div class="project-table-card">
            <table>
                <thead>
                    <tr>
                        <th style="width: 25%;">Project Name</th>
                        <th style="width: 15%;">Client</th>
                        <th style="width: 20%;">Location</th>
                        <th style="width: 15%;">Start Date</th>
                        <th style="width: 10%;">Status</th>
                        <th style="width: 15%;" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($projects as $p): ?>
                        <!-- SELURUH BARIS BISA DIKLIK -->
                        <tr class="clickable-row" onclick="window.location.href='project-detail.php?id=<?php echo $p['id']; ?>'">
                            <td><?php echo htmlspecialchars($p["project_name"]); ?></td>
                            <td><?php echo htmlspecialchars($p["client_name"]); ?></td>
                            <td><?php echo htmlspecialchars($p["location"]); ?></td>
                            <td><?php echo date("d M Y", strtotime($p["start_date"])); ?></td>
                            <td>
                                <?php if ($p["status"] === "Ongoing"): ?>
                                    <span class="status status-ongoing">Ongoing</span>
                                <?php else: ?>
                                    <span class="status status-completed">Completed</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <!-- Tombol Detail (Mata) - TIDAK TERPENGARUH KLIK BARIS -->
                                <button type="button" class="action-btn action-btn-sm detail-btn" 
                                    onclick="event.stopPropagation(); window.location.href='project-detail.php?id=<?php echo $p['id']; ?>'" 
                                    title="View Detail">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                                
                                <!-- Tombol Edit (Pensil) - TIDAK TERPENGARUH KLIK BARIS -->
                                <button type="button" class="action-btn action-btn-sm edit-btn" 
                                    onclick="event.stopPropagation(); openEditProjectModal(<?php echo $p['id']; ?>)" 
                                    title="Edit Project">
                                    <i class="fa-regular fa-pen-to-square"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="project-table-card">
            <div class="alert alert-success" style="margin: 0; text-align: center;">
                No projects found matching your criteria.
            </div>
        </div>
    <?php endif; ?>

</div> <!-- End Dashboard Container -->

<!-- =========================================
     MODAL DETAIL JURNAL (Existing)
========================================== -->
<div id="journalDetailModal" class="modal-overlay" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Journal Detail</h3>
            <button type="button" class="modal-close" onclick="closeJournalDetail()">✕</button>
        </div>
        <div id="journalDetailContent" class="modal-body">
            <p>Loading...</p>
        </div>
    </div>
</div>

<!-- =========================================
     MODAL EDIT TRANSAKSI PROYEK (Existing)
========================================== -->
<div id="editTransactionModal" class="modal-overlay modal-overlay-stacked" style="display: none;">
    <div class="modal-content modal-content-stacked">
        <div class="modal-header">
            <h3>Edit Transaction</h3>
            <button type="button" class="modal-close" onclick="closeEditPopup()">✕</button>
        </div>
        <div id="editTransactionContent" class="modal-body">
            <p>Loading...</p>
        </div>
    </div>
</div>

<!-- =========================================
     MODAL EDIT JURNAL MANUAL (Existing)
========================================== -->
<div id="editManualJournalModal" class="modal-overlay modal-overlay-stacked" style="display: none;">
    <div class="modal-content modal-content-stacked" style="max-width: 700px;">
        <div class="modal-header">
            <h3>Edit Manual Journal</h3>
            <button type="button" class="modal-close" onclick="closeManualEditPopup()">✕</button>
        </div>
        <div id="editManualJournalContent" class="modal-body">
            <p>Loading...</p>
        </div>
    </div>
</div>

<!-- =========================================
     MODAL EDIT PROJECT (BARU)
========================================== -->
<div id="editProjectModal" class="modal-overlay" style="display: none;">
    <div class="modal-content modal-content-stacked" style="max-width: 750px;">
        <div class="modal-header">
            <h3>Edit Project</h3>
            <button type="button" class="modal-close" onclick="closeEditProjectModal()">✕</button>
        </div>
        <div id="editProjectModalBody" class="modal-body">
            <p style="text-align: center; color: #687068;">Loading form...</p>
        </div>
    </div>
</div>

<!-- Script untuk Modal Detail Jurnal & Edit Transaksi (Existing) -->
<script src="journal-list.js"></script>
<script src="journal-manual.js"></script>

<!-- =========================================
     SCRIPT KHUSUS MODAL EDIT PROJECT (BARU)
========================================== -->
<script>
    // Fungsi untuk membuka modal dan memuat form via AJAX
    function openEditProjectModal(projectId) {
        const modal = document.getElementById("editProjectModal");
        const modalBody = document.getElementById("editProjectModalBody");
        
        // Tampilkan modal dengan status loading
        modal.style.display = "flex";
        modalBody.innerHTML = '<p style="text-align: center; color: #687068; padding: 20px;">Loading form...</p>';

        // Ambil form dari file get-project-edit-form.php
        fetch('get-project-edit-form.php?project_id=' + projectId)
            .then(response => response.text())
            .then(html => {
                modalBody.innerHTML = html;
            })
            .catch(error => {
                modalBody.innerHTML = '<p style="color: red; text-align: center;">Error loading form.</p>';
                console.error('Error:', error);
            });
    }

    // Fungsi untuk menutup modal
    function closeEditProjectModal() {
        document.getElementById("editProjectModal").style.display = "none";
    }

    // Tutup modal jika user klik di area gelap (luar modal)
    window.onclick = function(event) {
        const modal = document.getElementById("editProjectModal");
        if (event.target === modal) {
            closeEditProjectModal();
        }
    }
</script>

<!-- =========================================
     MODAL ADD PROJECT
========================================== -->
<div id="addProjectModal" class="modal-overlay" style="display: none;">
    <div class="modal-content modal-content-stacked" style="max-width: 750px;"> <!-- Lebar 750px biar persegi panjang -->
        <div class="modal-header">
            <h3>Add New Project</h3>
            <button type="button" class="modal-close" onclick="closeAddProjectModal()">✕</button>
        </div>
        <div id="addProjectModalBody" class="modal-body">
            <p style="text-align: center; color: #687068;">Loading form...</p>
        </div>
    </div>
</div>

<script>
    // Fungsi untuk membuka modal Add Project
    function openAddProjectModal() {
        const modal = document.getElementById("addProjectModal");
        const modalBody = document.getElementById("addProjectModalBody");
        
        modal.style.display = "flex";
        modalBody.innerHTML = '<p style="text-align: center; color: #687068; padding: 20px;">Loading form...</p>';

        fetch('get-add-project-form.php')
            .then(response => response.text())
            .then(html => {
                modalBody.innerHTML = html;
            })
            .catch(error => {
                modalBody.innerHTML = '<p style="color: red; text-align: center;">Error loading form.</p>';
            });
    }

    function closeAddProjectModal() {
        document.getElementById("addProjectModal").style.display = "none";
    }

    // Tutup modal jika klik di luar area
    window.onclick = function(event) {
        const addModal = document.getElementById("addProjectModal");
        if (event.target === addModal) {
            closeAddProjectModal();
        }
    }
</script>

</body>
</html>
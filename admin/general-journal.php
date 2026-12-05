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
HANDLE POST REQUEST (SAVE MANUAL JOURNAL)
================================================== */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_journal"])) {
    $journal_date = $_POST["journal_date"];
    $description = trim($_POST["description"]);
    $accounts = $_POST["account_id"];
    $debits = $_POST["debit"];
    $credits = $_POST["credit"];

    // Hitung total
    $total_debit = 0;
    $total_credit = 0;
    foreach ($debits as $d) $total_debit += (float) $d;
    foreach ($credits as $c) $total_credit += (float) $c;

    if ($total_debit == $total_credit && $total_debit > 0 && !empty($description)) {
        // Generate journal no
        $journal_no = "JM-" . date("Ymd") . "-" . rand(100, 999);
        
        // Insert header
        $stmt = $conn->prepare(
            "INSERT INTO tb_journal_headers (journal_no, date, description, reference, source, status, total_debit, total_credit) 
            VALUES (?, ?, ?, ?, 'Manual', 'Draft', ?, ?)"
        );
        $stmt->bind_param("ssssdd", $journal_no, $journal_date, $description, "", $total_debit, $total_credit);
        $stmt->execute();
        $journal_id = $conn->insert_id;

        // Insert lines
        $line_stmt = $conn->prepare("INSERT INTO tb_journal_lines (journal_header_id, account_id, debit, credit) VALUES (?, ?, ?, ?)");
        for ($i = 0; $i < count($accounts); $i++) {
            $acc_id = (int) $accounts[$i];
            $debit_val = !empty($debits[$i]) ? (float) $debits[$i] : 0;
            $credit_val = !empty($credits[$i]) ? (float) $credits[$i] : 0;
            if ($debit_val == 0 && $credit_val == 0) continue;
            $line_stmt->bind_param("iidd", $journal_id, $acc_id, $debit_val, $credit_val);
            $line_stmt->execute();
        }

        $success_msg = "✅ Manual journal saved successfully!";
    } else {
        $error_msg = "❌ Journal must be balanced and have at least one line.";
    }
}

/* ==================================================
HANDLE POST REQUEST (POST JOURNAL)
================================================== */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["post_journal_id"])) {
    $post_id = (int) $_POST["post_journal_id"];
    $stmt = $conn->prepare("UPDATE tb_journal_headers SET status = 'Posted' WHERE id = ? AND status = 'Draft'");
    $stmt->bind_param("i", $post_id);
    $stmt->execute();
    $success_msg = "✅ Journal posted successfully!";
}

/* ==================================================
HANDLE FILTER (GET REQUEST)
================================================== */
$from_date = isset($_GET["from_date"]) ? $_GET["from_date"] : '';
$to_date = isset($_GET["to_date"]) ? $_GET["to_date"] : '';
$filter_source = isset($_GET["source"]) ? $_GET["source"] : '';

/* ==================================================
FETCH JOURNAL LIST
================================================== */
$sql = "
    SELECT * FROM tb_journal_headers 
    WHERE 1=1
";
$params = [];
$types = "";

if (!empty($from_date)) {
    $sql .= " AND date >= ?";
    $params[] = $from_date;
    $types .= "s";
}
if (!empty($to_date)) {
    $sql .= " AND date <= ?";
    $params[] = $to_date;
    $types .= "s";
}
if (!empty($filter_source)) {
    $sql .= " AND source = ?";
    $params[] = $filter_source;
    $types .= "s";
}

$sql .= " ORDER BY date DESC, id DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$journals = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

/* ==================================================
HITUNG GRAND TOTAL (Untuk Footer Tabel)
================================================== */
$grand_total_debit = 0;
$grand_total_credit = 0;
foreach ($journals as $j) {
    $grand_total_debit += (float) $j["total_debit"];
    $grand_total_credit += (float) $j["total_credit"];
}

/* ==================================================
FETCH ACCOUNTS (Untuk Dropdown)
================================================== */
$accounts_result = $conn->query("SELECT id, account_code, account_name, category FROM tb_chart_of_accounts ORDER BY account_code ASC");
$accounts_list = $accounts_result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>General Journal | MG Landscaping</title>
    <link rel="stylesheet" href="admin-style.css">
    <!-- Font Awesome untuk Icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<div class="dashboard-container">
    <!-- =========================================
         HEADER + NAVBAR
    ========================================== -->
    <div class="dashboard-header">
        <div>
            <h1>General Journal</h1>
            <p>Record and manage all journal entries</p>
        </div>
        <nav class="horizontal-nav">
            <a href="dashboard.php" class="nav-link">Projects</a>
            <a href="general-journal.php" class="nav-link active">General Journal</a>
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

    <!-- Notifikasi -->
    <?php if (isset($success_msg)): ?>
        <div class="alert alert-success"><?php echo $success_msg; ?></div>
    <?php endif; ?>
    <?php if (isset($error_msg)): ?>
        <div class="alert alert-error"><?php echo $error_msg; ?></div>
    <?php endif; ?>

    <!-- =========================================
         FORM INPUT JURNAL MANUAL (COMPACT)
    ========================================== -->
    <div class="project-header" style="margin-top: 10px; margin-bottom: 15px;">
        <h2>Input Manual Journal</h2>
    </div>

    <div class="journal-table-container" style="padding: 20px;">
        <form method="POST" action="general-journal.php" id="manualJournalForm">
            <!-- Baris 1: Date & Reference (2 kolom) -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                <div>
                    <label style="font-size: 13px; font-weight: bold; color: #263326; display: block; margin-bottom: 5px;">Date *</label>
                    <input type="date" name="journal_date" required 
                        style="width: 100%; padding: 8px 10px; border: 1px solid #d5d8d1; border-radius: 6px; font-size: 13px; outline: none;">
                </div>
                <div>
                    <label style="font-size: 13px; font-weight: bold; color: #263326; display: block; margin-bottom: 5px;">Reference (Optional)</label>
                    <input type="text" name="reference" placeholder="INV-001" 
                        style="width: 100%; padding: 8px 10px; border: 1px solid #d5d8d1; border-radius: 6px; font-size: 13px; outline: none;">
                </div>
            </div>

            <!-- Baris 2: Description (full width, 1 baris) -->
            <div style="margin-bottom: 15px;">
                <label style="font-size: 13px; font-weight: bold; color: #263326; display: block; margin-bottom: 5px;">Description *</label>
                <input type="text" name="description" required placeholder="e.g. Office Supplies Purchase" 
                    style="width: 100%; padding: 8px 10px; border: 1px solid #d5d8d1; border-radius: 6px; font-size: 13px; outline: none;">
            </div>

            <!-- Journal Lines Header -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <h3 style="font-size: 14px; margin: 0; color: #263326;">Journal Lines</h3>
                <button type="button" class="add-row-button" onclick="addJournalRow()" style="padding: 5px 12px; font-size: 12px;">
                    + Add Row
                </button>
            </div>

            <!-- Journal Lines Table (Compact) -->
            <table id="journalLinesTable" style="margin-bottom: 10px;">
                <thead>
                    <tr>
                        <th style="width: 50%; padding: 8px 10px;">Account</th>
                        <th style="width: 22%; padding: 8px 10px;" class="text-right">Debit</th>
                        <th style="width: 22%; padding: 8px 10px;" class="text-right">Credit</th>
                        <th style="width: 6%; padding: 8px 10px;"></th>
                    </tr>
                </thead>
                <tbody id="journalLinesBody">
                    <!-- Baris akan ditambahkan via JS -->
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td class="text-right" style="padding: 8px 10px;"><strong>Total</strong></td>
                        <td id="totalDebit" class="text-right" style="padding: 8px 10px;"><strong>Rp 0</strong></td>
                        <td id="totalCredit" class="text-right" style="padding: 8px 10px;"><strong>Rp 0</strong></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>

            <!-- Balance Status -->
            <div id="balanceStatus" class="balance-status unbalanced" style="margin-bottom: 15px; padding: 8px 12px; font-size: 13px;">
                ⚠️ Please add at least one journal line
            </div>

            <!-- Tombol Simpan -->
            <div style="display: flex; justify-content: flex-end;">
                <button type="submit" name="save_journal" id="saveJournalBtn" class="save-button" disabled style="padding: 8px 20px; font-size: 13px;">
                    Save Journal
                </button>
            </div>
        </form>
    </div>

    <!-- =========================================
         FILTER PERIODE (HORIZONTAL COMPACT)
    ========================================== -->
    <div class="project-tools" style="margin-top: 30px; margin-bottom: 20px; justify-content: space-between; align-items: flex-end;">
        <!-- Grup Kiri: Tanggal + Source + Show -->
        <form method="GET" action="general-journal.php" style="display: flex; align-items: flex-end; gap: 10px; flex-wrap: wrap;">
            <div style="display: flex; flex-direction: column; gap: 5px;">
                <label for="from_date" style="font-size: 13px; font-weight: bold; color: #263326;">From Date</label>
                <input type="date" name="from_date" id="from_date" value="<?php echo $from_date; ?>" 
                    style="padding: 10px 12px; border: 1px solid #d5d8d1; border-radius: 8px; font-size: 14px; outline: none; background-color: white;">
            </div>
            <div style="display: flex; flex-direction: column; gap: 5px;">
                <label for="to_date" style="font-size: 13px; font-weight: bold; color: #263326;">To Date</label>
                <input type="date" name="to_date" id="to_date" value="<?php echo $to_date; ?>" 
                    style="padding: 10px 12px; border: 1px solid #d5d8d1; border-radius: 8px; font-size: 14px; outline: none; background-color: white;">
            </div>
            <div style="display: flex; flex-direction: column; gap: 5px;">
                <label for="source" style="font-size: 13px; font-weight: bold; color: #263326;">Source</label>
                <select name="source" id="source" 
                    style="padding: 10px 12px; border: 1px solid #d5d8d1; border-radius: 8px; font-size: 14px; outline: none; background-color: white;">
                    <option value="">-- All Sources --</option>
                    <option value="Auto-Project" <?php echo $filter_source == 'Auto-Project' ? 'selected' : ''; ?>>Auto-Project</option>
                    <option value="Manual" <?php echo $filter_source == 'Manual' ? 'selected' : ''; ?>>Manual</option>
                </select>
            </div>
            <button type="submit" class="filter-button">Show Journals</button>
        </form>
        
        <!-- Grup Kanan: Export Report (mojok kanan) -->
        <button type="button" class="filter-button" onclick="exportJournal()" style="background-color: #2980b9;">
            <i class="fa-solid fa-print"></i> Export Report
        </button>
    </div>

    <!-- =========================================
         JOURNAL LIST TABLE
    ========================================== -->
    <div class="project-header" style="margin-top: 10px;">
        <h2>Journal List</h2>
        <p style="color: #687068;">
            <?php 
            if (!empty($from_date) || !empty($to_date)) {
                echo "Period: " . date("d M Y", strtotime($from_date ?: date("Y-m-d"))) . " to " . date("d M Y", strtotime($to_date ?: date("Y-m-d")));
            } else {
                echo "Showing all journal entries";
            }
            ?>
        </p>
    </div>

    <?php if (count($journals) > 0): ?>
        <div class="journal-table-container">
            <table>
                <thead>
                    <tr>
                        <th style="width: 18%;">Journal No</th>
                        <th style="width: 12%;">Date</th>
                        <th style="width: 25%;">Description</th>
                        <th style="width: 10%;">Source</th>
                        <th style="width: 10%;">Status</th>
                        <!-- Header Rata Tengah dengan (Rp) di bawahnya -->
                        <th class="text-center" style="width: 10%;">
                            Debit<br>
                            <span style="font-size: 11px; font-weight: normal; color: #687068;">(Rp)</span>
                        </th>
                        <th class="text-center" style="width: 10%;">
                            Credit<br>
                            <span style="font-size: 11px; font-weight: normal; color: #687068;">(Rp)</span>
                        </th>
                        <th style="width: 5%;" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($journals as $j): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($j["journal_no"]); ?></strong></td>
                            <td><?php echo date("d M Y", strtotime($j["date"])); ?></td>
                            <td><?php echo htmlspecialchars($j["description"]); ?></td>
                            <td>
                                <span class="source-badge <?php echo $j["source"] === "Auto-Project" ? "source-project" : "source-manual"; ?>">
                                    <?php echo htmlspecialchars($j["source"]); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($j["status"] === "Posted"): ?>
                                    <span class="status status-ongoing">Posted</span>
                                <?php else: ?>
                                    <span class="status status-draft">Draft</span>
                                <?php endif; ?>
                            </td>
                            <!-- Data Rata Kanan, Tanpa "Rp" -->
                            <td class="text-right"><?php echo number_format($j["total_debit"], 0, ',', '.'); ?></td>
                            <td class="text-right"><?php echo number_format($j["total_credit"], 0, ',', '.'); ?></td>
                            <td class="text-center">
                                <div class="action-buttons">
                                    <!-- Tombol Detail (Mata) -->
                                    <button type="button" class="action-btn action-btn-sm detail-btn" onclick="showJournalDetail(<?php echo $j['id']; ?>)" title="View Detail">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                    <?php if ($j["status"] === "Draft"): ?>
                                        <!-- Tombol Post (Upload) -->
                                        <form method="POST" action="general-journal.php" style="display: inline;">
                                            <input type="hidden" name="post_journal_id" value="<?php echo $j['id']; ?>">
                                            <button type="submit" class="action-btn action-btn-sm post-btn" title="Post Journal" onclick="return confirm('Post this journal?')">
                                                <i class="fa-solid fa-arrow-up-from-bracket"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <!-- FOOTER: Total Debit & Credit -->
                <tfoot>
                    <tr class="total-row">
                        <td colspan="5" class="text-right"><strong>Total</strong></td>
                        <td class="text-right"><strong><?php echo number_format($grand_total_debit, 0, ',', '.'); ?></strong></td>
                        <td class="text-right"><strong><?php echo number_format($grand_total_credit, 0, ',', '.'); ?></strong></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-success" style="margin-top: 30px; text-align: center;">
            No journals found for the selected filters.
        </div>
    <?php endif; ?>

</div>

<!-- =========================================
     MODAL DETAIL JURNAL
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
     MODAL EDIT TRANSAKSI PROYEK (STACKED)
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
     MODAL EDIT JURNAL MANUAL (STACKED)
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

<!-- Pass data akun ke JavaScript (key sudah di-map jadi code/name/category) -->
<script>
    const accountsData = <?php 
        $acc_array = [];
        foreach ($accounts_list as $acc) {
            $acc_array[] = [
                "id" => $acc["id"],
                "code" => $acc["account_code"],
                "name" => $acc["account_name"],
                "category" => $acc["category"]
            ];
        }
        echo json_encode($acc_array);
    ?>;
</script>

<!-- Script untuk Modal Detail Jurnal -->
<script src="journal-list.js"></script>

<!-- Script untuk Form Jurnal Manual -->
<script src="journal-manual.js"></script>

<script>
function exportJournal() {
    // Ambil nilai filter saat ini
    const fromDate = document.getElementById('from_date').value;
    const toDate = document.getElementById('to_date').value;
    const source = document.getElementById('source').value;
    
    // Bangun URL dengan parameter
    let url = 'export-general-journal.php?';
    if (fromDate) url += 'from_date=' + fromDate + '&';
    if (toDate) url += 'to_date=' + toDate + '&';
    if (source) url += 'source=' + source;
    
    // Buka di tab baru
    window.open(url, '_blank');
}
</script>

</body>
</html>
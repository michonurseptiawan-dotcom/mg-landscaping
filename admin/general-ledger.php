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
HANDLE FILTER (GET REQUEST)
================================================== */
$from_date = isset($_GET["from_date"]) ? $_GET["from_date"] : date("Y-m-01");
$to_date = isset($_GET["to_date"]) ? $_GET["to_date"] : date("Y-m-d");
$selected_account = isset($_GET["account_id"]) ? $_GET["account_id"] : '';

/* ==================================================
FETCH ALL ACCOUNTS (Untuk Dropdown)
================================================== */
$accounts_result = $conn->query("SELECT id, account_code, account_name, category FROM tb_chart_of_accounts ORDER BY account_code ASC");
$accounts_list = $accounts_result->fetch_all(MYSQLI_ASSOC);

/* ==================================================
FETCH GENERAL LEDGER DATA
================================================== */
// Query untuk mengambil semua journal lines yang Posted dalam rentang tanggal
$sql = "
    SELECT 
        h.id AS journal_id,
        h.date,
        h.description AS journal_description,
        h.journal_no,
        h.source,
        l.id AS line_id,
        l.account_id,
        l.debit,
        l.credit
    FROM tb_journal_lines l
    INNER JOIN tb_journal_headers h ON l.journal_header_id = h.id
    WHERE h.status = 'Posted'
    AND h.date >= ? AND h.date <= ?
    ORDER BY l.account_id ASC, h.date ASC, h.id ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $from_date, $to_date);
$stmt->execute();
$result = $stmt->get_result();

// Group data per akun
$ledger_data = []; // [account_id => [lines...]]
while ($row = $result->fetch_assoc()) {
    $acc_id = $row['account_id'];
    // Jika user pilih akun spesifik, filter di sini
    if (!empty($selected_account) && $acc_id != $selected_account) continue;
    
    $ledger_data[$acc_id][] = $row;
}

// Ambil info akun untuk header
$acc_info = [];
foreach ($accounts_list as $acc) {
    $acc_info[$acc['id']] = $acc;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>General Ledger | MG Landscaping</title>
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
            <h1>General Ledger</h1>
            <p>Detailed account transactions for the selected period</p>
        </div>
        <nav class="horizontal-nav">
            <a href="dashboard.php" class="nav-link">Projects</a>
            <a href="general-journal.php" class="nav-link">General Journal</a>
            <a href="coa.php" class="nav-link">COA</a>
            <div class="nav-dropdown">
                <a href="#" class="nav-link active">Reports ▾</a>
                <div class="dropdown-content">
                    <a href="general-ledger.php" class="active-submenu">General Ledger</a>
                    <a href="trial-balance.php">Trial Balance</a>
                    <a href="profit-loss.php">Profit & Loss</a>
                    <a href="cash-flow.php">Cash Flow</a>
                </div>
            </div>
            <a href="logout.php" class="nav-link logout-link">Logout</a>
        </nav>
    </div>

    <!-- =========================================
         FILTER PERIODE (HORIZONTAL COMPACT)
    ========================================== -->
    <div class="project-tools" style="margin-bottom: 20px; justify-content: space-between; align-items: flex-end;">
        <!-- Grup Kiri: Tanggal + Akun + Show Report -->
        <form method="GET" action="general-ledger.php" style="display: flex; align-items: flex-end; gap: 10px; flex-wrap: wrap;">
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
                <label for="account_id" style="font-size: 13px; font-weight: bold; color: #263326;">Account</label>
                <select name="account_id" id="account_id" 
                    style="padding: 10px 12px; border: 1px solid #d5d8d1; border-radius: 8px; font-size: 14px; outline: none; background-color: white; min-width: 200px;">
                    <option value="">-- All Accounts --</option>
                    <?php foreach ($accounts_list as $acc): ?>
                        <option value="<?php echo $acc['id']; ?>" <?php echo $selected_account == $acc['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($acc['account_code'] . ' - ' . $acc['account_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="filter-button">Show Report</button>
        </form>
        
        <!-- Grup Kanan: Export Report (mojok kanan) -->
        <button type="button" class="filter-button" onclick="exportLedger()" style="background-color: #2980b9;">
            <i class="fa-solid fa-print"></i> Export Report
        </button>
    </div>

    <!-- =========================================
         GENERAL LEDGER REPORT
    ========================================== -->
    <div class="project-header" style="margin-top: 10px;">
        <h2>General Ledger</h2>
        <p style="color: #687068;">Period: <?php echo date("d M Y", strtotime($from_date)); ?> to <?php echo date("d M Y", strtotime($to_date)); ?>
            <?php if (!empty($selected_account) && isset($acc_info[$selected_account])): ?>
                | Account: <?php echo htmlspecialchars($acc_info[$selected_account]['account_code'] . ' - ' . $acc_info[$selected_account]['account_name']); ?>
            <?php else: ?>
                | All Accounts
            <?php endif; ?>
        </p>
    </div>

    <?php if (count($ledger_data) > 0): ?>
        <?php foreach ($ledger_data as $acc_id => $lines): 
            $acc = $acc_info[$acc_id] ?? ['account_code' => 'Unknown', 'account_name' => 'Unknown', 'category' => ''];
            $running_balance = 0;
            $total_debit = 0;
            $total_credit = 0;
        ?>
            <!-- Header per Akun -->
            <div style="margin-top: 25px; margin-bottom: 10px;">
                <h3 style="font-size: 16px; color: #263326; margin: 0;">
                    <strong><?php echo htmlspecialchars($acc['account_code']); ?></strong> - 
                    <?php echo htmlspecialchars($acc['account_name']); ?>
                    <span style="font-size: 12px; color: #687068; font-weight: normal;"> (<?php echo htmlspecialchars($acc['category']); ?>)</span>
                </h3>
            </div>

            <div class="journal-table-container" style="margin-bottom: 20px;">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 15%;">Date</th>
                            <th style="width: 35%;">Description</th>
                            <th class="text-right" style="width: 15%;">Debit</th>
                            <th class="text-right" style="width: 15%;">Credit</th>
                            <th class="text-right" style="width: 20%;">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lines as $line): 
                            $debit = (float) $line['debit'];
                            $credit = (float) $line['credit'];
                            
                            // Hitung running balance berdasarkan normal balance akun
                            // Asset & Expense: Debit menambah, Credit mengurangi
                            // Liability, Equity, Revenue: Credit menambah, Debit mengurangi
                            if (in_array($acc['category'], ['Asset', 'Expense'])) {
                                $running_balance += ($debit - $credit);
                            } else {
                                $running_balance += ($credit - $debit);
                            }
                            
                            $total_debit += $debit;
                            $total_credit += $credit;
                        ?>
                            <tr>
                                <td><?php echo date("d M Y", strtotime($line['date'])); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($line['journal_description']); ?>
                                    <br>
                                    <small style="color: #687068;">
                                        <?php echo htmlspecialchars($line['journal_no'] . ' (' . $line['source'] . ')'); ?>
                                    </small>
                                </td>
                                <td class="text-right">
                                    <?php echo $debit > 0 ? 'Rp ' . number_format($debit, 0, ',', '.') : '-'; ?>
                                </td>
                                <td class="text-right">
                                    <?php echo $credit > 0 ? 'Rp ' . number_format($credit, 0, ',', '.') : '-'; ?>
                                </td>
                                <td class="text-right" style="font-weight: bold;">
                                    <?php 
                                    if ($running_balance < 0) {
                                        echo '<span class="text-negative">(Rp ' . number_format(abs($running_balance), 0, ',', '.') . ')</span>';
                                    } else {
                                        echo 'Rp ' . number_format($running_balance, 0, ',', '.');
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="total-row">
                            <td colspan="2" class="text-right"><strong>Total for <?php echo htmlspecialchars($acc['account_code']); ?></strong></td>
                            <td class="text-right"><strong>Rp <?php echo number_format($total_debit, 0, ',', '.'); ?></strong></td>
                            <td class="text-right"><strong>Rp <?php echo number_format($total_credit, 0, ',', '.'); ?></strong></td>
                            <td class="text-right">
                                <strong>
                                    <?php 
                                    if ($running_balance < 0) {
                                        echo '<span class="text-negative">(Rp ' . number_format(abs($running_balance), 0, ',', '.') . ')</span>';
                                    } else {
                                        echo 'Rp ' . number_format($running_balance, 0, ',', '.');
                                    }
                                    ?>
                                </strong>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="alert alert-success" style="margin-top: 30px; text-align: center;">
            No posted transactions found for the selected period and account.
        </div>
    <?php endif; ?>

</div>

<script>
function exportLedger() {
    // Ambil nilai filter tanggal (sesuaikan ID-nya dengan form filter kamu)
    const fromDate = document.getElementById('from_date').value;
    const toDate = document.getElementById('to_date').value;
    
    // Bangun URL
    let url = 'export-general-ledger.php?';
    if (fromDate) url += 'from_date=' + fromDate + '&';
    if (toDate) url += 'to_date=' + toDate;
    
    // Buka di tab baru
    window.open(url, '_blank');
}
</script>

</body>
</html>
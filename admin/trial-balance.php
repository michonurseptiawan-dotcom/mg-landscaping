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

/* ==================================================
FETCH TRIAL BALANCE DATA
================================================== */
$sql = "
    SELECT 
        a.id,
        a.account_code,
        a.account_name,
        a.category,
        COALESCE(sub.total_debit, 0) AS total_debit,
        COALESCE(sub.total_credit, 0) AS total_credit
    FROM tb_chart_of_accounts a
    LEFT JOIN (
        SELECT 
            l.account_id, 
            SUM(l.debit) AS total_debit, 
            SUM(l.credit) AS total_credit
        FROM tb_journal_lines l
        INNER JOIN tb_journal_headers h ON l.journal_header_id = h.id
        WHERE h.date >= ? AND h.date <= ? AND h.status = 'Posted'
        GROUP BY l.account_id
    ) sub ON a.id = sub.account_id
    WHERE COALESCE(sub.total_debit, 0) > 0 OR COALESCE(sub.total_credit, 0) > 0
    ORDER BY a.account_code ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $from_date, $to_date);
$stmt->execute();
$result = $stmt->get_result();

$trial_balance = [];
$grand_total_debit = 0;
$grand_total_credit = 0;

$categories = [
    "Asset" => [],
    "Liability" => [],
    "Equity" => [],
    "Revenue" => [],
    "Expense" => []
];

while ($row = $result->fetch_assoc()) {
    $debit = (float) $row["total_debit"];
    $credit = (float) $row["total_credit"];
    $balance = $debit - $credit;
    $row["balance"] = $balance;
    $trial_balance[] = $row;
    $grand_total_debit += $debit;
    $grand_total_credit += $credit;

    $category = $row["category"] ?? "Asset";
    if (isset($categories[$category])) {
        $categories[$category][] = $row;
    } else {
        $categories["Asset"][] = $row;
    }
}

$grand_total_balance = $grand_total_debit - $grand_total_credit;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trial Balance | MG Landscaping</title>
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
            <h1>Trial Balance</h1>
            <p>Summary of all account balances for a specific period</p>
        </div>
        <nav class="horizontal-nav">
            <a href="dashboard.php" class="nav-link">Projects</a>
            <a href="general-journal.php" class="nav-link">General Journal</a>
            <a href="coa.php" class="nav-link">COA</a>
            <div class="nav-dropdown">
                <a href="#" class="nav-link active">Reports ▾</a>
                <div class="dropdown-content">
                    <a href="general-ledger.php">General Ledger</a>
                    <a href="trial-balance.php" class="active-submenu">Trial Balance</a>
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
        <!-- Grup Kiri: Tanggal + Show Report -->
        <form method="GET" action="trial-balance.php" style="display: flex; align-items: flex-end; gap: 10px; flex-wrap: wrap;">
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
            <button type="submit" class="filter-button">Show Report</button>
        </form>
        
        <!-- Grup Kanan: Export Report (mojok kanan) -->
        <button type="button" class="filter-button" onclick="exportTrialBalance()" style="background-color: #2980b9;">
            <i class="fa-solid fa-print"></i> Export Report
        </button>
    </div>

    <!-- =========================================
         TRIAL BALANCE TABLE
    ========================================== -->
    <div class="project-header" style="margin-top: 10px;">
        <h2>Trial Balance</h2>
        <p style="color: #687068;">Period: <?php echo date("d M Y", strtotime($from_date)); ?> to <?php echo date("d M Y", strtotime($to_date)); ?></p>
    </div>

    <?php if (count($trial_balance) > 0): ?>
        <div class="journal-table-container">
            <table>
                <thead>
                    <tr>
                        <th style="width: 40%;">Account</th>
                        <th style="width: 15%;">Category</th>
                        <th class="text-right" style="width: 15%;">Total Debit</th>
                        <th class="text-right" style="width: 15%;">Total Credit</th>
                        <th class="text-right" style="width: 15%;">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat_name => $accounts): 
                        if (empty($accounts)) continue;
                    ?>
                        <tr style="background-color: #f8f7f2;">
                            <td colspan="5" style="font-weight: bold; color: #566747; padding: 12px 16px;">
                                <?php echo strtoupper($cat_name); ?>
                            </td>
                        </tr>
                        <?php foreach ($accounts as $acc): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($acc["account_code"]); ?></strong> - 
                                    <?php echo htmlspecialchars($acc["account_name"]); ?>
                                </td>
                                <td><?php echo htmlspecialchars($acc["category"]); ?></td>
                                <td class="text-right">
                                    <?php echo $acc["total_debit"] > 0 ? 'Rp ' . number_format($acc["total_debit"], 0, ',', '.') : '-'; ?>
                                </td>
                                <td class="text-right">
                                    <?php echo $acc["total_credit"] > 0 ? 'Rp ' . number_format($acc["total_credit"], 0, ',', '.') : '-'; ?>
                                </td>
                                <td class="text-right" style="font-weight: bold;">
                                    <?php 
                                    if ($acc["balance"] < 0) {
                                        echo '<span class="text-negative">(Rp ' . number_format(abs($acc["balance"]), 0, ',', '.') . ')</span>';
                                    } else {
                                        echo 'Rp ' . number_format($acc["balance"], 0, ',', '.');
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td colspan="2" class="text-right"><strong>Grand Total</strong></td>
                        <td class="text-right"><strong>Rp <?php echo number_format($grand_total_debit, 0, ',', '.'); ?></strong></td>
                        <td class="text-right"><strong>Rp <?php echo number_format($grand_total_credit, 0, ',', '.'); ?></strong></td>
                        <td class="text-right"><strong>Rp <?php echo number_format($grand_total_balance, 0, ',', '.'); ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <?php if ($grand_total_debit == $grand_total_credit): ?>
            <div class="balance-status balanced" style="margin-top: 20px; text-align: center;">
                ✅ Trial Balance is BALANCED (Debit = Credit)
            </div>
        <?php else: ?>
            <div class="balance-status unbalanced" style="margin-top: 20px; text-align: center;">
                ❌ Trial Balance is NOT BALANCED (Difference: Rp <?php echo number_format(abs($grand_total_balance), 0, ',', '.'); ?>)
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="alert alert-success" style="margin-top: 30px; text-align: center;">
            No transactions found for the selected period.
        </div>
    <?php endif; ?>

</div>

    <script>
    function exportTrialBalance() {
        // Ambil nilai filter tanggal dari form
        const fromDate = document.getElementById('from_date').value;
        const toDate = document.getElementById('to_date').value;
        
        // Bangun URL dengan parameter filter
        let url = 'export-trial-balance.php?';
        if (fromDate) url += 'from_date=' + fromDate + '&';
        if (toDate) url += 'to_date=' + toDate;
        
        // Buka di tab baru
        window.open(url, '_blank');
    }
    </script>

</body>
</html>
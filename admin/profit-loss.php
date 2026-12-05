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
FETCH PROFIT & LOSS DATA
================================================== */
// Query Subquery: Memastikan hanya menghitung transaksi dalam rentang tanggal & status Posted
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
    WHERE a.category IN ('Revenue', 'Expense')
    ORDER BY a.account_code ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $from_date, $to_date);
$stmt->execute();
$result = $stmt->get_result();

// Pisahkan akun Revenue dan Expense
$revenue_accounts = [];
$expense_accounts = [];
$total_revenue = 0;
$total_expense = 0;

while ($row = $result->fetch_assoc()) {
    $debit = (float) $row["total_debit"];
    $credit = (float) $row["total_credit"];

    // Tandai apakah akun ini punya transaksi
    $row["has_transaction"] = ($debit > 0 || $credit > 0);

    if ($row["category"] === "Revenue") {
        $balance = $credit - $debit;
        $row["balance"] = $balance;
        $revenue_accounts[] = $row;
        $total_revenue += $balance;
    } elseif ($row["category"] === "Expense") {
        $balance = $debit - $credit;
        $row["balance"] = $balance;
        $expense_accounts[] = $row;
        $total_expense += $balance;
    }
}

$net_income = $total_revenue - $total_expense;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profit & Loss | MG Landscaping</title>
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
            <h1>Profit & Loss</h1>
            <p>Income Statement for the selected period</p>
        </div>
        <nav class="horizontal-nav">
            <a href="dashboard.php" class="nav-link">Projects</a>
            <a href="general-journal.php" class="nav-link">General Journal</a>
            <a href="coa.php" class="nav-link">COA</a>
            <div class="nav-dropdown">
                <a href="#" class="nav-link active">Reports ▾</a>
                <div class="dropdown-content">
                    <a href="general-ledger.php">General Ledger</a>
                    <a href="trial-balance.php">Trial Balance</a>
                    <a href="profit-loss.php" class="active-submenu">Profit & Loss</a>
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
        <form method="GET" action="profit-loss.php" style="display: flex; align-items: flex-end; gap: 10px; flex-wrap: wrap;">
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
        <button type="button" class="filter-button" onclick="exportProfitLoss()" style="background-color: #2980b9;">
            <i class="fa-solid fa-print"></i> Export Report
        </button>
    </div>

    <!-- =========================================
         PROFIT & LOSS REPORT
    ========================================== -->
    <div class="project-header" style="margin-top: 10px;">
        <h2>Profit & Loss Statement</h2>
        <p style="color: #687068;">Period: <?php echo date("d M Y", strtotime($from_date)); ?> to <?php echo date("d M Y", strtotime($to_date)); ?></p>
    </div>

    <?php if (count($revenue_accounts) > 0 || count($expense_accounts) > 0): ?>
        <div class="journal-table-container">
            <table>
                <thead>
                    <tr>
                        <th style="width: 60%;">Account</th>
                        <th class="text-right" style="width: 20%;">Amount</th>
                        <th class="text-right" style="width: 20%;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- REVENUE SECTION -->
                    <tr style="background-color: #f8f7f2;">
                        <td colspan="3" style="font-weight: bold; color: #566747; padding: 12px 16px;">
                            REVENUE
                        </td>
                    </tr>
                    <?php if (count($revenue_accounts) > 0): ?>
                        <?php foreach ($revenue_accounts as $acc): ?>
                            <tr>
                                <td style="padding-left: 30px;">
                                    <?php echo htmlspecialchars($acc["account_code"] . ' - ' . $acc["account_name"]); ?>
                                </td>
                                <td class="text-right">
                                    <?php 
                                    if (!$acc["has_transaction"]) {
                                        echo '-';
                                    } elseif ($acc["balance"] < 0) {
                                        echo '<span class="text-negative">(Rp ' . number_format(abs($acc["balance"]), 0, ',', '.') . ')</span>';
                                    } else {
                                        echo 'Rp ' . number_format($acc["balance"], 0, ',', '.');
                                    }
                                    ?>
                                </td>
                                <td></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr style="background-color: #e7eee2; font-weight: bold;">
                            <td style="text-align: right; padding-right: 20px;">Total Revenue</td>
                            <td></td>
                            <td class="text-right">
                                Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" style="text-align: center; color: #687068; padding: 20px;">
                                No revenue accounts defined in Chart of Accounts.
                            </td>
                        </tr>
                    <?php endif; ?>

                    <!-- EXPENSE SECTION -->
                    <tr style="background-color: #f8f7f2;">
                        <td colspan="3" style="font-weight: bold; color: #b94a48; padding: 12px 16px;">
                            EXPENSES
                        </td>
                    </tr>
                    <?php if (count($expense_accounts) > 0): ?>
                        <?php foreach ($expense_accounts as $acc): ?>
                            <tr>
                                <td style="padding-left: 30px;">
                                    <?php echo htmlspecialchars($acc["account_code"] . ' - ' . $acc["account_name"]); ?>
                                </td>
                                <td class="text-right">
                                    <?php 
                                    if (!$acc["has_transaction"]) {
                                        echo '-';
                                    } elseif ($acc["balance"] < 0) {
                                        echo '<span class="text-negative">(Rp ' . number_format(abs($acc["balance"]), 0, ',', '.') . ')</span>';
                                    } else {
                                        echo 'Rp ' . number_format($acc["balance"], 0, ',', '.');
                                    }
                                    ?>
                                </td>
                                <td></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr style="background-color: #fff0f0; font-weight: bold;">
                            <td style="text-align: right; padding-right: 20px;">Total Expenses</td>
                            <td></td>
                            <td class="text-right">
                                Rp <?php echo number_format($total_expense, 0, ',', '.'); ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" style="text-align: center; color: #687068; padding: 20px;">
                                No expense accounts defined in Chart of Accounts.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <!-- NET INCOME -->
                    <tr class="total-row" style="background-color: <?php echo $net_income >= 0 ? '#e7eee2' : '#fff0f0'; ?>; font-size: 16px;">
                        <td style="text-align: right; padding-right: 20px;">
                            <strong>NET INCOME</strong>
                        </td>
                        <td></td>
                        <td class="text-right">
                            <strong>
                                <?php 
                                if ($net_income < 0) {
                                    echo '<span class="text-negative">(Rp ' . number_format(abs($net_income), 0, ',', '.') . ')</span>';
                                } else {
                                    echo 'Rp ' . number_format($net_income, 0, ',', '.');
                                }
                                ?>
                            </strong>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Status Profit/Loss -->
        <?php if ($net_income > 0): ?>
            <div class="balance-status balanced" style="margin-top: 20px; text-align: center; font-size: 16px;">
                ✅ PROFIT: Rp <?php echo number_format($net_income, 0, ',', '.'); ?>
            </div>
        <?php elseif ($net_income < 0): ?>
            <div class="balance-status unbalanced" style="margin-top: 20px; text-align: center; font-size: 16px;">
                ❌ LOSS: Rp <?php echo number_format(abs($net_income), 0, ',', '.'); ?>
            </div>
        <?php else: ?>
            <div class="balance-status" style="margin-top: 20px; text-align: center; font-size: 16px; background-color: #f2f3ef; color: #687068;">
                ⚪ NO TRANSACTIONS POSTED for the selected period
            </div>
        <?php endif; ?>

    <?php else: ?>
        <div class="alert alert-error" style="margin-top: 30px; text-align: center;">
            No Revenue or Expense accounts defined in Chart of Accounts.
        </div>
    <?php endif; ?>

</div>

   <script>
   function exportProfitLoss() {
       const fromDate = document.getElementById('from_date').value;
       const toDate = document.getElementById('to_date').value;
       
       let url = 'export-profit-loss.php?';
       if (fromDate) url += 'from_date=' + fromDate + '&';
       if (toDate) url += 'to_date=' + toDate;
       
       window.open(url, '_blank');
   }
   </script>

</body>
</html>
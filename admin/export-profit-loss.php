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
GET FILTER PARAMETERS
================================================== */
// Default: Awal bulan ini sampai hari ini
$from_date = isset($_GET["from_date"]) ? $_GET["from_date"] : date("Y-m-01");
$to_date = isset($_GET["to_date"]) ? $_GET["to_date"] : date("Y-m-d");

/* ==================================================
FETCH PROFIT & LOSS DATA
================================================== */
// Hanya ambil akun kategori Revenue dan Expense
$sql = "
SELECT 
    a.account_code, a.account_name, a.category,
    COALESCE(SUM(l.debit), 0) as total_debit,
    COALESCE(SUM(l.credit), 0) as total_credit
FROM tb_chart_of_accounts a
INNER JOIN tb_journal_lines l ON a.id = l.account_id
INNER JOIN tb_journal_headers h ON l.journal_header_id = h.id
WHERE h.date >= ? AND h.date <= ? AND h.status = 'Posted'
AND a.category IN ('Revenue', 'Expense')
GROUP BY a.id, a.account_code, a.account_name, a.category
ORDER BY a.account_code ASC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $from_date, $to_date);
$stmt->execute();
$result = $stmt->get_result();

/* ==================================================
PROCESS DATA & CALCULATE TOTALS
================================================== */
$revenues = [];
$expenses = [];
$total_revenue = 0;
$total_expense = 0;

while ($row = $result->fetch_assoc()) {
    $debit = (float) $row["total_debit"];
    $credit = (float) $row["total_credit"];
    
    if ($row["category"] === "Revenue") {
        // Revenue: Credit - Debit
        $amount = $credit - $debit;
        $revenues[] = [
            "code" => $row["account_code"],
            "name" => $row["account_name"],
            "amount" => $amount
        ];
        $total_revenue += $amount;
    } elseif ($row["category"] === "Expense") {
        // Expense: Debit - Credit
        $amount = $debit - $credit;
        $expenses[] = [
            "code" => $row["account_code"],
            "name" => $row["account_name"],
            "amount" => $amount
        ];
        $total_expense += $amount;
    }
}

// Net Profit / (Loss)
$net_profit = $total_revenue - $total_expense;
$is_profit = $net_profit >= 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export Profit & Loss | MG Landscaping</title>
    <!-- CSS Khusus untuk Export Profit & Loss -->
    <link rel="stylesheet" href="export-profit-loss-style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<div class="export-container">
    <!-- Tombol Aksi (Akan disembunyikan saat Print) -->
    <div class="action-bar no-print">
        <button onclick="window.print()" class="btn-print">
            <i class="fa-solid fa-print"></i> Print / Save as PDF
        </button>
        <a href="#" onclick="window.close(); return false;" class="btn-cancel">
            <i class="fa-solid fa-times"></i> Cancel
        </a>
    </div>

    <!-- 1. REPORT HEADER -->
    <div class="report-header">
        <h1>MG LANDSCAPING</h1>
        <h2>Profit & Loss Statement</h2>
        <div class="report-meta">
            <p><strong>Report Generated:</strong> <?php echo date("d F Y, H:i"); ?></p>
            <p><strong>Period:</strong> <?php echo date("d M Y", strtotime($from_date)); ?> to <?php echo date("d M Y", strtotime($to_date)); ?></p>
        </div>
    </div>

    <hr class="section-divider">

    <!-- 2. PROFIT & LOSS CONTENT -->
    <div class="pl-content">
        
        <!-- REVENUE SECTION -->
        <div class="pl-section">
            <h3 class="section-title">REVENUE</h3>
            <?php if (count($revenues) > 0): ?>
                <?php foreach ($revenues as $rev): ?>
                <div class="pl-row">
                    <span class="pl-account">
                        <strong><?php echo htmlspecialchars($rev["code"]); ?></strong> - <?php echo htmlspecialchars($rev["name"]); ?>
                    </span>
                    <span class="pl-amount">
                        <?php echo number_format($rev["amount"], 0, ',', '.'); ?>
                    </span>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="pl-row empty-row"><span>No revenue recorded for this period.</span></div>
            <?php endif; ?>
            
            <div class="pl-total-row">
                <span class="pl-account"><strong>Total Revenue</strong></span>
                <span class="pl-amount"><strong><?php echo number_format($total_revenue, 0, ',', '.'); ?></strong></span>
            </div>
        </div>

        <!-- EXPENSES SECTION -->
        <div class="pl-section">
            <h3 class="section-title">EXPENSES</h3>
            <?php if (count($expenses) > 0): ?>
                <?php foreach ($expenses as $exp): ?>
                <div class="pl-row">
                    <span class="pl-account">
                        <strong><?php echo htmlspecialchars($exp["code"]); ?></strong> - <?php echo htmlspecialchars($exp["name"]); ?>
                    </span>
                    <span class="pl-amount">
                        <?php echo number_format($exp["amount"], 0, ',', '.'); ?>
                    </span>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="pl-row empty-row"><span>No expenses recorded for this period.</span></div>
            <?php endif; ?>
            
            <div class="pl-total-row">
                <span class="pl-account"><strong>Total Expenses</strong></span>
                <span class="pl-amount"><strong><?php echo number_format($total_expense, 0, ',', '.'); ?></strong></span>
            </div>
        </div>

        <!-- NET PROFIT / (LOSS) -->
        <div class="net-profit-section">
            <div class="net-profit-row <?php echo $is_profit ? 'text-profit' : 'text-loss'; ?>">
                <span class="pl-account"><strong>NET PROFIT / (LOSS)</strong></span>
                <span class="pl-amount">
                    <strong>
                        <?php 
                        if ($is_profit) {
                            echo number_format($net_profit, 0, ',', '.');
                        } else {
                            echo '(' . number_format(abs($net_profit), 0, ',', '.') . ')';
                        }
                        ?>
                    </strong>
                </span>
            </div>
        </div>

    </div>

    <!-- 3. FOOTER / SIGNATURE -->
    <div class="report-footer">
        <div class="signature-box">
            <p>Jimbaran, <?php echo date("d F Y"); ?></p>
            <p>Prepared by,</p>
            <br><br><br>
            <p class="signature-line">( Admin MG Landscaping )</p>
        </div>
    </div>

</div>

</body>
</html>
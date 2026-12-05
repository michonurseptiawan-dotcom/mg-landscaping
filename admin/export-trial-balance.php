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
FETCH TRIAL BALANCE DATA
================================================== */
// Query: Aktivitas per periode (hanya akun yang punya transaksi)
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

/* ==================================================
PROCESS DATA & CALCULATE GRAND TOTAL
================================================== */
$trial_balance = [];
$grand_total_debit = 0;
$grand_total_credit = 0;

// Grouping by Category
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
$is_balanced = ($grand_total_debit == $grand_total_credit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export Trial Balance | MG Landscaping</title>
    <link rel="stylesheet" href="export-trial-balance-style.css">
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
        <h2>Trial Balance</h2>
        <div class="report-meta">
            <p><strong>Report Generated:</strong> <?php echo date("d F Y, H:i"); ?></p>
            <p><strong>Period:</strong> <?php echo date("d M Y", strtotime($from_date)); ?> to <?php echo date("d M Y", strtotime($to_date)); ?></p>
        </div>
    </div>

    <hr class="section-divider">

    <!-- 2. TRIAL BALANCE TABLE -->
    <div class="section">
        <table class="tb-table">
            <thead>
                <tr>
                    <th style="width: 40%;">Account</th>
                    <th style="width: 15%;">Category</th>
                    <th style="width: 15%;" class="text-right">Total Debit</th>
                    <th style="width: 15%;" class="text-right">Total Credit</th>
                    <th style="width: 15%;" class="text-right">Balance</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($trial_balance) > 0): ?>
                    <?php foreach ($categories as $cat_name => $accounts): 
                        if (empty($accounts)) continue; 
                    ?>
                    <tr class="category-header-row">
                        <td colspan="5"><?php echo strtoupper($cat_name); ?></td>
                    </tr>
                    <?php foreach ($accounts as $acc): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($acc["account_code"]); ?></strong> - 
                            <?php echo htmlspecialchars($acc["account_name"]); ?>
                        </td>
                        <td><?php echo htmlspecialchars($acc["category"]); ?></td>
                        <td class="text-right">
                            <?php echo $acc["total_debit"] > 0 ? number_format($acc["total_debit"], 0, ',', '.') : '-'; ?>
                        </td>
                        <td class="text-right">
                            <?php echo $acc["total_credit"] > 0 ? number_format($acc["total_credit"], 0, ',', '.') : '-'; ?>
                        </td>
                        <td class="text-right">
                            <?php
                            if ($acc["balance"] < 0) {
                                echo '<span class="text-negative">(' . number_format(abs($acc["balance"]), 0, ',', '.') . ')</span>';
                            } else {
                                echo number_format($acc["balance"], 0, ',', '.');
                            }
                            ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 20px;">No posted transactions found for the selected period.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="2" class="text-right"><strong>Grand Total</strong></td>
                    <td class="text-right"><strong><?php echo number_format($grand_total_debit, 0, ',', '.'); ?></strong></td>
                    <td class="text-right"><strong><?php echo number_format($grand_total_credit, 0, ',', '.'); ?></strong></td>
                    <td class="text-right"><strong><?php echo number_format($grand_total_balance, 0, ',', '.'); ?></strong></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Balance Status Indicator (Hanya tampil di layar, tidak saat print) -->
    <div class="balance-status-indicator no-print" style="margin-top: 20px; text-align: center; padding: 10px; border-radius: 6px; font-weight: bold; 
         <?php echo $is_balanced ? 'background-color: #e7eee2; color: #566747;' : 'background-color: #fde8e8; color: #b94a48;'; ?>">
        <?php if ($is_balanced): ?>
            ✅ Trial Balance is BALANCED (Debit = Credit)
        <?php else: ?>
            ❌ Trial Balance is NOT BALANCED (Difference: <?php echo number_format(abs($grand_total_balance), 0, ',', '.'); ?>)
        <?php endif; ?>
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
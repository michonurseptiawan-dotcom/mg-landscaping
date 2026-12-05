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
GET PARAMETERS
================================================== */
$project_id = isset($_GET["project_id"]) ? (int) $_GET["project_id"] : 0;
$from_date = isset($_GET["from_date"]) ? $_GET["from_date"] : '';
$to_date = isset($_GET["to_date"]) ? $_GET["to_date"] : '';

if ($project_id === 0) {
    die("Project ID tidak valid.");
}

/* ==================================================
FETCH PROJECT DATA
================================================== */
$stmt = $conn->prepare("SELECT * FROM tb_projects WHERE id = ?");
$stmt->bind_param("i", $project_id);
$stmt->execute();
$project = $stmt->get_result()->fetch_assoc();

if (!$project) {
    die("Project tidak ditemukan.");
}

/* ==================================================
GET TRANSACTIONS (Dengan Filter Tanggal)
================================================== */
$sql = "SELECT * FROM tb_project_transactions WHERE project_id = ?";
$params = [$project_id];
$types = "i";

if (!empty($from_date)) {
    $sql .= " AND transaction_date >= ?";
    $params[] = $from_date;
    $types .= "s";
}
if (!empty($to_date)) {
    $sql .= " AND transaction_date <= ?";
    $params[] = $to_date;
    $types .= "s";
}

$sql .= " ORDER BY transaction_date ASC, id ASC";

$trans_stmt = $conn->prepare($sql);
$trans_stmt->bind_param($types, ...$params);
$trans_stmt->execute();
$trans_result = $trans_stmt->get_result();

/* ==================================================
CALCULATE RUNNING BALANCE
================================================== */
$running_balance = 0;
$transactions = [];
while ($t = $trans_result->fetch_assoc()) {
    $t_type = $t["type"];
    $category = $t["category"];
    
    if ($t_type === "Income") {
        $running_balance += (float) $t["total_amount"];
    } elseif ($t_type === "Expense") {
        $running_balance -= (float) $t["total_amount"];
    } elseif ($t_type === "Additional Fund" && $category === "Additional Fund") {
        $running_balance += (float) $t["total_amount"];
    } elseif ($t_type === "Additional Fund" && $category === "Fund Repayment") {
        $running_balance -= (float) $t["total_amount"];
    }
    
    $t["balance"] = $running_balance;
    $transactions[] = $t;
}

/* ==================================================
GET PROJECT SUMMARY (Overall Project)
================================================== */
$summary_stmt = $conn->prepare(
    "SELECT
        SUM(CASE WHEN type = 'Income' AND category = 'Customer Advance' THEN total_amount ELSE 0 END) AS customer_advance,
        SUM(CASE WHEN type = 'Expense' THEN total_amount ELSE 0 END) AS project_expense,
        SUM(CASE WHEN type = 'Additional Fund' AND category = 'Additional Fund' THEN total_amount ELSE 0 END) AS additional_fund,
        SUM(CASE WHEN type = 'Income' AND category = 'Final Payment' THEN total_amount ELSE 0 END) AS final_payment,
        SUM(CASE WHEN type = 'Additional Fund' AND category = 'Fund Repayment' THEN total_amount ELSE 0 END) AS fund_repayment
    FROM tb_project_transactions
    WHERE project_id = ?"
);
$summary_stmt->bind_param("i", $project_id);
$summary_stmt->execute();
$summary = $summary_stmt->get_result()->fetch_assoc();

$customer_advance = $summary["customer_advance"] ?? 0;
$project_expense = $summary["project_expense"] ?? 0;
$additional_fund = $summary["additional_fund"] ?? 0;
$final_payment = $summary["final_payment"] ?? 0;
$fund_repayment = $summary["fund_repayment"] ?? 0;

$project_cash_after_fund = $customer_advance - $project_expense + $additional_fund;
$amount_available_for_sharing = $project_cash_after_fund + $final_payment - $fund_repayment;
$partner_share = $amount_available_for_sharing / 2;

/* Format Tanggal untuk Laporan */
$period_text = "All Time";
if (!empty($from_date) && !empty($to_date)) {
    $period_text = date("d M Y", strtotime($from_date)) . " to " . date("d M Y", strtotime($to_date));
} elseif (!empty($from_date)) {
    $period_text = "From " . date("d M Y", strtotime($from_date));
} elseif (!empty($to_date)) {
    $period_text = "Until " . date("d M Y", strtotime($to_date));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export Report - <?php echo htmlspecialchars($project["project_name"]); ?></title>
    <!-- CSS Khusus untuk Export/Print -->
    <link rel="stylesheet" href="export-style.css">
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
        <h2>Project Financial Report</h2>
        <div class="report-meta">
            <p><strong>Report Generated:</strong> <?php echo date("d F Y, H:i"); ?></p>
            <p><strong>Period Covered:</strong> <?php echo $period_text; ?></p>
        </div>
    </div>

    <hr class="section-divider">

    <!-- 2. PROJECT INFORMATION -->
    <div class="section">
        <h3 class="section-title">PROJECT INFORMATION</h3>
        <div class="info-grid">
            <div class="info-row">
                <span class="info-label">Project Name</span>
                <span class="info-value"><?php echo htmlspecialchars($project["project_name"]); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Client</span>
                <span class="info-value"><?php echo htmlspecialchars($project["client_name"]); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Location</span>
                <span class="info-value"><?php echo htmlspecialchars($project["location"]); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Project Value</span>
                <span class="info-value">Rp <?php echo number_format($project["project_value"], 0, ',', '.'); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Start Date</span>
                <span class="info-value"><?php echo date("d M Y", strtotime($project["start_date"])); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">End Date</span>
                <span class="info-value"><?php echo $project["end_date"] ? date("d M Y", strtotime($project["end_date"])) : '-'; ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Status</span>
                <span class="info-value"><?php echo htmlspecialchars($project["status"]); ?></span>
            </div>
        </div>
    </div>

    <!-- 3. PROJECT SUMMARY -->
    <div class="section">
        <h3 class="section-title">PROJECT FINANCIAL SUMMARY</h3>
        <table class="summary-table">
            <tr>
                <td>Customer Advance</td>
                <td class="text-right">Rp <?php echo number_format($customer_advance, 0, ',', '.'); ?></td>
            </tr>
            <tr>
                <td>Project Expense</td>
                <td class="text-right text-negative">(Rp <?php echo number_format($project_expense, 0, ',', '.'); ?>)</td>
            </tr>
            <tr>
                <td>Additional Fund</td>
                <td class="text-right">Rp <?php echo number_format($additional_fund, 0, ',', '.'); ?></td>
            </tr>
            <tr class="highlight-row">
                <td><strong>Project Cash After Fund</strong></td>
                <td class="text-right"><strong>Rp <?php echo number_format($project_cash_after_fund, 0, ',', '.'); ?></strong></td>
            </tr>
            <tr>
                <td>Final Payment</td>
                <td class="text-right">Rp <?php echo number_format($final_payment, 0, ',', '.'); ?></td>
            </tr>
            <tr>
                <td>Fund Repayment</td>
                <td class="text-right text-negative">(Rp <?php echo number_format($fund_repayment, 0, ',', '.'); ?>)</td>
            </tr>
            <tr class="highlight-row">
                <td><strong>Amount Available for Sharing</strong></td>
                <td class="text-right"><strong>Rp <?php echo number_format($amount_available_for_sharing, 0, ',', '.'); ?></strong></td>
            </tr>
            <tr class="highlight-row">
                <td><strong>Partner Share (50%)</strong></td>
                <td class="text-right"><strong>Rp <?php echo number_format($partner_share, 0, ',', '.'); ?></strong></td>
            </tr>
        </table>
    </div>

    <!-- 4. TRANSACTION DETAILS (Selalu di Halaman Baru saat Print) -->
        <div class="section page-break">
            <h3 class="section-title">TRANSACTION DETAILS (<?php echo $period_text; ?>)</h3>
        <table class="transaction-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Description</th>
                    <th>Category</th>
                    <th class="text-right">Total (Rp)</th>
                    <th class="text-right">Balance (Rp)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($transactions) > 0): ?>
                    <?php foreach ($transactions as $t): ?>
                    <tr>
                        <td><?php echo date("d M Y", strtotime($t["transaction_date"])); ?></td>
                        <td><?php echo htmlspecialchars($t["type"]); ?></td>
                        <td><?php echo htmlspecialchars($t["description"]); ?></td>
                        <td><?php echo htmlspecialchars($t["category"]); ?></td>
                        <td class="text-right"><?php echo number_format($t["total_amount"], 0, ',', '.'); ?></td>
                        <td class="text-right <?php echo $t['balance'] < 0 ? 'text-negative' : ''; ?>">
                            <?php
                            if ($t['balance'] < 0) {
                                echo '(' . number_format(abs($t['balance']), 0, ',', '.') . ')';
                            } else {
                                echo number_format($t['balance'], 0, ',', '.');
                            }
                            ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 20px;">No transactions found for this period.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" class="text-right"><strong>Total Transactions:</strong></td>
                    <td colspan="2" class="text-right"><strong><?php echo count($transactions); ?> records</strong></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- 5. FOOTER / SIGNATURE -->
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
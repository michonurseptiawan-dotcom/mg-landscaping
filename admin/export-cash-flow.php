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
FETCH CASH FLOW DATA
================================================== */
// Ambil data dari journal lines yang sudah di-post
// Inflows: Debit ke Cash (atau Credit dari akun Revenue/Liability)
// Outflows: Credit ke Cash (atau Debit ke akun Expense)
$sql = "
SELECT 
    a.account_code, a.account_name, a.category,
    COALESCE(SUM(l.debit), 0) as total_debit,
    COALESCE(SUM(l.credit), 0) as total_credit
FROM tb_chart_of_accounts a
INNER JOIN tb_journal_lines l ON a.id = l.account_id
INNER JOIN tb_journal_headers h ON l.journal_header_id = h.id
WHERE h.date >= ? AND h.date <= ? AND h.status = 'Posted'
AND a.account_name != 'Cash'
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
$inflows = [];
$outflows = [];
$total_inflows = 0;
$total_outflows = 0;

while ($row = $result->fetch_assoc()) {
    $debit = (float) $row["total_debit"];
    $credit = (float) $row["total_credit"];
    $net = $debit - $credit;
    
    // Logika Cash Flow:
    // Inflows: Akun yang menambah kas (Revenue, Liability, Additional Fund)
    // Outflows: Akun yang mengurangi kas (Expense, Fund Repayment)
    
    if ($row["category"] === "Revenue" || $row["category"] === "Liability" || $row["category"] === "Equity") {
        // Credit > Debit = Uang masuk (Inflow)
        $amount = $credit - $debit;
        if ($amount > 0) {
            $inflows[] = [
                "code" => $row["account_code"],
                "name" => $row["account_name"],
                "amount" => $amount
            ];
            $total_inflows += $amount;
        }
    } elseif ($row["category"] === "Expense") {
        // Debit > Credit = Uang keluar (Outflow)
        $amount = $debit - $credit;
        if ($amount > 0) {
            $outflows[] = [
                "code" => $row["account_code"],
                "name" => $row["account_name"],
                "amount" => $amount
            ];
            $total_outflows += $amount;
        }
    }
}

// Net Cash Flow
$net_cash_flow = $total_inflows - $total_outflows;
$is_positive = $net_cash_flow >= 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export Cash Flow | MG Landscaping</title>
    <!-- CSS Khusus untuk Export Cash Flow -->
    <link rel="stylesheet" href="export-cash-flow-style.css">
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
        <h2>Cash Flow Statement</h2>
        <div class="report-meta">
            <p><strong>Report Generated:</strong> <?php echo date("d F Y, H:i"); ?></p>
            <p><strong>Period:</strong> <?php echo date("d M Y", strtotime($from_date)); ?> to <?php echo date("d M Y", strtotime($to_date)); ?></p>
        </div>
    </div>

    <hr class="section-divider">

    <!-- 2. CASH FLOW CONTENT -->
    <div class="cf-content">
        
        <!-- CASH INFLOWS SECTION -->
        <div class="cf-section">
            <h3 class="section-title">CASH INFLOWS</h3>
            <?php if (count($inflows) > 0): ?>
                <?php foreach ($inflows as $inf): ?>
                <div class="cf-row">
                    <span class="cf-account">
                        <strong><?php echo htmlspecialchars($inf["code"]); ?></strong> - <?php echo htmlspecialchars($inf["name"]); ?>
                    </span>
                    <span class="cf-amount">
                        <?php echo number_format($inf["amount"], 0, ',', '.'); ?>
                    </span>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="cf-row empty-row"><span>No cash inflows recorded for this period.</span></div>
            <?php endif; ?>
            
            <div class="cf-total-row">
                <span class="cf-account"><strong>Total Cash Inflows</strong></span>
                <span class="cf-amount"><strong><?php echo number_format($total_inflows, 0, ',', '.'); ?></strong></span>
            </div>
        </div>

        <!-- CASH OUTFLOWS SECTION -->
        <div class="cf-section">
            <h3 class="section-title">CASH OUTFLOWS</h3>
            <?php if (count($outflows) > 0): ?>
                <?php foreach ($outflows as $out): ?>
                <div class="cf-row">
                    <span class="cf-account">
                        <strong><?php echo htmlspecialchars($out["code"]); ?></strong> - <?php echo htmlspecialchars($out["name"]); ?>
                    </span>
                    <span class="cf-amount">
                        <?php echo number_format($out["amount"], 0, ',', '.'); ?>
                    </span>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="cf-row empty-row"><span>No cash outflows recorded for this period.</span></div>
            <?php endif; ?>
            
            <div class="cf-total-row">
                <span class="cf-account"><strong>Total Cash Outflows</strong></span>
                <span class="cf-amount"><strong><?php echo number_format($total_outflows, 0, ',', '.'); ?></strong></span>
            </div>
        </div>

        <!-- NET CASH FLOW -->
        <div class="net-cash-flow-section">
            <div class="net-cash-flow-row <?php echo $is_positive ? 'text-positive' : 'text-negative'; ?>">
                <span class="cf-account"><strong>NET CASH FLOW</strong></span>
                <span class="cf-amount">
                    <strong>
                        <?php 
                        if ($is_positive) {
                            echo number_format($net_cash_flow, 0, ',', '.');
                        } else {
                            echo '(' . number_format(abs($net_cash_flow), 0, ',', '.') . ')';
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
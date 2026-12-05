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
$from_date = isset($_GET["from_date"]) ? $_GET["from_date"] : '';
$to_date = isset($_GET["to_date"]) ? $_GET["to_date"] : '';

/* ==================================================
FETCH LEDGER DATA
================================================== */
// Kita ambil data dari journal_lines yang sudah di-join dengan headers & COA
// Filter: Hanya jurnal yang sudah 'Posted' agar laporan resmi/valid
$sql = "
    SELECT 
        jl.debit, jl.credit,
        jh.date, jh.journal_no, jh.description,
        ca.account_code, ca.account_name, ca.category
    FROM tb_journal_lines jl
    JOIN tb_journal_headers jh ON jl.journal_header_id = jh.id
    JOIN tb_chart_of_accounts ca ON jl.account_id = ca.id
    WHERE 1=1
";
$params = [];
$types = "";

if (!empty($from_date)) {
    $sql .= " AND jh.date >= ?";
    $params[] = $from_date;
    $types .= "s";
}
if (!empty($to_date)) {
    $sql .= " AND jh.date <= ?";
    $params[] = $to_date;
    $types .= "s";
}

// Tambahkan filter Posted agar laporan keuangan valid
$sql .= " AND jh.status = 'Posted'";
$sql .= " ORDER BY ca.account_code ASC, jh.date ASC, jh.id ASC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

/* ==================================================
GROUP DATA BY ACCOUNT
================================================== */
$ledger = [];
while ($row = $result->fetch_assoc()) {
    $code = $row["account_code"];
    
    // Inisialisasi akun jika belum ada di array
    if (!isset($ledger[$code])) {
        $ledger[$code] = [
            "code" => $row["account_code"],
            "name" => $row["account_name"],
            "category" => $row["category"],
            "total_debit" => 0,
            "total_credit" => 0,
            "transactions" => []
        ];
    }
    
    // Tambahkan nominal ke total akun
    $ledger[$code]["total_debit"] += (float) $row["debit"];
    $ledger[$code]["total_credit"] += (float) $row["credit"];
    
    // Masukkan detail transaksi
    $ledger[$code]["transactions"][] = $row;
}

/* Format Text untuk Laporan */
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
    <title>Export General Ledger | MG Landscaping</title>
    <!-- CSS Khusus untuk Export Ledger -->
    <link rel="stylesheet" href="export-ledger-style.css">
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
        <h2>General Ledger</h2>
        <div class="report-meta">
            <p><strong>Report Generated:</strong> <?php echo date("d F Y, H:i"); ?></p>
            <p><strong>Period Covered:</strong> <?php echo $period_text; ?></p>
        </div>
    </div>

    <hr class="section-divider">

    <!-- 2. LEDGER BLOCKS (Per Akun) -->
    <?php if (count($ledger) > 0): ?>
        <?php foreach ($ledger as $acc): ?>
        <div class="account-block">
            <h3 class="account-title"><?php echo htmlspecialchars($acc["code"]); ?> - <?php echo htmlspecialchars($acc["name"]); ?> <span class="account-category">(<?php echo htmlspecialchars($acc["category"]); ?>)</span></h3>
            
            <table class="ledger-table">
                <thead>
                    <tr>
                        <th style="width: 15%;">Date</th>
                        <th style="width: 45%;">Reference / Description</th>
                        <th style="width: 20%;" class="text-right">Debit (Rp)</th>
                        <th style="width: 20%;" class="text-right">Credit (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($acc["transactions"] as $t): ?>
                    <tr>
                        <td><?php echo date("d M Y", strtotime($t["date"])); ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($t["journal_no"]); ?></strong><br>
                            <span class="trans-desc"><?php echo htmlspecialchars($t["description"]); ?></span>
                        </td>
                        <td class="text-right"><?php echo $t["debit"] > 0 ? number_format($t["debit"], 0, ',', '.') : '-'; ?></td>
                        <td class="text-right"><?php echo $t["credit"] > 0 ? number_format($t["credit"], 0, ',', '.') : '-'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2" class="text-right"><strong>Total for Period</strong></td>
                        <td class="text-right"><strong><?php echo number_format($acc["total_debit"], 0, ',', '.'); ?></strong></td>
                        <td class="text-right"><strong><?php echo number_format($acc["total_credit"], 0, ',', '.'); ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty-state">
            <p>No posted transactions found for the selected period.</p>
        </div>
    <?php endif; ?>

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
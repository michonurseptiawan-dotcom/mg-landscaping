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
$filter_source = isset($_GET["source"]) ? $_GET["source"] : '';

/* ==================================================
FETCH JOURNAL DATA
================================================== */
$sql = "SELECT * FROM tb_journal_headers WHERE 1=1";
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

$sql .= " ORDER BY date ASC, id ASC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$journals = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

/* ==================================================
CALCULATE GRAND TOTAL
================================================== */
$grand_total_debit = 0;
$grand_total_credit = 0;
foreach ($journals as $j) {
    $grand_total_debit += (float) $j["total_debit"];
    $grand_total_credit += (float) $j["total_credit"];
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

$source_text = empty($filter_source) ? "All Sources" : $filter_source;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export General Journal | MG Landscaping</title>
    <!-- CSS Khusus untuk Export Journal -->
    <link rel="stylesheet" href="export-journal-style.css">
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
        <h2>General Journal Report</h2>
        <div class="report-meta">
            <p><strong>Report Generated:</strong> <?php echo date("d F Y, H:i"); ?></p>
            <p><strong>Period Covered:</strong> <?php echo $period_text; ?></p>
            <p><strong>Source Filter:</strong> <?php echo $source_text; ?></p>
        </div>
    </div>

    <hr class="section-divider">

    <!-- 2. JOURNAL TABLE -->
    <div class="section">
        <table class="journal-table">
            <thead>
                <tr>
                    <th style="width: 18%;">Journal No</th>
                    <th style="width: 12%;">Date</th>
                    <th style="width: 25%;">Description</th>
                    <th style="width: 10%;">Source</th>
                    <th style="width: 10%;">Status</th>
                    <th style="width: 12%;" class="text-right">Debit (Rp)</th>
                    <th style="width: 13%;" class="text-right">Credit (Rp)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($journals) > 0): ?>
                    <?php foreach ($journals as $j): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($j["journal_no"]); ?></strong></td>
                        <td><?php echo date("d M Y", strtotime($j["date"])); ?></td>
                        <td><?php echo htmlspecialchars($j["description"]); ?></td>
                        <td>
                            <span class="source-text <?php echo $j["source"] === "Auto-Project" ? "source-project" : "source-manual"; ?>">
                                <?php echo htmlspecialchars($j["source"]); ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-text <?php echo $j["status"] === "Posted" ? "status-posted" : "status-draft"; ?>">
                                <?php echo htmlspecialchars($j["status"]); ?>
                            </span>
                        </td>
                        <td class="text-right"><?php echo number_format($j["total_debit"], 0, ',', '.'); ?></td>
                        <td class="text-right"><?php echo number_format($j["total_credit"], 0, ',', '.'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 20px;">No journals found for the selected filters.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="5" class="text-right"><strong>GRAND TOTAL</strong></td>
                    <td class="text-right"><strong><?php echo number_format($grand_total_debit, 0, ',', '.'); ?></strong></td>
                    <td class="text-right"><strong><?php echo number_format($grand_total_credit, 0, ',', '.'); ?></strong></td>
                </tr>
            </tfoot>
        </table>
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
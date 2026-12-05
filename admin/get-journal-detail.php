<?php
/* ==================================================
DATABASE CONNECTION
================================================== */
require_once "../config/database.php";

/* ==================================================
GET JOURNAL ID
================================================== */
if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    echo "<p>Invalid ID.</p>";
    exit;
}

$journal_id = (int) $_GET["id"];

/* ==================================================
FETCH JOURNAL HEADER
================================================== */
$stmt = $conn->prepare("SELECT * FROM tb_journal_headers WHERE id = ?");
$stmt->bind_param("i", $journal_id);
$stmt->execute();
$journal = $stmt->get_result()->fetch_assoc();

if (!$journal) {
    echo "<p>Journal not found.</p>";
    exit;
}

/* ==================================================
FETCH JOURNAL LINES
================================================== */
$lines_stmt = $conn->prepare(
    "SELECT jl.*, ca.account_code, ca.account_name 
    FROM tb_journal_lines jl
    LEFT JOIN tb_chart_of_accounts ca ON jl.account_id = ca.id
    WHERE jl.journal_header_id = ?
    ORDER BY jl.id ASC"
);
$lines_stmt->bind_param("i", $journal_id);
$lines_stmt->execute();
$lines_result = $lines_stmt->get_result();
?>

<!-- =========================================
     MODAL CONTENT: JOURNAL DETAIL
========================================== -->
<div class="jd-header-info">
    <div class="jd-info-row">
        <div class="jd-info-item">
            <label>Journal No</label>
            <div class="jd-info-value"><?php echo htmlspecialchars($journal["journal_no"]); ?></div>
        </div>
        <div class="jd-info-item">
            <label>Status</label>
            <div class="jd-status-value">
                <?php if ($journal["status"] === "Posted"): ?>
                    <span class="status status-ongoing">Posted</span>
                <?php else: ?>
                    <span class="status status-draft">Draft</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="jd-info-row">
        <div class="jd-info-item">
            <label>Date</label>
            <div class="jd-info-value"><?php echo date("d M Y", strtotime($journal["date"])); ?></div>
        </div>
        <div class="jd-info-item">
            <label>Reference</label>
            <div class="jd-info-value"><?php echo htmlspecialchars($journal["reference"] ?? '-'); ?></div>
        </div>
    </div>
    
    <div class="jd-info-item jd-full-width">
        <label>Description</label>
        <div class="jd-info-value jd-description"><?php echo htmlspecialchars($journal["description"]); ?></div>
    </div>
</div>

<!-- Tabel Account Lines -->
<table class="jd-lines-table">
    <thead>
        <tr>
            <th>Account</th>
            <th class="text-right">Debit</th>
            <th class="text-right">Credit</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($line = $lines_result->fetch_assoc()): ?>
            <tr>
                <td>
                    <?php echo htmlspecialchars($line["account_code"] . ' - ' . $line["account_name"]); ?>
                </td>
                <td class="text-right">
                    <?php echo $line["debit"] > 0 ? 'Rp ' . number_format($line["debit"], 0, ',', '.') : '-'; ?>
                </td>
                <td class="text-right">
                    <?php echo $line["credit"] > 0 ? 'Rp ' . number_format($line["credit"], 0, ',', '.') : '-'; ?>
                </td>
            </tr>
        <?php endwhile; ?>
    </tbody>
    <tfoot>
        <tr>
            <td class="text-right"><strong>Total</strong></td>
            <td class="text-right"><strong>Rp <?php echo number_format($journal["total_debit"], 0, ',', '.'); ?></strong></td>
            <td class="text-right"><strong>Rp <?php echo number_format($journal["total_credit"], 0, ',', '.'); ?></strong></td>
        </tr>
    </tfoot>
</table>

<!-- Tombol Tutup & Edit -->
<div class="jd-footer">
    <button type="button" class="jd-btn jd-btn-close" onclick="closeJournalDetail()">Tutup</button>
    <?php if ($journal["status"] === "Draft"): ?>
        <?php if ($journal["source"] === "Auto-Project"): ?>
            <!-- Untuk Auto-Project: panggil fungsi JavaScript untuk buka popup edit -->
            <button type="button" class="jd-btn jd-btn-edit" onclick="openEditPopup(<?php echo $journal_id; ?>)">Edit</button>
        <?php else: ?>
            <!-- Untuk Manual: panggil fungsi JavaScript untuk buka popup edit -->
            <button type="button" class="jd-btn jd-btn-edit" onclick="openManualEditPopup(<?php echo $journal_id; ?>)">Edit</button>
        <?php endif; ?>
    <?php endif; ?>
</div>
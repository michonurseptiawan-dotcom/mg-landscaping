<?php
/* ==================================================
DATABASE CONNECTION & SESSION
================================================== */
require_once "../config/database.php";
session_start();
if (!isset($_SESSION["admin_username"])) {
    exit;
}

/* ==================================================
GET JOURNAL ID
================================================== */
if (!isset($_GET["journal_id"]) || !is_numeric($_GET["journal_id"])) {
    echo "<p>Invalid ID.</p>";
    exit;
}
$journal_id = (int) $_GET["journal_id"];

/* ==================================================
1. CEK JOURNAL HEADER
================================================== */
$stmt = $conn->prepare("SELECT * FROM tb_journal_headers WHERE id = ? AND source = 'Manual'");
$stmt->bind_param("i", $journal_id);
$stmt->execute();
$journal = $stmt->get_result()->fetch_assoc();

if (!$journal) {
    echo "<p>Journal not found or not a manual journal.</p>";
    exit;
}

/* ==================================================
2. CEK STATUS (Hanya Draft yang boleh diedit)
================================================== */
if ($journal["status"] !== "Draft") {
    echo "<p>Cannot edit a Posted journal.</p>";
    exit;
}

/* ==================================================
3. FETCH JOURNAL LINES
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
$journal_lines = $lines_result->fetch_all(MYSQLI_ASSOC);

/* ==================================================
4. FETCH SEMUA AKUN UNTUK DROPDOWN
================================================== */
$accounts_result = $conn->query("SELECT id, account_code, account_name, category FROM tb_chart_of_accounts ORDER BY account_code ASC");
$accounts_list = $accounts_result->fetch_all(MYSQLI_ASSOC);
?>

<!-- =========================================
     HTML FORM EDIT JURNAL MANUAL (POPUP)
========================================== -->
<form id="editManualJournalForm" class="edit-manual-form">
    <!-- Hidden Input untuk Journal ID -->
    <input type="hidden" name="journal_id" value="<?php echo $journal_id; ?>">

    <!-- Baris 1: Date & Reference -->
    <div class="popup-form-row">
        <div class="form-group">
            <label>Date *</label>
            <input type="date" name="journal_date" value="<?php echo $journal['date']; ?>" required>
        </div>
        <div class="form-group">
            <label>Reference (Optional)</label>
            <input type="text" name="reference" value="<?php echo htmlspecialchars($journal['reference'] ?? ''); ?>" placeholder="INV-001">
        </div>
    </div>

    <!-- Baris 2: Description -->
    <div class="form-group">
        <label>Description *</label>
        <textarea name="description" rows="2" required><?php echo htmlspecialchars($journal['description']); ?></textarea>
    </div>

    <!-- Baris 3: Journal Lines Header -->
    <div class="journal-lines-header">
        <h3>Journal Lines</h3>
        <button type="button" class="add-row-button" onclick="addManualEditRow()">+ Add Row</button>
    </div>

    <!-- Tabel Journal Lines -->
    <div class="journal-table-container" style="margin-bottom: 15px;">
        <table id="manualEditLinesTable">
            <thead>
                <tr>
                    <th style="width: 50%;">Account</th>
                    <th style="width: 25%;">Debit</th>
                    <th style="width: 25%;">Credit</th>
                    <th style="width: 50px;"></th>
                </tr>
            </thead>
            <tbody id="manualEditLinesBody">
                <?php 
                // Render baris yang sudah ada langsung dari PHP
                foreach ($journal_lines as $line): 
                    $row_id = 'init-' . $line['id'];
                ?>
                <tr id="manual-row-<?php echo $row_id; ?>">
                    <td>
                        <select name="account_id[]" class="account-select" required>
                            <option value="">-- Select Account --</option>
                            <?php foreach ($accounts_list as $acc): ?>
                                <option value="<?php echo $acc['id']; ?>" 
                                    <?php echo $acc['id'] == $line['account_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($acc['account_code'] . ' - ' . $acc['account_name'] . ' (' . $acc['category'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <input type="number" name="debit[]" class="debit-input" 
                            value="<?php echo $line['debit'] > 0 ? $line['debit'] : ''; ?>" 
                            placeholder="0.00" min="0" step="0.01" 
                            oninput="calculateManualEditTotals()">
                    </td>
                    <td>
                        <input type="number" name="credit[]" class="credit-input" 
                            value="<?php echo $line['credit'] > 0 ? $line['credit'] : ''; ?>" 
                            placeholder="0.00" min="0" step="0.01" 
                            oninput="calculateManualEditTotals()">
                    </td>
                    <td style="text-align: center;">
                        <button type="button" class="delete-row-btn" onclick="deleteManualEditRow('<?php echo $row_id; ?>')">✕</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td class="text-right"><strong>Total</strong></td>
                    <td id="manualEditTotalDebit" class="text-right"><strong>Rp 0</strong></td>
                    <td id="manualEditTotalCredit" class="text-right"><strong>Rp 0</strong></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Status Balance -->
    <div id="manualEditBalanceStatus" class="balance-status unbalanced">Checking balance...</div>

    <!-- Tombol Aksi -->
    <div class="popup-actions">
        <button type="button" class="btn-popup-cancel" onclick="closeManualEditPopup()">Cancel</button>
        <button type="submit" class="btn-popup-save" id="manualEditSaveBtn" disabled>Save Changes</button>
    </div>
</form>
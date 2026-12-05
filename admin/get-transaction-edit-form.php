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
$stmt = $conn->prepare("SELECT * FROM tb_journal_headers WHERE id = ? AND source = 'Auto-Project'");
$stmt->bind_param("i", $journal_id);
$stmt->execute();
$journal = $stmt->get_result()->fetch_assoc();

if (!$journal) {
    echo "<p>Journal not found or not a project transaction.</p>";
    exit;
}

/* ==================================================
2. CARI DATA TRANSAKSI DI PROJECT
================================================== */
$t_stmt = $conn->prepare(
    "SELECT * FROM tb_project_transactions 
    WHERE description = ? AND transaction_date = ? 
    LIMIT 1"
);
$t_stmt->bind_param("ss", $journal["description"], $journal["date"]);
$t_stmt->execute();
$transaction = $t_stmt->get_result()->fetch_assoc();

if (!$transaction) {
    echo "<p>Transaction data not found in project records.</p>";
    exit;
}
?>

<!-- =========================================
     HTML FORM EDIT TRANSAKSI (POPUP)
========================================== -->
<form id="editTransactionForm" class="edit-popup-form">
    <!-- Hidden Inputs untuk ID -->
    <input type="hidden" name="transaction_id" value="<?php echo $transaction['id']; ?>">
    <input type="hidden" name="project_id" value="<?php echo $transaction['project_id']; ?>">
    <input type="hidden" name="journal_id" value="<?php echo $journal_id; ?>">

    <!-- Baris 1: Date & Type -->
    <div class="popup-form-row">
        <div class="form-group">
            <label>Date *</label>
            <input type="date" name="transaction_date" value="<?php echo $transaction['transaction_date']; ?>" required>
        </div>
        <div class="form-group">
            <label>Type *</label>
            <select name="type" required>
                <option value="Income" <?php echo $transaction['type'] == 'Income' ? 'selected' : ''; ?>>Income</option>
                <option value="Expense" <?php echo $transaction['type'] == 'Expense' ? 'selected' : ''; ?>>Expense</option>
                <option value="Additional Fund" <?php echo $transaction['type'] == 'Additional Fund' ? 'selected' : ''; ?>>Additional Fund</option>
            </select>
        </div>
    </div>

    <!-- Baris 2: Description -->
    <div class="form-group">
        <label>Description *</label>
        <input type="text" name="description" value="<?php echo htmlspecialchars($transaction['description']); ?>" required>
    </div>

    <!-- Baris 3: Category -->
    <div class="form-group">
        <label>Category *</label>
        <select name="category" required>
            <option value="Customer Advance" <?php echo $transaction['category'] == 'Customer Advance' ? 'selected' : ''; ?>>Customer Advance</option>
            <option value="Final Payment" <?php echo $transaction['category'] == 'Final Payment' ? 'selected' : ''; ?>>Final Payment</option>
            <option value="Plant Expense" <?php echo $transaction['category'] == 'Plant Expense' ? 'selected' : ''; ?>>Plant Expense</option>
            <option value="Additional Fund" <?php echo $transaction['category'] == 'Additional Fund' ? 'selected' : ''; ?>>Additional Fund</option>
            <option value="Fund Repayment" <?php echo $transaction['category'] == 'Fund Repayment' ? 'selected' : ''; ?>>Fund Repayment</option>
        </select>
    </div>

    <!-- Baris 4: Qty, Unit, Unit Price -->
    <div class="popup-form-row-3">
        <div class="form-group">
            <label>Qty</label>
            <input type="number" name="quantity" value="<?php echo $transaction['quantity']; ?>" step="0.01">
        </div>
        <div class="form-group">
            <label>Unit</label>
            <input type="text" name="unit" value="<?php echo htmlspecialchars($transaction['unit']); ?>">
        </div>
        <div class="form-group">
            <label>Unit Price</label>
            <input type="number" name="unit_price" value="<?php echo $transaction['unit_price']; ?>" step="0.01">
        </div>
    </div>

    <!-- Baris 5: Total Amount -->
    <div class="form-group">
        <label>Total Amount *</label>
        <input type="number" name="total_amount" value="<?php echo $transaction['total_amount']; ?>" required>
    </div>

    <!-- Tombol Aksi -->
    <div class="popup-actions">
        <button type="button" class="btn-popup-cancel" onclick="closeEditPopup()">Cancel</button>
        <button type="submit" class="btn-popup-save">Save Changes</button>
    </div>
</form>
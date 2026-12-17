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
GET JOURNAL ID
================================================== */
if (!isset($_GET["journal_id"]) || !is_numeric($_GET["journal_id"])) {
    header("Location: general-journal.php");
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
    header("Location: general-journal.php");
    exit;
}

/* ==================================================
2. MAPPING journal_id → transaction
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
    header("Location: general-journal.php");
    exit;
}

$project_id = $transaction["project_id"];
$transaction_id = $transaction["id"];

/* ==================================================
3. GET PROJECT DATA
================================================== */
$p_stmt = $conn->prepare("SELECT * FROM tb_projects WHERE id = ?");
$p_stmt->bind_param("i", $project_id);
$p_stmt->execute();
$project = $p_stmt->get_result()->fetch_assoc();

/* ==================================================
4. AMBIL SEMUA AKUN DARI COA (untuk filter Expense)
================================================== */
$accounts_result = $conn->query("SELECT account_name, category FROM tb_chart_of_accounts ORDER BY account_code ASC");
$accounts_list = $accounts_result->fetch_all(MYSQLI_ASSOC);

/* ==================================================
FORM PROCESSING (UPDATE) — PERSIS edit-transaction.php
================================================== */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $transaction_date = $_POST["transaction_date"];
    $type = $_POST["transaction_type"];
    $description = trim($_POST["description"]);
    $category = trim($_POST["category"]);
    $quantity = !empty($_POST["quantity"]) ? $_POST["quantity"] : null;
    $unit = !empty($_POST["unit"]) ? trim($_POST["unit"]) : null;
    $unit_price = !empty($_POST["unit_price"]) ? $_POST["unit_price"] : null;
    $total_amount = $_POST["total_amount"];

    $debit_account_name = "";
    $credit_account_name = "";

    if ($type === "Income") {
        if ($category === "Customer Advance") {
            $debit_account_name = "Cash";
            $credit_account_name = "Customer Advance";
        } elseif ($category === "Final Payment") {
            $debit_account_name = "Cash";
            $credit_account_name = "Project Revenue";
        }
    } elseif ($type === "Expense") {
        $debit_account_name = $category;
        $credit_account_name = "Cash";
    } elseif ($type === "Additional Fund") {
        if ($category === "Additional Fund") {
            $debit_account_name = "Cash";
            $credit_account_name = "Additional Fund Payable";
        } elseif ($category === "Fund Repayment") {
            $debit_account_name = "Additional Fund Payable";
            $credit_account_name = "Cash";
        }
    }

    $acc_stmt = $conn->prepare("SELECT id FROM tb_chart_of_accounts WHERE account_name = ?");
    $acc_stmt->bind_param("s", $debit_account_name);
    $acc_stmt->execute();
    $debit_acc_id = $acc_stmt->get_result()->fetch_assoc()["id"] ?? null;

    $acc_stmt->bind_param("s", $credit_account_name);
    $acc_stmt->execute();
    $credit_acc_id = $acc_stmt->get_result()->fetch_assoc()["id"] ?? null;

    if (!$debit_acc_id || !$credit_acc_id) {
        die("Error: Akun tidak ditemukan di Chart of Accounts.");
    }

    $conn->begin_transaction();
    try {
        $update_stmt = $conn->prepare(
            "UPDATE tb_project_transactions 
            SET transaction_date = ?, type = ?, description = ?, category = ?, 
            quantity = ?, unit = ?, unit_price = ?, total_amount = ? 
            WHERE id = ? AND project_id = ?"
        );
        $update_stmt->bind_param(
            "ssssdsddii",
            $transaction_date, $type, $description, $category,
            $quantity, $unit, $unit_price, $total_amount,
            $transaction_id, $project_id
        );
        if (!$update_stmt->execute()) throw new Exception("Gagal update transaksi: " . $update_stmt->error);

        $journal_no_pattern = "J-PRO-" . $project_id . "-%";
        $old_description = $transaction["description"];

        $jh_stmt = $conn->prepare(
            "UPDATE tb_journal_headers 
            SET date = ?, description = ?, reference = ?, total_debit = ?, total_credit = ? 
            WHERE journal_no LIKE ? AND source = 'Auto-Project' AND description = ?"
        );
        $jh_stmt->bind_param(
            "sssddss",
            $transaction_date, $description, $category, $total_amount, $total_amount,
            $journal_no_pattern, $old_description
        );
        if (!$jh_stmt->execute()) throw new Exception("Gagal update journal header: " . $jh_stmt->error);

        $jl_stmt = $conn->prepare(
            "UPDATE tb_journal_lines jl 
            INNER JOIN tb_journal_headers jh ON jl.journal_header_id = jh.id 
            SET jl.account_id = ?, jl.debit = ? 
            WHERE jh.journal_no LIKE ? AND jh.source = 'Auto-Project' AND jh.description = ? AND jl.credit = 0"
        );
        $jl_stmt->bind_param("idss", $debit_acc_id, $total_amount, $journal_no_pattern, $old_description);
        if (!$jl_stmt->execute()) throw new Exception("Gagal update debit line: " . $jl_stmt->error);

        $jl_stmt2 = $conn->prepare(
            "UPDATE tb_journal_lines jl 
            INNER JOIN tb_journal_headers jh ON jl.journal_header_id = jh.id 
            SET jl.account_id = ?, jl.credit = ? 
            WHERE jh.journal_no LIKE ? AND jh.source = 'Auto-Project' AND jh.description = ? AND jl.debit = 0"
        );
        $jl_stmt2->bind_param("idss", $credit_acc_id, $total_amount, $journal_no_pattern, $old_description);
        if (!$jl_stmt2->execute()) throw new Exception("Gagal update credit line: " . $jl_stmt2->error);

        $conn->commit();
        // ✅ BEDA: Redirect ke General Journal, bukan Project Detail
        header("Location: general-journal.php?updated=1");
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        die("Error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Transaction | MG Landscaping</title>
    <link rel="stylesheet" href="admin-style.css">
</head>
<body>

<div class="form-container">
    <div class="form-header">
        <h1>Edit Transaction</h1>
        <p><?php echo htmlspecialchars($project["project_name"]); ?></p>
    </div>
    
    <form method="POST">
        <div class="form-group">
            <label for="transaction_date">Transaction Date *</label>
            <input type="date" id="transaction_date" name="transaction_date" 
                value="<?php echo htmlspecialchars($transaction["transaction_date"]); ?>" required>
        </div>
        
        <div class="form-group">
            <label for="transaction_type">Transaction Type *</label>
            <select id="transaction_type" name="transaction_type" required onchange="filterCategoryOptions()">
                <option value="">Select transaction type</option>
                <option value="Income" <?php echo $transaction["type"] === "Income" ? "selected" : ""; ?>>Income</option>
                <option value="Expense" <?php echo $transaction["type"] === "Expense" ? "selected" : ""; ?>>Expense</option>
                <option value="Additional Fund" <?php echo $transaction["type"] === "Additional Fund" ? "selected" : ""; ?>>Additional Fund</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="description">Description *</label>
            <input type="text" id="description" name="description" 
                value="<?php echo htmlspecialchars($transaction["description"]); ?>" 
                placeholder="Example: Tanaman Yuka" required>
        </div>
        
        <div class="form-group">
            <label for="category">Category *</label>
            <select id="category" name="category" required>
                <option value="">Select category</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="quantity">Quantity</label>
            <input type="number" id="quantity" name="quantity" 
                value="<?php echo htmlspecialchars($transaction["quantity"] ?? ''); ?>" 
                placeholder="Example: 12" min="0" step="0.01">
        </div>
        
        <div class="form-group">
            <label for="unit">Unit</label>
            <input type="text" id="unit" name="unit" 
                value="<?php echo htmlspecialchars($transaction["unit"] ?? ''); ?>" 
                placeholder="Example: pcs">
        </div>
        
        <div class="form-group">
            <label for="unit_price">Unit Price</label>
            <input type="number" id="unit_price" name="unit_price" 
                value="<?php echo htmlspecialchars($transaction["unit_price"] ?? ''); ?>" 
                placeholder="Example: 100000" min="0" step="0.01">
        </div>
        
        <div class="form-group">
            <label for="total_amount">Total Amount *</label>
            <input type="number" id="total_amount" name="total_amount" 
                value="<?php echo htmlspecialchars($transaction["total_amount"]); ?>" 
                placeholder="Enter total amount" min="0" step="0.01" required>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="save-button">Update Transaction</button>
            <a href="general-journal.php" class="cancel-button">Cancel</a>
        </div>
    </form>
</div>

<script>
// Data akun dari COA (untuk Expense)
var allAccountsEdit = <?php echo json_encode($accounts_list); ?>;
var currentCategory = "<?php echo htmlspecialchars($transaction['category']); ?>";
var currentType = "<?php echo htmlspecialchars($transaction['type']); ?>";

// ✅ MAPPING EKSPLISIT - PERSIS SAMA DENGAN LOGIKA PHP di edit-transaction.php
var incomeCategories = ['Customer Advance', 'Final Payment'];
var additionalFundCategories = ['Additional Fund', 'Fund Repayment'];

function filterCategoryOptions() {
    var typeSelect = document.getElementById('transaction_type');
    var catSelect = document.getElementById('category');
    var selectedType = typeSelect.value;
    
    catSelect.innerHTML = '<option value="">Select category</option>';
    
    if (!selectedType) {
        catSelect.disabled = true;
        return;
    }
    
    catSelect.disabled = false;
    var options = [];
    
    if (selectedType === 'Income') {
        // ✅ Hardcoded persis seperti PHP logic
        options = incomeCategories;
    } else if (selectedType === 'Additional Fund') {
        // ✅ Hardcoded persis seperti PHP logic
        options = additionalFundCategories;
    } else if (selectedType === 'Expense') {
        // Expense: ambil semua akun dari COA yang category-nya "expense"
        options = allAccountsEdit
            .filter(function(acc) {
                var c = (acc.category || '').toLowerCase();
                var n = (acc.account_name || '').toLowerCase();
                return c.indexOf('expense') !== -1 || n.indexOf('expense') !== -1;
            })
            .map(function(acc) { return acc.account_name; });
    }
    
    options.forEach(function(name) {
        var option = document.createElement('option');
        option.value = name;
        option.textContent = name;
        if (name === currentCategory) option.selected = true;
        catSelect.appendChild(option);
    });
}

// Jalankan saat halaman load (HALAMAN PENUH, jadi DOMContentLoaded PASTI JALAN ✅)
document.addEventListener('DOMContentLoaded', function() {
    filterCategoryOptions();
});
</script>

</body>
</html>
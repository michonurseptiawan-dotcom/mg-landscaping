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
GET PROJECT ID
================================================== */
if (!isset($_GET["project_id"]) || !is_numeric($_GET["project_id"])) {
    header("Location: dashboard.php");
    exit;
}
$project_id = (int) $_GET["project_id"];

/* ==================================================
GET PROJECT DATA
================================================== */
$stmt = $conn->prepare("SELECT * FROM tb_projects WHERE id = ?");
$stmt->bind_param("i", $project_id);
$stmt->execute();
$project = $stmt->get_result()->fetch_assoc();

if (!$project) {
    header("Location: dashboard.php");
    exit;
}

/* ==================================================
FORM PROCESSING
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
    
    /* ==================================================
    DETERMINE ACCOUNT IDs (dari tb_chart_of_accounts)
    ================================================== */
    $debit_account_name = "";
    $credit_account_name = "";
    
    // Mapping Kategori ke Akun sesuai Blueprint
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
    
    // Ambil ID Akun dari database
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
    
    /* ==================================================
    START DATABASE TRANSACTION
    ================================================== */
    $conn->begin_transaction();
    
    try {
        // 1. Insert ke tb_project_transactions
        $t_stmt = $conn->prepare(
            "INSERT INTO tb_project_transactions 
            (project_id, transaction_date, type, description, category, quantity, unit, unit_price, total_amount, balance) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0)"
        );
        $t_stmt->bind_param(
            "issssdsdd",
            $project_id,
            $transaction_date,
            $type,
            $description,
            $category,
            $quantity,
            $unit,
            $unit_price,
            $total_amount
        );
        if (!$t_stmt->execute()) throw new Exception("Gagal simpan transaksi: " . $t_stmt->error);
        
        // 2. Insert ke tb_journal_headers
        $journal_no = "J-PRO-" . $project_id . "-" . time();
        $jh_stmt = $conn->prepare(
            "INSERT INTO tb_journal_headers 
            (journal_no, date, description, reference, source, status, total_debit, total_credit) 
            VALUES (?, ?, ?, ?, 'Auto-Project', 'Draft', ?, ?)"
        );
        $jh_stmt->bind_param(
            "ssssdd",
            $journal_no,
            $transaction_date,
            $description,
            $category,
            $total_amount,
            $total_amount
        );
        if (!$jh_stmt->execute()) throw new Exception("Gagal simpan journal header: " . $jh_stmt->error);
        
        $journal_header_id = $conn->insert_id;
        
        // 3. Insert ke tb_journal_lines (Debit)
        $jl_stmt = $conn->prepare(
            "INSERT INTO tb_journal_lines (journal_header_id, account_id, debit, credit) 
            VALUES (?, ?, ?, 0)"
        );
        $jl_stmt->bind_param("iid", $journal_header_id, $debit_acc_id, $total_amount);
        if (!$jl_stmt->execute()) throw new Exception("Gagal simpan debit line: " . $jl_stmt->error);
        
        // 4. Insert ke tb_journal_lines (Credit)
        $jl_stmt2 = $conn->prepare(
            "INSERT INTO tb_journal_lines (journal_header_id, account_id, debit, credit) 
            VALUES (?, ?, 0, ?)"
        );
        $jl_stmt2->bind_param("iid", $journal_header_id, $credit_acc_id, $total_amount);
        if (!$jl_stmt2->execute()) throw new Exception("Gagal simpan credit line: " . $jl_stmt2->error);
        
        // 5. Commit
        $conn->commit();
        header("Location: project-detail.php?id=" . $project_id);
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
    <title>Add Transaction | MG Landscaping</title>
    <link rel="stylesheet" href="admin-style.css">
</head>
<body>

<div class="form-container">
    <div class="form-header">
        <h1>Add Transaction</h1>
        <p><?php echo htmlspecialchars($project["project_name"]); ?></p>
    </div>
    
    <form method="POST">
        <div class="form-group">
            <label for="transaction_date">Transaction Date *</label>
            <input type="date" id="transaction_date" name="transaction_date" required>
        </div>
        
        <div class="form-group">
            <label for="transaction_type">Transaction Type *</label>
            <select id="transaction_type" name="transaction_type" required>
                <option value="">Select transaction type</option>
                <option value="Income">Income</option>
                <option value="Expense">Expense</option>
                <option value="Additional Fund">Additional Fund</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="description">Description *</label>
            <input type="text" id="description" name="description" placeholder="Example: Tanaman Yuka" required>
        </div>
        
        <div class="form-group">
            <label for="category">Category *</label>
            <select id="category" name="category" required>
                <option value="">Select category</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="quantity">Quantity</label>
            <input type="number" id="quantity" name="quantity" placeholder="Example: 12" min="0" step="0.01">
        </div>
        
        <div class="form-group">
            <label for="unit">Unit</label>
            <input type="text" id="unit" name="unit" placeholder="Example: pcs">
        </div>
        
        <div class="form-group">
            <label for="unit_price">Unit Price</label>
            <input type="number" id="unit_price" name="unit_price" placeholder="Example: 100000" min="0" step="0.01">
        </div>
        
        <div class="form-group">
            <label for="total_amount">Total Amount *</label>
            <input type="number" id="total_amount" name="total_amount" placeholder="Enter total amount" min="0" step="0.01" required>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="save-button">Save Transaction</button>
            <a href="project-detail.php?id=<?php echo $project_id; ?>" class="cancel-button">Cancel</a>
        </div>
    </form>
</div>

<script src="transaction.js"></script>

</body>
</html>
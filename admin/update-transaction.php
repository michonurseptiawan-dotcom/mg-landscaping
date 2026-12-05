<?php
/* ==================================================
DATABASE CONNECTION & SESSION
================================================== */
require_once "../config/database.php";
session_start();
if (!isset($_SESSION["admin_username"])) {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

/* ==================================================
HANDLE POST REQUEST
================================================== */
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["success" => false, "message" => "Invalid request"]);
    exit;
}

/* ==================================================
GET FORM DATA
================================================== */
$transaction_id = (int) $_POST["transaction_id"];
$project_id = (int) $_POST["project_id"];
$journal_id = (int) $_POST["journal_id"];
$transaction_date = $_POST["transaction_date"];
$type = $_POST["type"];
$description = trim($_POST["description"]);
$category = $_POST["category"];
$quantity = !empty($_POST["quantity"]) ? $_POST["quantity"] : null;
$unit = !empty($_POST["unit"]) ? trim($_POST["unit"]) : null;
$unit_price = !empty($_POST["unit_price"]) ? $_POST["unit_price"] : null;
$total_amount = (float) $_POST["total_amount"];

/* ==================================================
DETERMINE ACCOUNT IDs
================================================== */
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

// Ambil ID Akun dari database
$acc_stmt = $conn->prepare("SELECT id FROM tb_chart_of_accounts WHERE account_name = ?");

$acc_stmt->bind_param("s", $debit_account_name);
$acc_stmt->execute();
$debit_acc_id = $acc_stmt->get_result()->fetch_assoc()["id"] ?? null;

$acc_stmt->bind_param("s", $credit_account_name);
$acc_stmt->execute();
$credit_acc_id = $acc_stmt->get_result()->fetch_assoc()["id"] ?? null;

if (!$debit_acc_id || !$credit_acc_id) {
    echo json_encode(["success" => false, "message" => "Account not found in Chart of Accounts"]);
    exit;
}

/* ==================================================
START DATABASE TRANSACTION
================================================== */
$conn->begin_transaction();
try {
    // 1. Update di tb_project_transactions
    $update_stmt = $conn->prepare(
        "UPDATE tb_project_transactions 
        SET transaction_date = ?, type = ?, description = ?, category = ?, 
            quantity = ?, unit = ?, unit_price = ?, total_amount = ?
        WHERE id = ? AND project_id = ?"
    );
    // PERBAIKAN: Hapus spasi, urutan tipe yang benar (10 variabel)
    $update_stmt->bind_param(
        "ssssdsddii",
        $transaction_date,
        $type,
        $description,
        $category,
        $quantity,
        $unit,
        $unit_price,
        $total_amount,
        $transaction_id,
        $project_id
    );
    if (!$update_stmt->execute()) throw new Exception("Failed to update transaction: " . $update_stmt->error);

    // 2. Update journal header
    $jh_stmt = $conn->prepare(
        "UPDATE tb_journal_headers 
        SET date = ?, description = ?, reference = ?, total_debit = ?, total_credit = ?
        WHERE id = ?"
    );
    $jh_stmt->bind_param(
        "sssddi",
        $transaction_date,
        $description,
        $category,
        $total_amount,
        $total_amount,
        $journal_id
    );
    if (!$jh_stmt->execute()) throw new Exception("Failed to update journal header: " . $jh_stmt->error);

    // 3. Update journal lines (Debit)
    $jl_stmt = $conn->prepare(
        "UPDATE tb_journal_lines 
        SET account_id = ?, debit = ?
        WHERE journal_header_id = ? AND credit = 0"
    );
    $jl_stmt->bind_param("idi", $debit_acc_id, $total_amount, $journal_id);
    if (!$jl_stmt->execute()) throw new Exception("Failed to update debit line: " . $jl_stmt->error);

    // 4. Update journal lines (Credit)
    $jl_stmt2 = $conn->prepare(
        "UPDATE tb_journal_lines 
        SET account_id = ?, credit = ?
        WHERE journal_header_id = ? AND debit = 0"
    );
    $jl_stmt2->bind_param("idi", $credit_acc_id, $total_amount, $journal_id);
    if (!$jl_stmt2->execute()) throw new Exception("Failed to update credit line: " . $jl_stmt2->error);

    // 5. Commit
    $conn->commit();
    echo json_encode(["success" => true, "message" => "Transaction updated successfully"]);
    exit;

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
    exit;
}
?>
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
HANDLE POST REQUEST
================================================== */
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: dashboard.php");
    exit;
}

/* ==================================================
GET & SANITIZE FORM DATA
================================================== */
$id = (int) $_POST["id"];
$project_id = (int) $_POST["project_id"];
$transaction_date = $_POST["transaction_date"];
$type = trim($_POST["type"]);
$description = trim($_POST["description"]);
$category = trim($_POST["category"]);
$quantity = !empty($_POST["quantity"]) ? (float) $_POST["quantity"] : null;
$unit = !empty($_POST["unit"]) ? trim($_POST["unit"]) : null;
$unit_price = !empty($_POST["unit_price"]) ? (float) $_POST["unit_price"] : null;
$total_amount = (float) $_POST["total_amount"];

/* ==================================================
LANGKAH 1: UPDATE tb_project_transactions
================================================== */
$stmt = $conn->prepare(
    "UPDATE tb_project_transactions 
    SET transaction_date = ?, type = ?, description = ?, category = ?, 
        quantity = ?, unit = ?, unit_price = ?, total_amount = ? 
    WHERE id = ?"
);
$stmt->bind_param("ssssssddi", $transaction_date, $type, $description, $category, $quantity, $unit, $unit_price, $total_amount, $id);

if (!$stmt->execute()) {
    header("Location: project-detail.php?id=$project_id&error=" . urlencode("Failed to update transaction: " . $conn->error));
    exit;
}

/* ==================================================
LANGKAH 2: AUTO-SYNC KE GENERAL JOURNAL (Jika Ada journal_header_id)
================================================== */
// Cek apakah kolom journal_header_id ada di tabel
$column_check = $conn->query("SHOW COLUMNS FROM tb_project_transactions LIKE 'journal_header_id'");
$column_exists = ($column_check && $column_check->num_rows > 0);

if ($column_exists) {
    // Cek apakah transaksi ini sudah terhubung ke jurnal
    $check_stmt = $conn->prepare("SELECT journal_header_id FROM tb_project_transactions WHERE id = ?");
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result()->fetch_assoc();
    
    if ($check_result && !empty($check_result['journal_header_id'])) {
        $journal_header_id = (int) $check_result['journal_header_id'];
        
        // 2a. Update tb_journal_headers (tanggal, deskripsi, total debit/credit)
        // Hanya update jika status masih 'Draft' (jurnal yang sudah Posted tidak diubah)
        $header_stmt = $conn->prepare(
            "UPDATE tb_journal_headers 
            SET date = ?, description = ?, total_debit = ?, total_credit = ? 
            WHERE id = ? AND status = 'Draft'"
        );
        $header_stmt->bind_param("sdddi", $transaction_date, $description, $total_amount, $total_amount, $journal_header_id);
        $header_stmt->execute();
        
        // 2b. Update tb_journal_lines (nominal debit & credit)
        // Logic cerdas: 
        // - account_id = 1 (Cash) → Income: Debit, Expense: Credit
        // - account_id != 1 (Kategori) → Income: Credit, Expense: Debit
        $lines_stmt = $conn->prepare("SELECT id, account_id FROM tb_journal_lines WHERE journal_header_id = ?");
        $lines_stmt->bind_param("i", $journal_header_id);
        $lines_stmt->execute();
        $lines_result = $lines_stmt->get_result();
        
        $update_line_stmt = $conn->prepare("UPDATE tb_journal_lines SET debit = ?, credit = ? WHERE id = ?");
        
        while ($line = $lines_result->fetch_assoc()) {
            $line_id = (int) $line['id'];
            $account_id = (int) $line['account_id'];
            
            if ($account_id == 1) {
                // Cash account (id=1)
                if ($type === "Income") {
                    $debit = $total_amount;
                    $credit = 0;
                } else {
                    $debit = 0;
                    $credit = $total_amount;
                }
            } else {
                // Non-cash account (kategori)
                if ($type === "Income") {
                    $debit = 0;
                    $credit = $total_amount;
                } else {
                    $debit = $total_amount;
                    $credit = 0;
                }
            }
            
            $update_line_stmt->bind_param("ddi", $debit, $credit, $line_id);
            $update_line_stmt->execute();
        }
        
        $success_msg = "Transaction updated & journal synced successfully!";
    } else {
        $success_msg = "Transaction updated successfully!";
    }
} else {
    $success_msg = "Transaction updated successfully!";
}

/* ==================================================
REDIRECT KEMBALI KE PROJECT DETAIL
================================================== */
header("Location: project-detail.php?id=$project_id&success=" . urlencode($success_msg));
exit;
?>
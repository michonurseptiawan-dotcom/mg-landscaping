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
$project_id = (int) $_POST["project_id"];
$transaction_date = $_POST["transaction_date"];
$type = trim($_POST["type"]); // Income, Expense, atau Additional Fund
$description = trim($_POST["description"]);
$category = trim($_POST["category"]);

$quantity = !empty($_POST["quantity"]) ? (float) $_POST["quantity"] : null;
$unit = !empty($_POST["unit"]) ? trim($_POST["unit"]) : null;
$unit_price = !empty($_POST["unit_price"]) ? (float) $_POST["unit_price"] : null;
$total_amount = (float) $_POST["total_amount"];

/* ==================================================
LANGKAH 1: INSERT KE tb_project_transactions
================================================== */
$stmt = $conn->prepare(
    "INSERT INTO tb_project_transactions 
    (project_id, transaction_date, type, description, category, quantity, unit, unit_price, total_amount) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
);
$stmt->bind_param("isssssddd", $project_id, $transaction_date, $type, $description, $category, $quantity, $unit, $unit_price, $total_amount);

if (!$stmt->execute()) {
    header("Location: project-detail.php?id=$project_id&error=" . urlencode("Failed to add transaction: " . $conn->error));
    exit;
}

// Ambil ID transaksi yang baru saja dibuat
$transaction_id = $stmt->insert_id;

/* ==================================================
LANGKAH 2: AUTO-CREATE DRAFT JOURNAL ENTRY
================================================== */
// Kita asumsikan Account ID untuk "Cash" adalah 1 (sesuai screenshot database kamu)
$cash_account_id = 1; 

// Cari Account ID untuk Kategori (Cocokkan nama kategori dengan account_name di COA)
$cat_stmt = $conn->prepare("SELECT id FROM tb_chart_of_accounts WHERE account_name = ? LIMIT 1");
$cat_stmt->bind_param("s", $category);
$cat_stmt->execute();
$cat_result = $cat_stmt->get_result()->fetch_assoc();
$category_account_id = $cat_result ? (int) $cat_result['id'] : null;

// Hanya buat jurnal jika kita menemukan akun kategorinya di COA
if ($category_account_id) {
    
    // Tentukan Debit/Kredit berdasarkan Tipe
    // Income & Additional Fund = Uang Masuk (Dr Cash, Cr Category)
    // Expense = Uang Keluar (Dr Category, Cr Cash)
    if ($type === "Income" || $type === "Additional Fund") {
        $cash_debit = $total_amount;
        $cash_credit = 0;
        $cat_debit = 0;
        $cat_credit = $total_amount;
    } else { // Expense
        $cash_debit = 0;
        $cash_credit = $total_amount;
        $cat_debit = $total_amount;
        $cat_credit = 0;
    }

    // 2a. Insert ke tb_journal_headers (Status: Draft)
    $header_stmt = $conn->prepare(
        "INSERT INTO tb_journal_headers (date, description, total_debit, total_credit, status) 
        VALUES (?, ?, ?, ?, 'Draft')"
    );
    $header_stmt->bind_param("sddd", $transaction_date, $description, $total_amount, $total_amount);
    $header_stmt->execute();
    $journal_header_id = $header_stmt->insert_id;

    // 2b. Insert ke tb_journal_lines (2 baris: Cash & Category)
    $line_stmt = $conn->prepare(
        "INSERT INTO tb_journal_lines (journal_header_id, account_id, debit, credit) 
        VALUES (?, ?, ?, ?)"
    );
    
    // Baris 1: Cash
    $line_stmt->bind_param("iidd", $journal_header_id, $cash_account_id, $cash_debit, $cash_credit);
    $line_stmt->execute();
    
    // Baris 2: Category
    $line_stmt->bind_param("iidd", $journal_header_id, $category_account_id, $cat_debit, $cat_credit);
    $line_stmt->execute();

    // 2c. Update tb_project_transactions dengan journal_header_id (Hubungkan!)
    $link_stmt = $conn->prepare("UPDATE tb_project_transactions SET journal_header_id = ? WHERE id = ?");
    $link_stmt->bind_param("ii", $journal_header_id, $transaction_id);
    $link_stmt->execute();
    
    $success_msg = "Transaction added & Journal Draft created!";
} else {
    $success_msg = "Transaction added! (Note: Category '$category' not found in COA, so no Journal created.)";
}

/* ==================================================
REDIRECT
================================================== */
header("Location: project-detail.php?id=$project_id&success=" . urlencode($success_msg));
exit;
?>
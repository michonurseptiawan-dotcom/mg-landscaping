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
    header("Location: coa.php");
    exit;
}

/* ==================================================
GET & SANITIZE FORM DATA
================================================== */
$account_id = (int) $_POST["account_id"];
$account_code = trim($_POST["account_code"]);
$account_name = trim($_POST["account_name"]);
$category = trim($_POST["category"]);
$normal_balance = trim($_POST["normal_balance"]);

/* ==================================================
VALIDASI INPUT
================================================== */
if (empty($account_code) || empty($account_name) || empty($category) || empty($normal_balance)) {
    header("Location: coa.php?error=" . urlencode("All fields are required!") . "&edit=1&id=$account_id&code=" . urlencode($account_code) . "&name=" . urlencode($account_name) . "&category=$category&normal_balance=$normal_balance");
    exit;
}

/* ==================================================
CEK KODE AKUN GANDA (DUPLIKAT) - KECUALI DIRI SENDIRI
================================================== */
$check_stmt = $conn->prepare("SELECT id FROM tb_chart_of_accounts WHERE account_code = ? AND id != ?");
$check_stmt->bind_param("si", $account_code, $account_id);
$check_stmt->execute();
$check_stmt->store_result();

if ($check_stmt->num_rows > 0) {
    header("Location: coa.php?error=" . urlencode("Account Code '" . $account_code . "' already exists!") . "&edit=1&id=$account_id&code=" . urlencode($account_code) . "&name=" . urlencode($account_name) . "&category=$category&normal_balance=$normal_balance");
    exit;
}

/* ==================================================
UPDATE KE DATABASE
================================================== */
$update_stmt = $conn->prepare(
    "UPDATE tb_chart_of_accounts 
    SET account_code = ?, account_name = ?, category = ?, normal_balance = ? 
    WHERE id = ?"
);
$update_stmt->bind_param("ssssi", $account_code, $account_name, $category, $normal_balance, $account_id);

if ($update_stmt->execute()) {
    if ($update_stmt->affected_rows > 0) {
        header("Location: coa.php?success=" . urlencode("Account '" . $account_name . "' updated successfully!"));
        exit;
    } else {
        header("Location: coa.php?error=" . urlencode("No changes were made."));
        exit;
    }
} else {
    header("Location: coa.php?error=" . urlencode("Failed to update account: " . $conn->error) . "&edit=1&id=$account_id&code=" . urlencode($account_code) . "&name=" . urlencode($account_name) . "&category=$category&normal_balance=$normal_balance");
    exit;
}
?>
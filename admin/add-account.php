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
$account_code = trim($_POST["account_code"]);
$account_name = trim($_POST["account_name"]);
$category = trim($_POST["category"]);
$normal_balance = trim($_POST["normal_balance"]);

/* ==================================================
VALIDASI INPUT
================================================== */
if (empty($account_code) || empty($account_name) || empty($category) || empty($normal_balance)) {
    header("Location: coa.php?error=" . urlencode("All fields are required!"));
    exit;
}

/* ==================================================
CEK KODE AKUN GANDA (DUPLIKAT)
================================================== */
$check_stmt = $conn->prepare("SELECT id FROM tb_chart_of_accounts WHERE account_code = ?");
$check_stmt->bind_param("s", $account_code);
$check_stmt->execute();
$check_stmt->store_result();

if ($check_stmt->num_rows > 0) {
    header("Location: coa.php?error=" . urlencode("Account Code '" . $account_code . "' already exists!"));
    exit;
}

/* ==================================================
INSERT KE DATABASE
================================================== */
$insert_stmt = $conn->prepare(
    "INSERT INTO tb_chart_of_accounts (account_code, account_name, category, normal_balance) 
    VALUES (?, ?, ?, ?)"
);
$insert_stmt->bind_param("ssss", $account_code, $account_name, $category, $normal_balance);

if ($insert_stmt->execute()) {
    // Sukses: Redirect ke COA dengan pesan sukses
    header("Location: coa.php?success=" . urlencode("Account '" . $account_name . "' added successfully!"));
    exit;
} else {
    // Gagal: Redirect ke COA dengan pesan error
    header("Location: coa.php?error=" . urlencode("Failed to add account: " . $conn->error));
    exit;
}
?>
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
$journal_id = (int) $_POST["journal_id"];
$journal_date = $_POST["journal_date"];
$description = trim($_POST["description"]);
$reference = trim($_POST["reference"]);
$accounts = $_POST["account_id"];
$debits = $_POST["debit"];
$credits = $_POST["credit"];

/* ==================================================
VALIDASI
================================================== */
// Hitung total debit & kredit
$total_debit = 0;
$total_credit = 0;
foreach ($debits as $d) $total_debit += (float) $d;
foreach ($credits as $c) $total_credit += (float) $c;

// Validasi balance
if ($total_debit != $total_credit) {
    echo json_encode(["success" => false, "message" => "Journal is not balanced! Total Debit must equal Total Credit."]);
    exit;
}

// Validasi deskripsi
if (empty($description)) {
    echo json_encode(["success" => false, "message" => "Description is required."]);
    exit;
}

// Validasi minimal 1 baris
if (count($accounts) === 0) {
    echo json_encode(["success" => false, "message" => "Please add at least one journal line."]);
    exit;
}

/* ==================================================
START DATABASE TRANSACTION
================================================== */
$conn->begin_transaction();
try {
    // 1. Update journal header
    $jh_stmt = $conn->prepare(
        "UPDATE tb_journal_headers 
        SET date = ?, description = ?, reference = ?, total_debit = ?, total_credit = ?
        WHERE id = ? AND source = 'Manual' AND status = 'Draft'"
    );
    $jh_stmt->bind_param(
        "sssddi",
        $journal_date,
        $description,
        $reference,
        $total_debit,
        $total_credit,
        $journal_id
    );
    if (!$jh_stmt->execute()) throw new Exception("Failed to update journal header: " . $jh_stmt->error);

    // Cek apakah header berhasil diupdate (harus ada 1 row affected)
    if ($jh_stmt->affected_rows === 0) {
        throw new Exception("Journal not found or already posted.");
    }

    // 2. Hapus semua journal lines lama
    $del_stmt = $conn->prepare("DELETE FROM tb_journal_lines WHERE journal_header_id = ?");
    $del_stmt->bind_param("i", $journal_id);
    if (!$del_stmt->execute()) throw new Exception("Failed to delete old journal lines: " . $del_stmt->error);

    // 3. Insert journal lines baru
    $jl_stmt = $conn->prepare(
        "INSERT INTO tb_journal_lines (journal_header_id, account_id, debit, credit) 
        VALUES (?, ?, ?, ?)"
    );
    
    for ($i = 0; $i < count($accounts); $i++) {
        $acc_id = (int) $accounts[$i];
        $debit_val = !empty($debits[$i]) ? (float) $debits[$i] : 0;
        $credit_val = !empty($credits[$i]) ? (float) $credits[$i] : 0;

        // Skip baris kosong (debit dan credit sama-sama 0)
        if ($debit_val == 0 && $credit_val == 0) continue;

        $jl_stmt->bind_param("iidd", $journal_id, $acc_id, $debit_val, $credit_val);
        if (!$jl_stmt->execute()) throw new Exception("Failed to insert journal line: " . $jl_stmt->error);
    }

    // 4. Commit transaction
    $conn->commit();
    echo json_encode(["success" => true, "message" => "Journal updated successfully"]);
    exit;

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
    exit;
}
?>
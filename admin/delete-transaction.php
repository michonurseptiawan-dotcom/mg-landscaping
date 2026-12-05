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
GET TRANSACTION ID & PROJECT ID
================================================== */
if (!isset($_GET["id"]) || !isset($_GET["project_id"])) {
    header("Location: dashboard.php");
    exit;
}

$transaction_id = (int) $_GET["id"];
$project_id = (int) $_GET["project_id"];

/* ==================================================
HAPUS TRANSAKSI & JURNAL TERKAIT
================================================== */
$conn->begin_transaction();
try {
    // 1. Cari journal_header_id yang terkait dengan transaksi ini
    // (Kita asumsikan journal header dibuat dengan reference = description transaksi)
    // Untuk simplicity, kita cari berdasarkan description & date yang cocok
    
    // Ambil data transaksi dulu
    $t_stmt = $conn->prepare("SELECT * FROM tb_project_transactions WHERE id = ? AND project_id = ?");
    $t_stmt->bind_param("ii", $transaction_id, $project_id);
    $t_stmt->execute();
    $transaction = $t_stmt->get_result()->fetch_assoc();

    if (!$transaction) {
        throw new Exception("Transaksi tidak ditemukan.");
    }

    // 2. Hapus journal lines yang terkait (cari berdasarkan reference = description)
    $jl_stmt = $conn->prepare(
        "DELETE jl FROM tb_journal_lines jl
         INNER JOIN tb_journal_headers jh ON jl.journal_header_id = jh.id
         WHERE jh.reference = ? AND jh.source = 'Auto-Project' AND jh.description = ?"
    );
    $jl_stmt->bind_param("ss", $transaction["category"], $transaction["description"]);
    $jl_stmt->execute();

    // 3. Hapus journal headers yang terkait
    $jh_stmt = $conn->prepare(
        "DELETE FROM tb_journal_headers 
         WHERE reference = ? AND source = 'Auto-Project' AND description = ?"
    );
    $jh_stmt->bind_param("ss", $transaction["category"], $transaction["description"]);
    $jh_stmt->execute();

    // 4. Hapus transaksi dari tb_project_transactions
    $del_stmt = $conn->prepare("DELETE FROM tb_project_transactions WHERE id = ? AND project_id = ?");
    $del_stmt->bind_param("ii", $transaction_id, $project_id);
    if (!$del_stmt->execute()) throw new Exception("Gagal menghapus transaksi.");

    $conn->commit();
    
    // Redirect kembali ke project detail dengan pesan sukses
    header("Location: project-detail.php?id=" . $project_id . "&deleted=1");
    exit;

} catch (Exception $e) {
    $conn->rollback();
    die("Error: " . $e->getMessage());
}
?>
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
if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: general-journal.php");
    exit;
}

$journal_id = (int) $_GET["id"];

/* ==================================================
UPDATE STATUS JADI POSTED
================================================== */
$stmt = $conn->prepare("UPDATE tb_journal_headers SET status = 'Posted' WHERE id = ? AND status = 'Draft'");
$stmt->bind_param("i", $journal_id);

if ($stmt->execute()) {
    header("Location: general-journal.php?posted=1");
} else {
    header("Location: general-journal.php?error=1");
}
exit;
?>
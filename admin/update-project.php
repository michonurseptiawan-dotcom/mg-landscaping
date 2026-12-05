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
$project_name = trim($_POST["project_name"]);
$client_name = trim($_POST["client_name"]);
$location = trim($_POST["location"]);
$project_value = (float) $_POST["project_value"];
$start_date = $_POST["start_date"];
$end_date = !empty($_POST["end_date"]) ? $_POST["end_date"] : null;
$status = trim($_POST["status"]);
$notes = !empty($_POST["notes"]) ? trim($_POST["notes"]) : null;

/* ==================================================
VALIDASI INPUT
================================================== */
if (empty($project_name) || empty($client_name) || empty($location) || empty($start_date) || empty($status)) {
    header("Location: dashboard.php?error=" . urlencode("All required fields must be filled!"));
    exit;
}

/* ==================================================
UPDATE KE DATABASE
================================================== */
$stmt = $conn->prepare(
    "UPDATE tb_projects 
    SET project_name = ?, client_name = ?, location = ?, project_value = ?, 
        start_date = ?, end_date = ?, status = ?, notes = ? 
    WHERE id = ?"
);

// s = string, d = double (untuk angka desimal project_value), i = integer
$stmt->bind_param("sssdssssi", $project_name, $client_name, $location, $project_value, $start_date, $end_date, $status, $notes, $project_id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        header("Location: dashboard.php?success=" . urlencode("Project '" . $project_name . "' updated successfully!"));
        exit;
    } else {
        header("Location: dashboard.php?error=" . urlencode("No changes were made."));
        exit;
    }
} else {
    header("Location: dashboard.php?error=" . urlencode("Failed to update project: " . $conn->error));
    exit;
}
?>
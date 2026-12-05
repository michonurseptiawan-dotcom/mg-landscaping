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
INSERT KE DATABASE
================================================== */
$stmt = $conn->prepare(
    "INSERT INTO tb_projects (project_name, client_name, location, project_value, start_date, end_date, status, notes) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
);

$stmt->bind_param("sssdssss", $project_name, $client_name, $location, $project_value, $start_date, $end_date, $status, $notes);

if ($stmt->execute()) {
    header("Location: dashboard.php?success=" . urlencode("Project '" . $project_name . "' added successfully!"));
    exit;
} else {
    header("Location: dashboard.php?error=" . urlencode("Failed to add project: " . $conn->error));
    exit;
}
?>
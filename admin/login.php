<?php
/* ==================================================
DATABASE CONNECTION
================================================== */
require_once "../config/database.php";

/* ==================================================
SESSION START
================================================== */
session_start();

// Jika sudah login, langsung ke dashboard
if (isset($_SESSION["admin_username"])) {
    header("Location: dashboard.php");
    exit;
}

/* ==================================================
LOGIN PROCESS
================================================== */
$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"]);
    $password = $_POST["password"];

    /* ==================================================
    CHECK USERNAME DI TABEL tb_users
    ================================================== */
    $stmt = $conn->prepare(
        "SELECT * FROM tb_users WHERE username = ?"
    );
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    /* ==================================================
    VERIFIKASI PASSWORD (Plain Text)
    ================================================== */
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user["password"])) {
            $_SESSION["admin_username"] = $user["username"];
            $_SESSION["admin_role"] = $user["role"];
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Password salah.";
        }
    } else {
        $error = "Username tidak ditemukan.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | MG Landscaping</title>
    <link rel="stylesheet" href="admin-style.css">
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>MG Landscaping</h1>
            <p>Admin Login</p>
        </div>

        <?php if ($error): ?>
            <p class="login-error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="Enter username" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter password" required>
            </div>

            <button type="submit" class="login-button">Login</button>
        </form>

        <a href="../index.php" class="back-home">← Back to Website</a>
    </div>
</body>
</html>
<?php
// Mulai session untuk bahasa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set default bahasa ke 'en'
if (!isset($_SESSION['lang'])) {
    $_SESSION['lang'] = 'en';
}

// Handle perubahan bahasa dari URL (?lang=id atau ?lang=en)
if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'id'])) {
    $_SESSION['lang'] = $_GET['lang'];
    // Redirect ke halaman yang sama tanpa parameter ?lang= agar URL bersih
    header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
}

$lang = $_SESSION['lang'];
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'MG Landscaping'; ?></title>
    
    <!-- Link ke CSS BARU -->
    <link rel="stylesheet" href="landing-style.css">
    <!-- Font Awesome untuk Icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <!-- NAVBAR DENGAN EFEK KACA BURAM (GLASSMORPHISM) -->
    <nav class="navbar glass-effect">
        <!-- Logo Gambar -->
        <a href="index.php" class="logo-link">
            <!-- GANTI 'Image/logo.png' DENGAN NAMA FILE LOGO KAMU -->
            <img src="Image/logo.png" alt="MG Landscaping Logo" class="logo-img">
        </a>

        <!-- Tombol Hamburger (Hanya muncul di Mobile) -->
        <button class="mobile-menu-btn" onclick="toggleMobileMenu()">
            <i class="fa-solid fa-bars"></i>
        </button>

        <!-- Menu Links & Actions -->
        <div class="nav-links" id="mainNav">
            <a href="index.php"><?php echo ($lang == 'id') ? 'Beranda' : 'Home'; ?></a>
            <a href="about.php"><?php echo ($lang == 'id') ? 'Tentang Kami' : 'About Us'; ?></a>
            <a href="services.php"><?php echo ($lang == 'id') ? 'Layanan' : 'Services'; ?></a>
            <a href="projects.php"><?php echo ($lang == 'id') ? 'Proyek' : 'Projects'; ?></a>
            <a href="servicerequest.php"><?php echo ($lang == 'id') ? 'Ajukan Jasa' : 'Service Request'; ?></a>

            <!-- Kanan: Bahasa & Admin -->
            <div class="nav-actions">
                <div class="lang-switch">
                    <a href="?lang=en" class="<?php echo $lang == 'en' ? 'active' : ''; ?>">EN</a>
                    <span class="divider">|</span>
                    <a href="?lang=id" class="<?php echo $lang == 'id' ? 'active' : ''; ?>">ID</a>
                </div>
                
                <a href="admin/login.php" class="admin-btn" title="Admin Login">
                    <i class="fa-solid fa-user"></i>
                </a>
            </div>
        </div>
    </nav>

    <!-- Script untuk Mobile Menu -->
    <script>
        function toggleMobileMenu() {
            document.getElementById('mainNav').classList.toggle('active');
        }
    </script>
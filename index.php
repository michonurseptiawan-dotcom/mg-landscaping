<?php 
// Set judul halaman khusus untuk Home
$pageTitle = "MG Landscaping - Creating Beautiful Spaces"; 
include 'header.php'; 
?>

<!-- =========================================
HERO SECTION
========================================== -->
<section class="hero">
    <div class="hero-content">
        <span class="hero-subtitle">LANDSCAPE DESIGN & MAINTENANCE</span>
        <h1><?php echo ($lang == 'id') ? 'Menciptakan Ruang Indah' : 'Creating Beautiful Spaces'; ?></h1>
        <p class="hero-description">
            <?php echo ($lang == 'id') 
                ? 'Spesialis lanskap tropis dengan sentuhan elegan, kami mengubah ruang luar ruangan menjadi tempat peristirahatan yang menakjubkan. Layanan lengkap kami meliputi desain, pembangunan, penyediaan tanaman, dan perawatan yang disesuaikan untuk properti terbaik di Bali.' 
                : 'Specializing in tropical landscaping with an elegant touch, we turn outdoor spaces into stunning retreats. Our comprehensive services include design, build, plant supply, and maintenance tailored for Bali\'s finest properties.'; 
            ?>
        </p>
        <a href="#about" class="btn"><?php echo ($lang == 'id') ? 'Tentang Kami' : 'About Us'; ?></a>
    </div>
</section>

<!-- =========================================
ABOUT SECTION
========================================== -->
<section class="about" id="about">
    <div class="about-image">
        <!-- Ganti dengan gambar about kamu -->
        <img src="Image/image4.jpeg" alt="About MG Landscaping">
    </div>
    <div class="about-content">
        <span class="section-label">ABOUT US</span>
        <h2><?php echo ($lang == 'id') ? 'Wujudkan Taman Impian Anda dengan Kepercayaan Penuh' : 'Bring Your Ideal Garden to Life with Complete Trust'; ?></h2>
        <p>
            <?php echo ($lang == 'id') 
                ? 'Perjalanan kami di bidang lanskap dimulai pada tahun 2018, berawal dari taman residensial intim dan ruang kantor. Selama bertahun-tahun, dedikasi dan keahlian langsung kami memungkinkan kami untuk berkembang dan mengambil proyek komersial yang lebih besar, termasuk hotel resor dan apartemen.' 
                : 'Our journey in landscaping began back in 2018, starting out with intimate residential gardens and office spaces. Over the years, our dedication and hands-on expertise have allowed us to scale up and take on larger commercial ventures, including resort hotels and apartments.'; 
            ?>
        </p>
        <p>
            <?php echo ($lang == 'id') 
                ? 'MG Landscaping adalah studio desain dan bangun lanskap berbasis di Bali yang didedikasikan untuk menciptakan lingkungan luar ruangan yang rimbun, fungsional, dan berkelanjutan.' 
                : 'MG Landscaping is a Bali-based landscape design and build studio dedicated to crafting lush, functional, and sustainable outdoor environments.'; 
            ?>
        </p>
    </div>
</section>

<!-- =========================================
VALUES SECTION
========================================== -->
<section class="values">
    <div class="section-heading">
        <span class="section-label">WHY MG LANDSCAPING</span>
        <h2><?php echo ($lang == 'id') ? 'Solusi Lanskap untuk Setiap Kebutuhan' : 'Landscaping Solutions for Every Need'; ?></h2>
    </div>
    <div class="value-container">
        <div class="value-card">
            <span class="value-number">01</span>
            <h3><?php echo ($lang == 'id') ? 'Pengalaman' : 'Experience'; ?></h3>
            <p><?php echo ($lang == 'id') ? 'Didukung oleh pengalaman dalam menangani berbagai proyek lanskap.' : 'Supported by experience in handling a wide range of landscaping projects.'; ?></p>
        </div>
        <div class="value-card">
            <span class="value-number">02</span>
            <h3><?php echo ($lang == 'id') ? 'Kualitas Pekerjaan' : 'Quality Work'; ?></h3>
            <p><?php echo ($lang == 'id') ? 'Setiap proyek disesuaikan dengan kebutuhan dan kondisi spesifiknya.' : 'Every project is tailored to its specific needs and conditions.'; ?></p>
        </div>
        <div class="value-card">
            <span class="value-number">03</span>
            <h3><?php echo ($lang == 'id') ? 'Manajemen Proyek' : 'Project Management'; ?></h3>
            <p><?php echo ($lang == 'id') ? 'Proyek ditangani melalui koordinasi dan pengawasan langsung.' : 'Projects are handled through direct coordination and supervision.'; ?></p>
        </div>
    </div>
</section>

<!-- =========================================
CTA SECTION
========================================== -->
<section class="cta">
    <div class="cta-content">
        <span class="section-label">MG LANDSCAPING</span>
        <h2><?php echo ($lang == 'id') ? 'Mari Ciptakan Ruang yang Anda Sukai untuk Pulang' : 'Let\'s Create a Space You\'ll Love to Come Home To'; ?></h2>
        <p><?php echo ($lang == 'id') ? 'Dari desain lanskap hingga penanaman dan perawatan, kami di sini untuk menghidupkan ruang luar ruangan Anda.' : 'From landscape design to plantation and maintenance, we\'re here to bring your outdoor space to life.'; ?></p>
        <a href="servicerequest.php" class="btn"><?php echo ($lang == 'id') ? 'Mulai Proyek Anda' : 'Start Your Project'; ?></a>
    </div>
</section>

<?php include 'footer.php'; ?>
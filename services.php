<?php 
$pageTitle = "Services | MG Landscaping"; 
include 'header.php'; 
?>

<!-- =========================================
HERO SECTION
========================================== -->
<section class="services-hero">
    <div class="services-hero-content">
        <span class="section-label">OUR SERVICES</span>
        <h1><?php echo ($lang == 'id') ? 'Layanan Lanskap' : 'Landscaping Services'; ?></h1>
        <p class="hero-tagline">
            <?php echo ($lang == 'id') 
                ? 'Solusi lanskap profesional untuk menciptakan ruang luar yang indah, fungsional, dan tahan lama.' 
                : 'Professional landscaping solutions designed to create beautiful, functional, and lasting outdoor spaces.'; 
            ?>
        </p>
    </div>
</section>

<!-- =========================================
SERVICES SECTION
========================================== -->
<section class="services-section">
    <div class="section-heading">
        <span class="section-label">WHAT WE DO</span>
        <h2><?php echo ($lang == 'id') ? 'Layanan Kami' : 'Our Services'; ?></h2>
        <p>
            <?php echo ($lang == 'id') 
                ? 'Dari desain lanskap hingga perawatan, kami menyediakan layanan yang disesuaikan dengan kebutuhan properti Anda.' 
                : 'From designing your landscape to maintaining its beauty, we provide services tailored to your property\'s needs.'; 
            ?>
        </p>
    </div>

    <div class="services-container">
        <!-- Service 1: Landscape Design -->
        <div class="service-card">
            <div class="service-image">
                <img src="Image/service1.jpeg" alt="Landscape Design">
            </div>
            <div class="service-info">
                <span class="service-number">01</span>
                <h3><?php echo ($lang == 'id') ? 'Desain Lanskap' : 'Landscape Design'; ?></h3>
                <p>
                    <?php echo ($lang == 'id') 
                        ? 'Hidupkan villa atau properti Anda dengan Desain Lanskap profesional kami di Bali. Menggabungkan kreativitas, tanaman tropis, dan keahlian bertahun-tahun, kami merancang taman yang menginspirasi dan menyegarkan.' 
                        : 'Bring life to your villa or property with our professional Landscape Design in Bali. Combining creativity, tropical plants, and years of expertise, we design gardens that inspire and refresh.'; 
                    ?>
                </p>
            </div>
        </div>

        <!-- Service 2: Plantation -->
        <div class="service-card">
            <div class="service-image">
                <img src="Image/service2.jpeg" alt="Plantation">
            </div>
            <div class="service-info">
                <span class="service-number">02</span>
                <h3><?php echo ($lang == 'id') ? 'Penanaman' : 'Plantation'; ?></h3>
                <p>
                    <?php echo ($lang == 'id') 
                        ? 'Ubah ruang luar ruangan Anda dengan tanaman tropis yang dipilih dengan cermat. Layanan penanaman kami menghadirkan keindahan alami dan suasana segar ke taman dan properti Anda.' 
                        : 'Transform your outdoor space with carefully selected tropical plants. Our plantation service brings natural beauty and a fresh atmosphere to your garden and property.'; 
                    ?>
                </p>
            </div>
        </div>

        <!-- Service 3: Maintenance -->
        <div class="service-card">
            <div class="service-image">
                <img src="Image/service3.jpeg" alt="Maintenance">
            </div>
            <div class="service-info">
                <span class="service-number">03</span>
                <h3><?php echo ($lang == 'id') ? 'Perawatan' : 'Maintenance'; ?></h3>
                <p>
                    <?php echo ($lang == 'id') 
                        ? 'Jaga taman Anda tetap sehat, bersih, dan indah sepanjang tahun dengan layanan perawatan profesional kami. Kami menyediakan perawatan rutin yang disesuaikan dengan kebutuhan lanskap Anda.' 
                        : 'Keep your garden healthy, clean, and beautiful throughout the year with our professional maintenance service. We provide regular care tailored to your landscape\'s needs.'; 
                    ?>
                </p>
            </div>
        </div>
    </div>
</section>

<!-- =========================================
CTA SECTION
========================================== -->
<section class="cta">
    <div class="cta-content">
        <span class="section-label">MG LANDSCAPING</span>
        <h2><?php echo ($lang == 'id') ? 'Siap Mengubah Ruang Luar Anda?' : 'Ready to Transform Your Outdoor Space?'; ?></h2>
        <p><?php echo ($lang == 'id') ? 'Ceritakan kebutuhan lanskap Anda dan mari kita diskusikan proyek Anda.' : 'Tell us about your landscaping needs and let us discuss your project.'; ?></p>
        <a href="servicerequest.php" class="btn"><?php echo ($lang == 'id') ? 'Mulai Proyek Anda' : 'Start Your Project'; ?></a>
    </div>
</section>

<?php include 'footer.php'; ?>
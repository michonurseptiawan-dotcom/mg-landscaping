<?php 
$pageTitle = "Projects | MG Landscaping"; 
include 'header.php'; 
?>

<!-- =========================================
HERO SECTION
========================================== -->
<section class="projects-hero">
    <div class="projects-hero-content">
        <span class="section-label">OUR PROJECTS</span>
        <h1><?php echo ($lang == 'id') ? 'Proyek Lanskap Kami' : 'Our Landscaping Projects'; ?></h1>
        <p class="hero-tagline">
            <?php echo ($lang == 'id') 
                ? 'Jelajahi proyek lanskap kami dan lihat bagaimana kami mengubah ruang luar menjadi lingkungan yang indah dan fungsional.' 
                : 'Explore our landscaping projects and see how we transform outdoor spaces into beautiful and functional environments.'; 
            ?>
        </p>
    </div>
</section>

<!-- =========================================
PROJECTS SECTION
========================================== -->
<section class="projects-section">
    <div class="section-heading">
        <span class="section-label">PROJECT PORTFOLIO</span>
        <h2><?php echo ($lang == 'id') ? 'Proyek Terbaru Kami' : 'Our Recent Projects'; ?></h2>
        <p>
            <?php echo ($lang == 'id') 
                ? 'Pilihan proyek lanskap yang telah diselesaikan oleh MG Landscaping.' 
                : 'A selection of landscaping projects completed by MG Landscaping.'; 
            ?>
        </p>
    </div>

    <div class="projects-container">

        <!-- Project 1: Vertical Garden -->
        <div class="project-card">
            <div class="project-image">
                <img src="Image/image5.jpeg" alt="Vertical Garden View 1" class="slide active">
                <img src="Image/image6.jpeg" alt="Vertical Garden View 2" class="slide">
                <img src="Image/image7.jpeg" alt="Vertical Garden View 3" class="slide">
            </div>
            <div class="project-info">
                <span class="project-category"><?php echo ($lang == 'id') ? 'PROYEK LANSKAP' : 'LANDSCAPE PROJECT'; ?></span>
                <h3><?php echo ($lang == 'id') ? 'Taman Vertikal' : 'Vertical Garden'; ?></h3>
                <p>
                    <?php echo ($lang == 'id') 
                        ? 'Solusi lanskap inovatif yang mengubah dinding kosong menjadi ruang hijau yang asri. Sempurna untuk memaksimalkan area terbatas sekaligus menambah estetika alami dan modern pada properti Anda.' 
                        : 'An innovative landscaping solution that transforms bare walls into lush, living green spaces. Perfect for maximizing limited areas while adding a modern, natural aesthetic to your property.'; 
                    ?>
                </p>
            </div>
        </div>

        <!-- Project 2: Villa Landscape Bandido Bali -->
        <div class="project-card">
            <div class="project-image">
                <img src="Image/bandido1.jpeg" alt="Bandido Bali View 1" class="slide active">
                <img src="Image/bandido2.jpeg" alt="Bandido Bali View 2" class="slide">
                <img src="Image/bandido3.jpeg" alt="Bandido Bali View 3" class="slide">
            </div>
            <div class="project-info">
                <span class="project-category"><?php echo ($lang == 'id') ? 'PROYEK LANSKAP' : 'LANDSCAPE PROJECT'; ?></span>
                <h3><?php echo ($lang == 'id') ? 'Bandido Bali' : 'Bandido Bali'; ?></h3>
                <p>
                    <?php echo ($lang == 'id') 
                        ? 'Menghadirkan lanskap tropis yang imersif, proyek ini menyatukan arsitektur alami dengan tanaman hijau yang rimbun. Perpaduan jalan setapak batu dan atap alang-alang menciptakan suasana privat yang menyatu sempurna dengan alam Bali.' 
                        : 'Featuring an immersive tropical landscape, this project seamlessly blends natural architecture with lush greenery. The combination of stone pathways and thatched roofing creates a private atmosphere that perfectly harmonizes with the Balinese nature.'; 
                    ?>
                </p>
            </div>
        </div>

        <!-- Project 3: Ecoverse by Nuanu -->
        <div class="project-card">
            <div class="project-image">
                <img src="Image/ecoverse1.jpeg" alt="Ecoverse by Nuanu View 1" class="slide active">
                <img src="Image/ecoverse2.jpeg" alt="Ecoverse by Nuanu View 2" class="slide">
                <img src="Image/ecoverse3.jpeg" alt="Ecoverse by Nuanu View 3" class="slide">
            </div>
            <div class="project-info">
                <span class="project-category"><?php echo ($lang == 'id') ? 'PROYEK LANSKAP' : 'LANDSCAPE PROJECT'; ?></span>
                <h3>Ecoverse by Nuanu</h3>
                <p>
                    <?php echo ($lang == 'id') 
                        ? 'Konsep lanskap eco-modern yang memadukan rooftop garden, dinding batu alami, dan taman tropis dengan arsitektur kontemporer — menciptakan hunian yang berkelanjutan dan selaras dengan alam.' 
                        : 'An eco-modern landscape concept blending rooftop gardens, natural stone walls, and tropical gardens with contemporary architecture — creating sustainable living spaces that harmonize with nature.'; 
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
        <h2><?php echo ($lang == 'id') ? 'Punya Proyek Lanskap?' : 'Have a Landscaping Project?'; ?></h2>
        <p><?php echo ($lang == 'id') ? 'Ceritakan kebutuhan lanskap Anda dan mari kita diskusikan proyek Anda.' : 'Tell us about your landscaping needs and let us discuss your project.'; ?></p>
        <a href="servicerequest.php" class="btn"><?php echo ($lang == 'id') ? 'Ajukan Permintaan Jasa' : 'Start Your Project'; ?></a>
    </div>
</section>

<?php include 'footer.php'; ?>
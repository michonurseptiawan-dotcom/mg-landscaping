<?php 
$pageTitle = "About Us | MG Landscaping"; 
include 'header.php'; 
?>

<!-- =========================================
HERO SECTION
========================================== -->
<section class="about-hero">
    <div class="about-hero-content">
        <span class="section-label">WHO WE ARE</span>
        <h1><?php echo ($lang == 'id') ? 'Tentang Kami' : 'About Us'; ?></h1>
        <p class="hero-tagline">
            <?php echo ($lang == 'id') 
                ? 'Desain & Pembangunan Lanskap' 
                : 'Landscape Design and Build'; 
            ?>
        </p>
        <p class="hero-description">
            <?php echo ($lang == 'id') 
                ? 'Kami berdedikasi untuk mengubah ruang luar ruangan menjadi lanskap yang menakjubkan, fungsional, dan berkelanjutan.' 
                : 'We are passionate about transforming outdoor spaces into breathtaking, functional, and sustainable landscapes.'; 
            ?>
        </p>
    </div>
</section>

<!-- =========================================
OUR STORY SECTION
========================================== -->
<section class="our-story">
    <div class="story-image">
        <img src="Image/image3.jpeg" alt="MG Landscaping Team">
    </div>
    <div class="story-content">
        <span class="section-label">OUR STORY</span>
        <h2><?php echo ($lang == 'id') ? 'Perjalanan Kami' : 'Our Journey'; ?></h2>
        <p>
            <?php echo ($lang == 'id') 
                ? 'MG Landscaping berfokus pada pembuatan desain lanskap dan pembangunan dengan nuansa alami dan tropis yang dipadukan dengan elegansi untuk memenuhi harapan klien. Lingkup pekerjaan kami meliputi desain lanskap, konstruksi, penyediaan tanaman, dan perawatan lanskap.' 
                : 'MG Landscaping focuses on creating landscape designs and builds with natural and tropical ambience combined with elegance to meet client expectations. Our broad scope of work includes landscape design, construction, plantation supply, and landscape maintenance.'; 
            ?>
        </p>
        <p>
            <?php echo ($lang == 'id') 
                ? 'Kami telah menjalankan proyek lanskap sejak 2018, dimulai dengan proyek kecil berupa lanskap rumah, perumahan, dan kantor. Kini, kami berkembang lebih besar dengan pengalaman dan kualifikasi yang lebih matang bersama tim ahli kami.' 
                : 'We have been running landscape projects since 2018, starting with small projects in the scope of home, estate, and office landscaping. Now, we are growing bigger than ever, with more experience and qualified skilled personnel.'; 
            ?>
        </p>
        <p>
            <?php echo ($lang == 'id') 
                ? 'Kami telah mengerjakan lanskap untuk hotel resor, apartemen, dan lanskap komersial lainnya. Kami adalah manajemen dan staf yang dengan senang hati mengucapkan terima kasih atas perhatian Anda dan berharap dapat mewujudkan kerja sama lebih lanjut.' 
                : 'We have done landscaping for resort hotels, apartments, and other commercial landscapes. We are the management and staff who are pleased to say thank you for your attention, and we hope to realize further cooperation.'; 
            ?>
        </p>
    </div>
</section>

<!-- =========================================
OUR TEAM SECTION
========================================== -->
<section class="our-team">
    <div class="section-heading">
        <span class="section-label">OUR TEAM</span>
        <h2><?php echo ($lang == 'id') ? 'Tim Profesional Kami' : 'Our Professional Team'; ?></h2>
        <p><?php echo ($lang == 'id') ? 'Didukung oleh tenaga ahli berpengalaman di bidangnya.' : 'Supported by experienced professionals in their fields.'; ?></p>
    </div>
    <div class="team-container">
        <!-- Team 1: Director -->
        <div class="team-card">
            <div class="team-photo">
                <img src="Image/team1.jpeg" alt="Wandani, SP">
            </div>
            <h3><?php echo ($lang == 'id') ? 'Direktur' : 'Director'; ?></h3>
            <p class="team-name">Wandani, SP</p>
        </div>

        <!-- Team 2: Project Manager -->
        <div class="team-card">
            <div class="team-photo">
                <img src="Image/team2.jpeg" alt="Jatmiko">
            </div>
            <h3><?php echo ($lang == 'id') ? 'Manajer Proyek & Koordinator' : 'Project & Coordinator Manager'; ?></h3>
            <p class="team-name">Jatmiko</p>
        </div>

        <!-- Team 3: Landscape Architect -->
        <div class="team-card">
            <div class="team-photo">
                <img src="Image/team3.jpeg" alt="Sandra, SP">
            </div>
            <h3><?php echo ($lang == 'id') ? 'Arsitek Lanskap' : 'Landscape Architect'; ?></h3>
            <p class="team-name">Sandra, SP</p>
        </div>
    </div>
</section>

<!-- =========================================
PROJECTS BRIDGE (CTA KE HALAMAN PROJECTS)
========================================== -->
<section class="projects-bridge">
    <div class="bridge-content">
        <span class="section-label">WANT TO SEE MORE?</span>
        <h2><?php echo ($lang == 'id') ? 'Lihat Proyek Kami yang Lain' : 'Explore More of Our Work'; ?></h2>
        <p>
            <?php echo ($lang == 'id') 
                ? 'Kami telah mengerjakan berbagai proyek lanskap di seluruh Bali. Lihat portofolio lengkap kami untuk melihat kualitas dan dedikasi kami.' 
                : 'We have completed various landscaping projects across Bali. View our full portfolio to see our quality and dedication.'; 
            ?>
        </p>
        <a href="projects.php" class="btn">
            <?php echo ($lang == 'id') ? 'Lihat Semua Proyek' : 'View All Projects'; ?>
        </a>
    </div>
</section>

<?php include 'footer.php'; ?>
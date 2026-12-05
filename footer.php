    <!-- =========================================
    FOOTER (3 KOLOM + BOTTOM BAR)
    ========================================== -->
    <footer class="site-footer">

        <!-- BAGIAN ATAS: 3 KOLOM -->
        <div class="footer-top">

            <!-- Kolom 1: Brand -->
            <div class="footer-col footer-brand">
                <h3>MG Landscaping</h3>
                <p>
                    <?php echo ($lang == 'id')
                        ? 'Desain Lanskap, Instalasi & Perawatan'
                        : 'Landscape Design, Installation & Maintenance';
                    ?>
                </p>
            </div>

            <!-- Kolom 2: Quick Links -->
            <div class="footer-col">
                <h4><?php echo ($lang == 'id') ? 'Tautan Cepat' : 'Quick Links'; ?></h4>
                <ul>
                    <li><a href="about.php"><?php echo ($lang == 'id') ? 'Tentang Kami' : 'About Us'; ?></a></li>
                    <li><a href="services.php"><?php echo ($lang == 'id') ? 'Layanan' : 'Services'; ?></a></li>
                    <li><a href="projects.php"><?php echo ($lang == 'id') ? 'Proyek' : 'Projects'; ?></a></li>
                    <li><a href="servicerequest.php"><?php echo ($lang == 'id') ? 'Hubungi Kami' : 'Contact Us'; ?></a></li>
                </ul>
            </div>

            <!-- Kolom 3: Get In Touch -->
            <div class="footer-col">
                <h4><?php echo ($lang == 'id') ? 'Hubungi Kami' : 'Get In Touch'; ?></h4>
                <ul class="footer-contact">

                    <!-- Email -->
                    <li>
                        <i class="fa-regular fa-envelope"></i>
                        <a href="mailto:mg.landscaping2018@gmail.com">mg.landscaping2018@gmail.com</a>
                    </li>

                    <!-- WhatsApp -->
                    <li>
                        <i class="fa-brands fa-whatsapp"></i>
                        <a href="https://wa.me/6285738991115" target="_blank" rel="noopener noreferrer">+62 857-3899-1115</a>
                    </li>

                    <!-- Instagram -->
                    <li>
                        <i class="fa-brands fa-instagram"></i>
                        <a href="https://www.instagram.com/mg_landscaping.id?gwpx=NHU0YnpqdjZiOG95&utm_source=qr" target="_blank" rel="noopener noreferrer">@mg_landscaping.id</a>
                    </li>

                    <!-- Location -->
                    <li>
                        <i class="fa-solid fa-location-dot"></i>
                        <a href="https://maps.app.goo.gl/J85BkM6opXdcoApY7" target="_blank" rel="noopener noreferrer">Jl. Nuansa Utama Sel. III No.3, Jimbaran, Bali</a>
                    </li>

                </ul>
            </div>

        </div>

        <!-- BAGIAN BAWAH: BOTTOM BAR -->
        <div class="footer-bottom-bar">
            <!-- Sisi Kiri: Copyright -->
            <div class="footer-copyright">
                &copy; 2026 MG Landscaping.
                <?php echo ($lang == 'id') ? 'Hak Cipta Dilindungi.' : 'All Rights Reserved.'; ?>
            </div>

            <!-- Sisi Kanan: Developed By -->
            <div class="footer-developer">
                Developed by Micho Septiawan |
                <a href="https://primakara.ac.id" target="_blank" rel="noopener noreferrer">
                    Primakara University
                </a>
            </div>
        </div>

    </footer>

    <!-- =========================================
    FLOATING WHATSAPP BUTTON
    ========================================== -->
    <a href="https://wa.me/6285738991115?text=Hello%20MG%20Landscaping,%20I%20am%20interested%20in%20your%20services%20and%20would%20like%20to%20discuss%20my%20landscaping%20project.%20Thank%20you."
       class="floating-wa"
       target="_blank"
       rel="noopener noreferrer"
       aria-label="Chat WhatsApp">
        <i class="fa-brands fa-whatsapp"></i>
    </a>

    <!-- Load Script Global (Navbar & Menu) -->
    <script src="script.js"></script>

</body>
</html>
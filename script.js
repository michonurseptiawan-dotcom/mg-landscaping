/* ==================================================
MG LANDSCAPING
GLOBAL SCRIPTS (Digunakan di semua halaman via header.php)
================================================== */

/* ==================================================
ADMIN MENU TOGGLE
================================================== */
function toggleAdminMenu() {
    const menu = document.getElementById("adminDropdown");
    if (menu) {
        menu.classList.toggle("active");
    }
}

/* ==================================================
MOBILE MENU TOGGLE (Hamburger Menu)
================================================== */
function toggleMobileMenu() {
    const nav = document.getElementById("mainNav");
    if (nav) {
        nav.classList.toggle("active");
    }
}

/* ==================================================
CLOSE DROPDOWNS WHEN CLICKING OUTSIDE
================================================== */
window.onclick = function(event) {
    // Tutup Admin Dropdown jika klik di luar tombol
    if (!event.target.matches('.menu-button') && !event.target.closest('.menu-button')) {
        const adminDropdown = document.getElementById("adminDropdown");
        if (adminDropdown && adminDropdown.classList.contains('active')) {
            adminDropdown.classList.remove('active');
        }
    }
};

/* ==================================================
AUTO SLIDESHOW FOR PROJECT CARDS
================================================== */
document.addEventListener("DOMContentLoaded", function () {
    // Cari semua container gambar proyek
    const projectImages = document.querySelectorAll('.project-image');

    projectImages.forEach(function (container) {
        const slides = container.querySelectorAll('.slide');
        
        // Jika hanya ada 1 gambar, tidak perlu dijalankan
        if (slides.length <= 1) return; 

        let currentSlide = 0;

        // Ganti gambar setiap 3000ms (3 detik)
        setInterval(function () {
            // Hilangkan class 'active' dari gambar sekarang
            slides[currentSlide].classList.remove('active');
            
            // Pindah ke gambar berikutnya (looping kembali ke 0 jika sudah habis)
            currentSlide = (currentSlide + 1) % slides.length;
            
            // Tambahkan class 'active' ke gambar baru
            slides[currentSlide].classList.add('active');
        }, 3000); // <-- Kamu bisa ubah angka 3000 (milidetik) sesuai selera
    });
});
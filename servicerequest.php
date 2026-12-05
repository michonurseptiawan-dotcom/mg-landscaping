<?php 
$pageTitle = "Service Request | MG Landscaping"; 
include 'header.php'; 
?>

<!-- =========================================
HERO SECTION
========================================== -->
<section class="request-hero">
    <div class="request-hero-content">
        <span class="section-label"><?php echo ($lang == 'id') ? 'PERMINTAAN JASA' : 'SERVICE REQUEST'; ?></span>
        <h1><?php echo ($lang == 'id') ? 'Mari Diskusikan Proyek Anda' : 'Let\'s Discuss Your Project'; ?></h1>
        <p>
            <?php echo ($lang == 'id') 
                ? 'Ceritakan kebutuhan lanskap Anda dan berikan beberapa detail tentang proyek Anda. Tim kami akan meninjau permintaan Anda dan menghubungi Anda.' 
                : 'Tell us about your landscaping needs and provide some details about your project. Our team will review your request and get in touch with you.'; 
            ?>
        </p>
    </div>
</section>

<!-- =========================================
REQUEST FORM SECTION (COMPACT LAYOUT)
========================================== -->
<section class="request-section">
    <div class="request-container">
        <div class="request-heading">
            <span class="section-label"><?php echo ($lang == 'id') ? 'INFORMASI PROYEK' : 'PROJECT INFORMATION'; ?></span>
            <h2><?php echo ($lang == 'id') ? 'Ceritakan Tentang Proyek Anda' : 'Tell Us About Your Project'; ?></h2>
            <p>
                <?php echo ($lang == 'id') 
                    ? 'Mohon berikan informasi di bawah ini agar kami dapat lebih memahami kebutuhan lanskap Anda.' 
                    : 'Please provide the information below so we can better understand your landscaping needs.'; 
                ?>
            </p>
        </div>

        <!-- FORM UTAMA (1 KARTU BESAR) -->
        <form id="serviceRequestForm" class="compact-form">
            
            <!-- BAGIAN ATAS: 2 KOLOM (Personal & Property) -->
            <div class="compact-form-top">
                <!-- Kolom Kiri: Personal / Contact -->
                <div class="compact-col">
                    <h3><?php echo ($lang == 'id') ? 'Pribadi / Kontak' : 'Personal / Contact'; ?></h3>
                    <div class="form-grid">
                        <div class="form-field full-width">
                            <label for="name"><?php echo ($lang == 'id') ? 'Nama' : 'Name'; ?> *</label>
                            <input type="text" id="name" name="name" required>
                        </div>
                        <div class="form-field full-width">
                            <label for="whatsapp"><?php echo ($lang == 'id') ? 'Nomor WhatsApp' : 'WhatsApp Number'; ?> *</label>
                            <input type="tel" id="whatsapp" name="whatsapp" required>
                        </div>
                        <div class="form-field full-width">
                            <label for="email">Email *</label>
                            <input type="email" id="email" name="email" required>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Property -->
                <div class="compact-col">
                    <h3><?php echo ($lang == 'id') ? 'Properti' : 'Property'; ?></h3>
                    <div class="form-grid">
                        <div class="form-field full-width">
                            <label for="property"><?php echo ($lang == 'id') ? 'Nama Properti / Villa / Hotel' : 'Property / Villa / Hotel Name'; ?> *</label>
                            <input type="text" id="property" name="property" required>
                        </div>
                        <div class="form-field full-width">
                            <label for="location"><?php echo ($lang == 'id') ? 'Lokasi Proyek' : 'Project Location'; ?> *</label>
                            <input type="text" id="location" name="location" required>
                        </div>
                    </div>
                </div>
            </div>

            <!-- BAGIAN BAWAH: FULL WIDTH (Project) -->
            <div class="compact-form-bottom">
                <h3><?php echo ($lang == 'id') ? 'Proyek' : 'Project'; ?></h3>
                <div class="form-grid">
                    <div class="form-field">
                        <label for="service"><?php echo ($lang == 'id') ? 'Layanan' : 'Service'; ?> *</label>
                        <select id="service" name="service" required>
                            <option value=""><?php echo ($lang == 'id') ? 'Pilih layanan' : 'Select a service'; ?></option>
                            <option value="All Services"><?php echo ($lang == 'id') ? 'Semua Layanan' : 'All Services'; ?></option>
                            <option value="Landscape Design"><?php echo ($lang == 'id') ? 'Desain Lanskap' : 'Landscape Design'; ?></option>
                            <option value="Plantation"><?php echo ($lang == 'id') ? 'Penanaman' : 'Plantation'; ?></option>
                            <option value="Maintenance"><?php echo ($lang == 'id') ? 'Perawatan' : 'Maintenance'; ?></option>
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="area"><?php echo ($lang == 'id') ? 'Perkiraan Luas Area' : 'Approximate Area'; ?></label>
                        <input type="text" id="area" name="area" placeholder="e.g. 200 m2">
                    </div>
                    <div class="form-field">
                        <label for="concept"><?php echo ($lang == 'id') ? 'Konsep / Tipe Taman' : 'Garden Concept / Type'; ?></label>
                        <input type="text" id="concept" name="concept" placeholder="e.g. Tropical Minimalist">
                    </div>
                    <div class="form-field">
                        <label for="timeframe"><?php echo ($lang == 'id') ? 'Target Waktu' : 'Desired Timeframe'; ?></label>
                        <input type="text" id="timeframe" name="timeframe" placeholder="e.g. Next Month">
                    </div>
                    <div class="form-field full-width">
                        <label for="description"><?php echo ($lang == 'id') ? 'Informasi Tambahan' : 'Additional Information'; ?></label>
                        <textarea id="description" name="description" rows="4" placeholder="<?php echo ($lang == 'id') ? 'Ceritakan detail tambahan tentang proyek Anda...' : 'Tell us more details about your project...'; ?>"></textarea>
                    </div>
                </div>
            </div>

            <!-- TOMBOL SUBMIT -->
            <div class="form-submit">
                <button type="submit" class="btn">
                    <?php echo ($lang == 'id') ? 'Kirim Permintaan' : 'Submit Request'; ?>
                </button>
            </div>
        </form>
    </div>
</section>

<!-- =========================================
PREVIEW MODAL (TIDAK BERUBAH)
========================================== -->
<div class="preview-modal" id="previewModal" aria-hidden="true">
    <div class="preview-overlay"></div>
    <div class="preview-box">
        <div class="preview-header">
            <div>
                <span class="section-label"><?php echo ($lang == 'id') ? 'PREVIEW PERMINTAAN' : 'REQUEST PREVIEW'; ?></span>
                <h2><?php echo ($lang == 'id') ? 'Tinjau Permintaan Anda' : 'Review Your Request'; ?></h2>
            </div>
            <button class="preview-close" id="closePreview">×</button>
        </div>
        
        <div class="preview-content">
            <div class="preview-group">
                <h3><?php echo ($lang == 'id') ? 'Pribadi / Kontak' : 'Personal / Contact'; ?></h3>
                <div class="preview-item"><span><?php echo ($lang == 'id') ? 'Nama' : 'Name'; ?></span><strong id="previewName">-</strong></div>
                <div class="preview-item"><span><?php echo ($lang == 'id') ? 'Nomor WhatsApp' : 'WhatsApp Number'; ?></span><strong id="previewWhatsapp">-</strong></div>
                <div class="preview-item"><span>Email</span><strong id="previewEmail">-</strong></div>
            </div>
            <div class="preview-group">
                <h3><?php echo ($lang == 'id') ? 'Properti' : 'Property'; ?></h3>
                <div class="preview-item"><span><?php echo ($lang == 'id') ? 'Properti / Villa / Hotel' : 'Property / Villa / Hotel'; ?></span><strong id="previewProperty">-</strong></div>
                <div class="preview-item"><span><?php echo ($lang == 'id') ? 'Lokasi Proyek' : 'Project Location'; ?></span><strong id="previewLocation">-</strong></div>
            </div>
            <div class="preview-group">
                <h3><?php echo ($lang == 'id') ? 'Proyek' : 'Project'; ?></h3>
                <div class="preview-item"><span><?php echo ($lang == 'id') ? 'Layanan' : 'Service'; ?></span><strong id="previewService">-</strong></div>
                <div class="preview-item"><span><?php echo ($lang == 'id') ? 'Perkiraan Luas Area' : 'Approximate Area'; ?></span><strong id="previewArea">-</strong></div>
                <div class="preview-item"><span><?php echo ($lang == 'id') ? 'Konsep / Tipe Taman' : 'Garden Concept / Type'; ?></span><strong id="previewConcept">-</strong></div>
                <div class="preview-item"><span><?php echo ($lang == 'id') ? 'Target Waktu' : 'Desired Timeframe'; ?></span><strong id="previewTimeframe">-</strong></div>
                <div class="preview-item preview-description">
                    <span><?php echo ($lang == 'id') ? 'Informasi Tambahan' : 'Additional Information'; ?></span>
                    <p id="previewDescription">-</p>
                </div>
            </div>
        </div>

        <div class="preview-actions">
            <button class="preview-btn secondary" id="editRequest"><?php echo ($lang == 'id') ? 'Edit Permintaan' : 'Edit Request'; ?></button>
            <button class="preview-btn primary" id="confirmRequest"><?php echo ($lang == 'id') ? 'Lanjut ke WhatsApp' : 'Continue to WhatsApp'; ?></button>
        </div>
    </div>
</div>

<!-- Load Script untuk Form & Modal -->
<script src="service-request.js"></script>

<?php include 'footer.php'; ?>
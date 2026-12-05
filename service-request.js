/* ==================================================
SERVICE REQUEST FORM LOGIC
================================================== */

/* ==================================================
CONFIGURATION
================================================== */
// Nomor WhatsApp MG Landscaping
const whatsappNumber = "6285738991115";

/* ==================================================
GET HTML ELEMENTS
================================================== */
const form = document.getElementById("serviceRequestForm");
const previewModal = document.getElementById("previewModal");
const closePreview = document.getElementById("closePreview");
const editRequest = document.getElementById("editRequest");
const confirmRequest = document.getElementById("confirmRequest");
const previewOverlay = document.querySelector(".preview-overlay");

/* ==================================================
TEMPORARY STORAGE
================================================== */
let currentRequestData = null;

/* ==================================================
FORM SUBMIT
================================================== */
form.addEventListener("submit", function (event) {
    event.preventDefault();
    
    // Ambil data dari form
    const formData = {
        name: document.getElementById("name").value.trim(),
        whatsapp: document.getElementById("whatsapp").value.trim(),
        email: document.getElementById("email").value.trim(),
        property: document.getElementById("property").value.trim(),
        location: document.getElementById("location").value.trim(),
        service: document.getElementById("service").value,
        area: document.getElementById("area").value.trim(),
        concept: document.getElementById("concept").value.trim(),
        timeframe: document.getElementById("timeframe").value.trim(),
        description: document.getElementById("description").value.trim()
    };
    
    // Simpan data sementara
    currentRequestData = formData;
    
    // Tampilkan data ke preview
    showPreview(formData);
});

/* ==================================================
SHOW PREVIEW
================================================== */
function showPreview(data) {
    document.getElementById("previewName").textContent = data.name || "-";
    document.getElementById("previewWhatsapp").textContent = data.whatsapp || "-";
    document.getElementById("previewEmail").textContent = data.email || "-";
    document.getElementById("previewProperty").textContent = data.property || "-";
    document.getElementById("previewLocation").textContent = data.location || "-";
    document.getElementById("previewService").textContent = data.service || "-";
    document.getElementById("previewArea").textContent = data.area || "-";
    document.getElementById("previewConcept").textContent = data.concept || "-";
    document.getElementById("previewTimeframe").textContent = data.timeframe || "-";
    document.getElementById("previewDescription").textContent = data.description || "-";
    
    // Tampilkan modal
    previewModal.classList.add("active");
    previewModal.setAttribute("aria-hidden", "false");
    
    // Mencegah halaman di belakang ikut scroll
    document.body.style.overflow = "hidden";
}

/* ==================================================
CLOSE PREVIEW
================================================== */
function closePreviewModal() {
    previewModal.classList.remove("active");
    previewModal.setAttribute("aria-hidden", "true");
    document.body.style.overflow = "";
}

/* ==================================================
CLOSE PREVIEW BUTTON
================================================== */
closePreview.addEventListener("click", function () {
    closePreviewModal();
});

/* ==================================================
EDIT REQUEST
================================================== */
editRequest.addEventListener("click", function () {
    closePreviewModal();
});

/* ==================================================
CLICK OVERLAY
================================================== */
previewOverlay.addEventListener("click", function () {
    closePreviewModal();
});

/* ==================================================
ESC KEY
================================================== */
document.addEventListener("keydown", function (event) {
    if (event.key === "Escape") {
        if (previewModal.classList.contains("active")) {
            closePreviewModal();
        }
    }
});

/* ==================================================
CONFIRM & CONTINUE TO WHATSAPP
================================================== */
confirmRequest.addEventListener("click", function () {
    // Pastikan ada data
    if (!currentRequestData) {
        return;
    }
    
    // Buat pesan WhatsApp
    const message = createWhatsAppMessage(currentRequestData);
    
    // Encode pesan supaya aman dimasukkan ke URL
    const encodedMessage = encodeURIComponent(message);
    
    // Buat WhatsApp URL
    const whatsappURL = "https://wa.me/" + whatsappNumber + "?text=" + encodedMessage;
    
    // Tutup preview
    closePreviewModal();
    
    // Buka WhatsApp di tab baru
    window.open(whatsappURL, "_blank");
    
    // 🌟 BARU: Reset form jadi kosong kembali setelah terkirim
    form.reset();
    currentRequestData = null;
});

/* ==================================================
CREATE WHATSAPP MESSAGE
================================================== */
function createWhatsAppMessage(data) {
    const message = `Hello MG Landscaping,

I would like to submit a service request.

PERSONAL / CONTACT
Name: ${data.name}
WhatsApp Number: ${data.whatsapp}
Email: ${data.email}

PROPERTY
Property / Villa / Hotel: ${data.property}
Project Location: ${data.location}

PROJECT
Service: ${data.service}
Approximate Area: ${data.area || "-"}
Garden Concept / Type: ${data.concept || "-"}
Desired Timeframe: ${data.timeframe || "-"}

Additional Information:
${data.description || "-"}

Thank you.
I look forward to discussing the project with MG Landscaping.`;
    
    return message;
}
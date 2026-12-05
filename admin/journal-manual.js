/* ==================================================
JOURNAL-MANUAL.JS
Fungsi: Tambah baris dinamis, hitung total, validasi balance
================================================== */

let rowCount = 0;

/* ==================================================
FUNGSI: Tambah Baris Baru
================================================== */
function addJournalRow() {
    rowCount++;
    const tbody = document.getElementById("journalLinesBody");
    const tr = document.createElement("tr");
    tr.id = "row-" + rowCount;

    // Buat dropdown akun dari data yang dikirim PHP
    let accountOptions = '<option value="">-- Select Account --</option>';
    accountsData.forEach(acc => {
        accountOptions += `<option value="${acc.id}">${acc.code} - ${acc.name} (${acc.category})</option>`;
    });

    tr.innerHTML = `
        <td>
            <select name="account_id[]" class="account-select" required>
                ${accountOptions}
            </select>
        </td>
        <td>
            <input type="number" name="debit[]" class="debit-input" placeholder="0.00" min="0" step="0.01" oninput="calculateTotals()">
        </td>
        <td>
            <input type="number" name="credit[]" class="credit-input" placeholder="0.00" min="0" step="0.01" oninput="calculateTotals()">
        </td>
        <td style="text-align: center;">
            <button type="button" class="delete-row-btn" onclick="deleteRow(${rowCount})">✕</button>
        </td>
    `;

    tbody.appendChild(tr);
    calculateTotals();
}

/* ==================================================
FUNGSI: Hapus Baris
================================================== */
function deleteRow(rowId) {
    const row = document.getElementById("row-" + rowId);
    if (row) {
        row.remove();
        calculateTotals();
    }
}

/* ==================================================
FUNGSI: Hitung Total Debit & Kredit
================================================== */
function calculateTotals() {
    let totalDebit = 0;
    let totalCredit = 0;

    // Hitung semua input debit
    document.querySelectorAll(".debit-input").forEach(input => {
        totalDebit += parseFloat(input.value) || 0;
    });

    // Hitung semua input kredit
    document.querySelectorAll(".credit-input").forEach(input => {
        totalCredit += parseFloat(input.value) || 0;
    });

    // Tampilkan total dengan format Rupiah
    document.getElementById("totalDebit").textContent = "Rp " + totalDebit.toLocaleString('id-ID', { minimumFractionDigits: 2 });
    document.getElementById("totalCredit").textContent = "Rp " + totalCredit.toLocaleString('id-ID', { minimumFractionDigits: 2 });

    // Update status balance & tombol Save (teks dalam bahasa Inggris)
    const statusDiv = document.getElementById("balanceStatus");
    const saveBtn = document.getElementById("saveJournalBtn");

    if (totalDebit === 0 && totalCredit === 0) {
        statusDiv.className = "balance-status unbalanced";
        statusDiv.innerHTML = "Please enter at least one journal line";
        saveBtn.disabled = true;
    } else if (totalDebit === totalCredit) {
        statusDiv.className = "balance-status balanced";
        statusDiv.innerHTML = "✅ Journal Balanced (Debit = Credit)";
        saveBtn.disabled = false;
    } else {
        statusDiv.className = "balance-status unbalanced";
        statusDiv.innerHTML = "❌ Journal Not Balanced (Difference: Rp " + Math.abs(totalDebit - totalCredit).toLocaleString('id-ID', { minimumFractionDigits: 2 }) + ")";
        saveBtn.disabled = true;
    }
}

/* ==================================================
FUNGSI: Validasi sebelum Submit
================================================== */
document.getElementById("manualJournalForm").addEventListener("submit", function(e) {
    const rows = document.querySelectorAll("#journalLinesBody tr");
    if (rows.length === 0) {
        e.preventDefault();
        alert("Please add at least one journal line!");
        return false;
    }

    // Cek apakah semua baris sudah pilih akun
    let allValid = true;
    rows.forEach(row => {
        const select = row.querySelector(".account-select");
        if (!select.value) {
            allValid = false;
        }
    });

    if (!allValid) {
        e.preventDefault();
        alert("All rows must select an account!");
        return false;
    }
});

/* ==================================================
INISIALISASI: Tambah 2 baris default saat halaman load
================================================== */
window.addEventListener("DOMContentLoaded", function() {
    addJournalRow(); // Baris Debit
    addJournalRow(); // Baris Kredit
});
/* ==================================================
JOURNAL-LIST.JS
Fungsi: Menampilkan modal detail jurnal & popup edit
================================================== */

// Fungsi untuk menampilkan detail jurnal
function showJournalDetail(journalId) {
    const modal = document.getElementById("journalDetailModal");
    const content = document.getElementById("journalDetailContent");
    
    // Tampilkan modal
    modal.style.display = "flex";
    content.innerHTML = "<p>Loading...</p>";
    
    // Load detail via fetch (AJAX)
    fetch("get-journal-detail.php?id=" + journalId)
        .then(response => response.text())
        .then(html => {
            content.innerHTML = html;
        })
        .catch(error => {
            content.innerHTML = "<p style='color: red;'>Error loading detail.</p>";
            console.error("Error:", error);
        });
}

// Fungsi untuk menutup modal detail
function closeJournalDetail() {
    document.getElementById("journalDetailModal").style.display = "none";
}

// Fungsi untuk membuka popup edit transaksi
function openEditPopup(journalId) {
    const editModal = document.getElementById("editTransactionModal");
    const editContent = document.getElementById("editTransactionContent");
    
    // Tampilkan modal edit
    editModal.style.display = "flex";
    editContent.innerHTML = "<p>Loading...</p>";
    
    // Load form edit via fetch
    fetch("get-transaction-edit-form.php?journal_id=" + journalId)
        .then(response => response.text())
        .then(html => {
            editContent.innerHTML = html;
            // Attach event listener untuk form submit
            attachEditFormSubmitHandler();
        })
        .catch(error => {
            editContent.innerHTML = "<p style='color: red;'>Error loading edit form.</p>";
            console.error("Error:", error);
        });
}

// Fungsi untuk menutup popup edit
function closeEditPopup() {
    document.getElementById("editTransactionModal").style.display = "none";
}

// Fungsi untuk attach event listener ke form edit
function attachEditFormSubmitHandler() {
    const form = document.getElementById("editTransactionForm");
    if (form) {
        form.addEventListener("submit", function(e) {
            e.preventDefault();
            
            const formData = new FormData(form);
            
            fetch("update-transaction.php", {
                method: "POST",
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Tutup popup edit
                    closeEditPopup();
                    // Refresh modal detail
                    const journalId = formData.get("journal_id");
                    showJournalDetail(journalId);
                    // Refresh halaman General Journal setelah 1 detik
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(error => {
                alert("Error: " + error.message);
                console.error("Error:", error);
            });
        });
    }
}

// Tutup modal saat klik di luar
window.onclick = function(event) {
    const modal = document.getElementById("journalDetailModal");
    const editModal = document.getElementById("editTransactionModal");
    
    if (event.target === modal) {
        closeJournalDetail();
    }
    if (event.target === editModal) {
        closeEditPopup();
    }
}

/* ==================================================
FUNGSI: EDIT JURNAL MANUAL (POPUP)
================================================== */

// Fungsi untuk membuka popup edit jurnal manual
function openManualEditPopup(journalId) {
    const modal = document.getElementById("editManualJournalModal");
    const content = document.getElementById("editManualJournalContent");
    
    // Tampilkan modal
    modal.style.display = "flex";
    content.innerHTML = "<p>Loading...</p>";
    
    // Load form edit via fetch (baris sudah di-render langsung dari PHP)
    fetch("get-manual-journal-edit-form.php?journal_id=" + journalId)
        .then(response => response.text())
        .then(html => {
            content.innerHTML = html;
            // Hitung total setelah form di-load
            calculateManualEditTotals();
            // Attach event listener untuk form submit
            attachManualEditFormSubmitHandler(journalId);
        })
        .catch(error => {
            content.innerHTML = "<p style='color: red;'>Error loading edit form.</p>";
            console.error("Error:", error);
        });
}

// Fungsi untuk attach event listener ke form edit manual
function attachManualEditFormSubmitHandler(journalId) {
    const form = document.getElementById("editManualJournalForm");
    if (!form) return;

    form.addEventListener("submit", function(e) {
        e.preventDefault();
        
        const formData = new FormData(form);
        
        fetch("update-manual-journal.php", {
            method: "POST",
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Tutup popup edit
                closeManualEditPopup();
                // Refresh modal detail
                showJournalDetail(journalId);
                // Refresh halaman General Journal setelah 1 detik
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } else {
                alert("Error: " + data.message);
            }
        })
        .catch(error => {
            alert("Error: " + error.message);
            console.error("Error:", error);
        });
    });
}

// Fungsi untuk menutup popup edit manual
function closeManualEditPopup() {
    document.getElementById("editManualJournalModal").style.display = "none";
}

// Fungsi untuk menambah baris di popup edit manual
function addManualEditRow(accountId = '', debit = '', credit = '') {
    const tbody = document.getElementById("manualEditLinesBody");
    if (!tbody) return;

    const tr = document.createElement("tr");
    const rowId = Date.now(); // Unique ID untuk baris
    tr.id = "manual-row-" + rowId;

    let accountOptions = '<option value="">-- Select Account --</option>';
    if (typeof accountsData !== 'undefined') {
        accountsData.forEach(acc => {
            const selected = acc.id == accountId ? 'selected' : '';
            accountOptions += `<option value="${acc.id}" ${selected}>${acc.code} - ${acc.name} (${acc.category})</option>`;
        });
    }

    tr.innerHTML = `
        <td>
            <select name="account_id[]" class="account-select" required>
                ${accountOptions}
            </select>
        </td>
        <td>
            <input type="number" name="debit[]" class="debit-input" value="${debit}" placeholder="0.00" min="0" step="0.01" oninput="calculateManualEditTotals()">
        </td>
        <td>
            <input type="number" name="credit[]" class="credit-input" value="${credit}" placeholder="0.00" min="0" step="0.01" oninput="calculateManualEditTotals()">
        </td>
        <td style="text-align: center;">
            <button type="button" class="delete-row-btn" onclick="deleteManualEditRow(${rowId})">✕</button>
        </td>
    `;
    tbody.appendChild(tr);
    calculateManualEditTotals();
}

// Fungsi hapus baris di popup edit manual
function deleteManualEditRow(rowId) {
    const row = document.getElementById("manual-row-" + rowId);
    if (row) {
        row.remove();
        calculateManualEditTotals();
    }
}

// Fungsi hitung total di popup edit manual
function calculateManualEditTotals() {
    let totalDebit = 0;
    let totalCredit = 0;

    document.querySelectorAll("#manualEditLinesBody .debit-input").forEach(input => {
        totalDebit += parseFloat(input.value) || 0;
    });
    document.querySelectorAll("#manualEditLinesBody .credit-input").forEach(input => {
        totalCredit += parseFloat(input.value) || 0;
    });

    document.getElementById("manualEditTotalDebit").innerHTML = "<strong>Rp " + totalDebit.toLocaleString('id-ID') + "</strong>";
    document.getElementById("manualEditTotalCredit").innerHTML = "<strong>Rp " + totalCredit.toLocaleString('id-ID') + "</strong>";

    const statusDiv = document.getElementById("manualEditBalanceStatus");
    const saveBtn = document.getElementById("manualEditSaveBtn");

    if (totalDebit === 0 && totalCredit === 0) {
        statusDiv.className = "balance-status unbalanced";
        statusDiv.innerHTML = "⚠️ Please enter at least one journal line";
        if(saveBtn) saveBtn.disabled = true;
    } else if (totalDebit === totalCredit) {
        statusDiv.className = "balance-status balanced";
        statusDiv.innerHTML = "✅ Journal Balanced";
        if(saveBtn) saveBtn.disabled = false;
    } else {
        statusDiv.className = "balance-status unbalanced";
        statusDiv.innerHTML = "❌ Not Balanced (Diff: Rp " + Math.abs(totalDebit - totalCredit).toLocaleString('id-ID') + ")";
        if(saveBtn) saveBtn.disabled = true;
    }
}
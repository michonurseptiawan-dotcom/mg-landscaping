<?php
require_once "../config/database.php";
session_start();
if (!isset($_SESSION["admin_username"])) {
    header("Location: login.php");
    exit;
}

// Ambil SEMUA akun dari COA
$accounts_result = $conn->query("SELECT account_name, category FROM tb_chart_of_accounts ORDER BY account_code ASC");
$accounts_list = $accounts_result->fetch_all(MYSQLI_ASSOC);
?>

<!-- =========================================
     FORM ADD TRANSACTION (Layout Asimetris)
========================================== -->
<form method="POST" action="save-transaction.php" id="addTransactionForm">
    <input type="hidden" name="project_id" value="<?php echo isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0; ?>">
    
    <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 20px 30px;">
        
        <!-- KOLOM KIRI -->
        <div style="display: flex; flex-direction: column; gap: 15px;">
            <div class="form-group" style="margin-bottom: 0;">
                <label for="add_trans_date">Transaction Date *</label>
                <input type="date" name="transaction_date" id="add_trans_date" required>
            </div>
            
            <div class="form-group" style="margin-bottom: 0;">
                <label for="add_trans_type">Type *</label>
                <select name="type" id="add_trans_type" required onchange="filterCategoryOptions('add')">
                    <option value="">-- Pilih Type --</option>
                    <option value="Income">Income</option>
                    <option value="Expense">Expense</option>
                    <option value="Additional Fund">Additional Fund</option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="add_trans_desc">Description *</label>
                <input type="text" name="description" id="add_trans_desc" placeholder="e.g. DP Client 1" required>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="add_trans_cat">Category *</label>
                <select name="category" id="add_trans_cat" required disabled>
                    <option value="">-- Pilih Type terlebih dahulu --</option>
                </select>
            </div>
        </div>

        <!-- KOLOM KANAN -->
        <div style="display: flex; flex-direction: column; gap: 15px;">
            <div class="form-group" style="margin-bottom: 0;">
                <label for="add_trans_qty">Quantity</label>
                <input type="number" name="quantity" id="add_trans_qty" placeholder="0" min="0" step="0.01" oninput="calculateTotal('add')">
            </div>
            
            <div class="form-group" style="margin-bottom: 0;">
                <label for="add_trans_unit">Unit</label>
                <input type="text" name="unit" id="add_trans_unit" placeholder="e.g. Unit, Set">
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="add_trans_price">Unit Price (Rp)</label>
                <input type="number" name="unit_price" id="add_trans_price" placeholder="0" min="0" oninput="calculateTotal('add')">
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="add_trans_total">Total Amount (Rp) *</label>
                <input type="number" name="total_amount" id="add_trans_total" placeholder="0" min="0" required>
            </div>
        </div>
    </div>

    <div class="form-actions" style="justify-content: flex-end; margin-top: 20px;">
        <button type="button" class="cancel-button" onclick="closeAddPopup()">Cancel</button>
        <button type="submit" class="save-button">Save Transaction</button>
    </div>
</form>

<!-- Script khusus untuk form ini -->
<script>
    // Data akun dari COA (disimpan di window agar accessible dari mana saja)
    window.allAccountsAdd = <?php echo json_encode($accounts_list); ?>;

    // Fungsi filter Category berdasarkan Type
    function filterCategoryOptions(formType) {
        const typeSelect = document.getElementById(formType + '_trans_type');
        const catSelect = document.getElementById(formType + '_trans_cat');
        const selectedType = typeSelect.value;
        
        // Reset dropdown
        catSelect.innerHTML = '<option value="">-- Pilih Category --</option>';
        
        if (!selectedType) {
            catSelect.disabled = true;
            return;
        }
        
        catSelect.disabled = false;
        
        // Filter akun berdasarkan Type
        let filteredAccounts = [];
        
        if (selectedType === 'Income') {
            filteredAccounts = window.allAccountsAdd.filter(acc => 
                acc.category && (acc.category.toLowerCase().includes('income') || 
                                 acc.category.toLowerCase().includes('revenue') ||
                                 acc.category.toLowerCase().includes('pendapatan'))
            );
        } else if (selectedType === 'Expense') {
            filteredAccounts = window.allAccountsAdd.filter(acc => 
                acc.category && acc.category.toLowerCase().includes('expense')
            );
        } else if (selectedType === 'Additional Fund') {
            filteredAccounts = window.allAccountsAdd.filter(acc => 
                acc.category && (acc.category.toLowerCase().includes('additional') || 
                                 acc.category.toLowerCase().includes('fund'))
            );
        }
        
        // Tambahkan option ke dropdown
        filteredAccounts.forEach(acc => {
            const option = document.createElement('option');
            option.value = acc.account_name;
            option.textContent = acc.account_name;
            catSelect.appendChild(option);
        });
        
        if (filteredAccounts.length === 0) {
            const option = document.createElement('option');
            option.value = '';
            option.textContent = '-- Tidak ada kategori tersedia --';
            option.disabled = true;
            catSelect.appendChild(option);
        }
    }

    // Fungsi auto-calculate Total Amount = Qty × Unit Price
    function calculateTotal(formType) {
        const qty = parseFloat(document.getElementById(formType + '_trans_qty').value) || 0;
        const price = parseFloat(document.getElementById(formType + '_trans_price').value) || 0;
        const total = qty * price;
        
        if (qty > 0 && price > 0) {
            document.getElementById(formType + '_trans_total').value = total;
        }
    }
</script>
<?php
require_once "../config/database.php";
session_start();
if (!isset($_SESSION["admin_username"])) {
    header("Location: login.php");
    exit;
}

$trans_id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

$stmt = $conn->prepare("SELECT * FROM tb_project_transactions WHERE id = ?");
$stmt->bind_param("i", $trans_id);
$stmt->execute();
$t = $stmt->get_result()->fetch_assoc();

if (!$t) {
    echo "<p style='color: red; text-align: center;'>Transaction not found.</p>";
    exit;
}

// Ambil SEMUA akun dari COA
$accounts_result = $conn->query("SELECT account_name, category FROM tb_chart_of_accounts ORDER BY account_code ASC");
$accounts_list = $accounts_result->fetch_all(MYSQLI_ASSOC);
?>

<!-- =========================================
     FORM EDIT TRANSACTION (Layout Asimetris)
========================================== -->
<form method="POST" action="update-transaction-detail-project.php" id="editTransactionForm">
    <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
    <input type="hidden" name="project_id" value="<?php echo $t['project_id']; ?>">
    
    <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 20px 30px;">
        
        <!-- KOLOM KIRI -->
        <div style="display: flex; flex-direction: column; gap: 15px;">
            <div class="form-group" style="margin-bottom: 0;">
                <label for="edit_trans_date">Transaction Date *</label>
                <input type="date" name="transaction_date" id="edit_trans_date" value="<?php echo htmlspecialchars($t['transaction_date']); ?>" required>
            </div>
            
            <div class="form-group" style="margin-bottom: 0;">
                <label for="edit_trans_type">Type *</label>
                <select name="type" id="edit_trans_type" required onchange="filterCategoryOptions('edit')">
                    <option value="Income" <?php echo $t['type'] == 'Income' ? 'selected' : ''; ?>>Income</option>
                    <option value="Expense" <?php echo $t['type'] == 'Expense' ? 'selected' : ''; ?>>Expense</option>
                    <option value="Additional Fund" <?php echo $t['type'] == 'Additional Fund' ? 'selected' : ''; ?>>Additional Fund</option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="edit_trans_desc">Description *</label>
                <input type="text" name="description" id="edit_trans_desc" value="<?php echo htmlspecialchars($t['description']); ?>" required>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="edit_trans_cat">Category *</label>
                <select name="category" id="edit_trans_cat" required>
                    <option value="">-- Memuat kategori... --</option>
                </select>
            </div>
        </div>

        <!-- KOLOM KANAN -->
        <div style="display: flex; flex-direction: column; gap: 15px;">
            <div class="form-group" style="margin-bottom: 0;">
                <label for="edit_trans_qty">Quantity</label>
                <input type="number" name="quantity" id="edit_trans_qty" value="<?php echo htmlspecialchars($t['quantity']); ?>" min="0" step="0.01" oninput="calculateTotal('edit')">
            </div>
            
            <div class="form-group" style="margin-bottom: 0;">
                <label for="edit_trans_unit">Unit</label>
                <input type="text" name="unit" id="edit_trans_unit" value="<?php echo htmlspecialchars($t['unit']); ?>">
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="edit_trans_price">Unit Price (Rp)</label>
                <input type="number" name="unit_price" id="edit_trans_price" value="<?php echo htmlspecialchars($t['unit_price']); ?>" min="0" oninput="calculateTotal('edit')">
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label for="edit_trans_total">Total Amount (Rp) *</label>
                <input type="number" name="total_amount" id="edit_trans_total" value="<?php echo htmlspecialchars($t['total_amount']); ?>" min="0" required>
            </div>
        </div>
    </div>

    <div class="form-actions" style="justify-content: flex-end; margin-top: 20px;">
        <button type="button" class="cancel-button" onclick="closeEditPopup()">Cancel</button>
        <button type="submit" class="save-button">Save Changes</button>
    </div>
</form>

<!-- Script khusus untuk form ini -->
<script>
    // Data akun dari COA
    window.allAccountsEdit = <?php echo json_encode($accounts_list); ?>;
    const currentCategory = "<?php echo htmlspecialchars($t['category']); ?>";

    // Fungsi filter Category berdasarkan Type
    function filterCategoryOptions(formType) {
        const typeSelect = document.getElementById(formType + '_trans_type');
        const catSelect = document.getElementById(formType + '_trans_cat');
        const selectedType = typeSelect.value;
        
        catSelect.innerHTML = '<option value="">-- Pilih Category --</option>';
        
        if (!selectedType) {
            catSelect.disabled = true;
            return;
        }
        
        catSelect.disabled = false;
        
        let filteredAccounts = [];
        
        if (selectedType === 'Income') {
            filteredAccounts = window.allAccountsEdit.filter(acc => 
                acc.category && (acc.category.toLowerCase().includes('income') || 
                                 acc.category.toLowerCase().includes('revenue') ||
                                 acc.category.toLowerCase().includes('pendapatan'))
            );
        } else if (selectedType === 'Expense') {
            filteredAccounts = window.allAccountsEdit.filter(acc => 
                acc.category && acc.category.toLowerCase().includes('expense')
            );
        } else if (selectedType === 'Additional Fund') {
            filteredAccounts = window.allAccountsEdit.filter(acc => 
                acc.category && (acc.category.toLowerCase().includes('additional') || 
                                 acc.category.toLowerCase().includes('fund'))
            );
        }
        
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

    // Fungsi auto-calculate Total Amount
    function calculateTotal(formType) {
        const qty = parseFloat(document.getElementById(formType + '_trans_qty').value) || 0;
        const price = parseFloat(document.getElementById(formType + '_trans_price').value) || 0;
        const total = qty * price;
        
        if (qty > 0 && price > 0) {
            document.getElementById(formType + '_trans_total').value = total;
        }
    }

    // Auto-trigger filter saat form edit dimuat, lalu set category yang sudah ada
    window.addEventListener('DOMContentLoaded', function() {
        filterCategoryOptions('edit');
        setTimeout(() => {
            document.getElementById('edit_trans_cat').value = currentCategory;
        }, 100);
    });
</script>
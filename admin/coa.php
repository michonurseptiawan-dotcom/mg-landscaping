<?php
/* ==================================================
DATABASE CONNECTION & SESSION
================================================== */
require_once "../config/database.php";
session_start();
if (!isset($_SESSION["admin_username"])) {
    header("Location: login.php");
    exit;
}

/* ==================================================
FETCH ALL ACCOUNTS & CALCULATE CURRENT BALANCE
================================================== */
$sql = "
    SELECT 
        a.id, 
        a.account_code, 
        a.account_name, 
        a.category, 
        a.normal_balance,
        COALESCE(SUM(CASE WHEN h.status = 'Posted' THEN l.debit ELSE 0 END), 0) as total_debit,
        COALESCE(SUM(CASE WHEN h.status = 'Posted' THEN l.credit ELSE 0 END), 0) as total_credit
    FROM tb_chart_of_accounts a
    LEFT JOIN tb_journal_lines l ON a.id = l.account_id
    LEFT JOIN tb_journal_headers h ON l.journal_header_id = h.id
    GROUP BY a.id, a.account_code, a.account_name, a.category, a.normal_balance
    ORDER BY a.account_code ASC
";

$accounts_result = $conn->query($sql);
$accounts = $accounts_result->fetch_all(MYSQLI_ASSOC);

function calculateBalance($category, $normal_balance, $debit, $credit) {
    if ($category === 'Asset' || $category === 'Expense') {
        return $debit - $credit;
    } else {
        return $credit - $debit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chart of Accounts | MG Landscaping</title>
    <link rel="stylesheet" href="admin-style.css">
    <!-- Font Awesome untuk Icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<div class="dashboard-container">
    <!-- =========================================
         HEADER + NAVBAR
    ========================================== -->
    <div class="dashboard-header">
        <div>
            <h1>Chart of Accounts (COA)</h1>
            <p>Manage your company's account list</p>
        </div>
        <nav class="horizontal-nav">
            <a href="dashboard.php" class="nav-link">Projects</a>
            <a href="general-journal.php" class="nav-link">General Journal</a>
            <a href="coa.php" class="nav-link active">COA</a>
            <div class="nav-dropdown">
                <a href="#" class="nav-link">Reports ▾</a>
                <div class="dropdown-content">
                    <a href="general-ledger.php">General Ledger</a>
                    <a href="trial-balance.php">Trial Balance</a>
                    <a href="profit-loss.php">Profit & Loss</a>
                    <a href="cash-flow.php">Cash Flow</a>
                </div>
            </div>
            <a href="logout.php" class="nav-link logout-link">Logout</a>
        </nav>
    </div>

    <!-- Notifikasi Sukses/Error -->
    <?php if (isset($_GET["success"])): ?>
        <div class="alert alert-success">✅ <?php echo htmlspecialchars($_GET["success"]); ?></div>
    <?php endif; ?>
    <?php if (isset($_GET["error"])): ?>
        <div class="alert alert-error">❌ <?php echo htmlspecialchars($_GET["error"]); ?></div>
    <?php endif; ?>

    <!-- =========================================
         HEADER TABEL + TOMBOL ADD
    ========================================== -->
    <div class="project-header" style="margin-top: 10px; margin-bottom: 20px;">
        <div>
            <h2 style="margin-bottom: 5px;">Registered Accounts</h2>
            <p style="color: #687068; margin: 0;">List of all accounts in the system.</p>
        </div>
        <button type="button" class="filter-button" onclick="openAddAccountModal()" style="background-color: #566747;">
            <i class="fa-solid fa-plus"></i> Add New Account
        </button>
    </div>

    <!-- =========================================
         TABEL DAFTAR AKUN
    ========================================== -->
    <div class="journal-table-container">
        <table>
            <thead>
                <tr>
                    <th style="width: 15%;">Code</th>
                    <th style="width: 30%;">Account Name</th>
                    <th style="width: 15%;">Type</th>
                    <th style="width: 12%;">Normal Balance</th>
                    <th style="width: 18%;" class="text-right">Current Balance</th>
                    <th style="width: 10%;" class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($accounts) > 0): ?>
                    <?php foreach ($accounts as $acc): 
                        $balance = calculateBalance($acc['category'], $acc['normal_balance'], $acc['total_debit'], $acc['total_credit']);
                    ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($acc['account_code']); ?></strong></td>
                            <td><?php echo htmlspecialchars($acc['account_name']); ?></td>
                            <td><?php echo htmlspecialchars($acc['category']); ?></td>
                            <td><?php echo htmlspecialchars($acc['normal_balance']); ?></td>
                            <td class="text-right">
                                <?php 
                                if ($balance == 0) {
                                    echo 'Rp 0';
                                } elseif ($balance < 0) {
                                    echo '<span class="text-negative">(Rp ' . number_format(abs($balance), 0, ',', '.') . ')</span>';
                                } else {
                                    echo 'Rp ' . number_format($balance, 0, ',', '.');
                                }
                                ?>
                            </td>
                            <td class="text-center">
                                <!-- Tombol Edit -->
                                <button type="button" class="action-btn action-btn-sm edit-btn" 
                                    onclick="openEditAccountModal(
                                        '<?php echo $acc['id']; ?>',
                                        '<?php echo htmlspecialchars($acc['account_code'], ENT_QUOTES); ?>',
                                        '<?php echo htmlspecialchars($acc['account_name'], ENT_QUOTES); ?>',
                                        '<?php echo htmlspecialchars($acc['category']); ?>',
                                        '<?php echo htmlspecialchars($acc['normal_balance']); ?>'
                                    )" 
                                    title="Edit Account">
                                    <i class="fa-regular fa-pen-to-square"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center" style="padding: 30px; color: #687068;">
                            No accounts found. Click "+ Add New Account" to create one.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div> <!-- End Dashboard Container -->

<!-- =========================================
     MODAL POPUP: ADD / EDIT ACCOUNT
========================================== -->
<div id="accountModal" class="modal-overlay" style="display: none;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3 id="accountModalTitle">Add New Account</h3>
            <button type="button" class="modal-close" onclick="closeAccountModal()">✕</button>
        </div>
        <div class="modal-body">
            <form method="POST" id="accountForm">
                <!-- Hidden ID untuk mode Edit -->
                <input type="hidden" name="account_id" id="account_id" value="">
                
                <div class="form-group">
                    <label for="account_code">Account Code *</label>
                    <input type="text" name="account_code" id="account_code" placeholder="e.g. 1-1001" required>
                </div>
                <div class="form-group">
                    <label for="account_name">Account Name *</label>
                    <input type="text" name="account_name" id="account_name" placeholder="e.g. Petty Cash" required>
                </div>
                <div class="form-group">
                    <label for="category">Account Type *</label>
                    <select name="category" id="category" required>
                        <option value="">-- Select Type --</option>
                        <option value="Asset">Asset</option>
                        <option value="Liability">Liability</option>
                        <option value="Equity">Equity</option>
                        <option value="Revenue">Revenue</option>
                        <option value="Expense">Expense</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="normal_balance">Normal Balance *</label>
                    <select name="normal_balance" id="normal_balance" required>
                        <option value="Debit">Debit</option>
                        <option value="Credit">Credit</option>
                    </select>
                </div>

                <div class="form-actions" style="justify-content: flex-end;">
                    <button type="button" class="cancel-button" onclick="closeAccountModal()">Cancel</button>
                    <button type="submit" class="save-button" id="accountSubmitBtn">Add Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =========================================
     JAVASCRIPT UNTUK MODAL
========================================== -->
<script>
    let isEditMode = false;

    // Buka modal untuk ADD
    function openAddAccountModal() {
        isEditMode = false;
        document.getElementById("accountModalTitle").textContent = "Add New Account";
        document.getElementById("accountSubmitBtn").textContent = "Add Account";
        document.getElementById("accountForm").action = "add-account.php";
        
        // Reset form
        document.getElementById("account_id").value = "";
        document.getElementById("account_code").value = "";
        document.getElementById("account_name").value = "";
        document.getElementById("category").value = "";
        document.getElementById("normal_balance").value = "Debit";
        
        document.getElementById("accountModal").style.display = "flex";
    }

    // Buka modal untuk EDIT (dengan data yang sudah ada)
    function openEditAccountModal(id, code, name, category, normalBalance) {
        isEditMode = true;
        document.getElementById("accountModalTitle").textContent = "Edit Account";
        document.getElementById("accountSubmitBtn").textContent = "Save Changes";
        document.getElementById("accountForm").action = "update-account.php";
        
        // Isi form dengan data yang ada
        document.getElementById("account_id").value = id;
        document.getElementById("account_code").value = code;
        document.getElementById("account_name").value = name;
        document.getElementById("category").value = category;
        document.getElementById("normal_balance").value = normalBalance;
        
        document.getElementById("accountModal").style.display = "flex";
    }

    function closeAccountModal() {
        document.getElementById("accountModal").style.display = "none";
    }

    // Tutup modal jika user klik di area gelap (luar modal)
    window.onclick = function(event) {
        const modal = document.getElementById("accountModal");
        if (event.target === modal) {
            closeAccountModal();
        }
    }

    // Fitur Tambahan: Jika ada error dari server, otomatis buka modal lagi
    <?php if (isset($_GET["error"])): ?>
        window.onload = function() {
            if (<?php echo isset($_GET["edit"]) && $_GET["edit"] == 1 ? 'true' : 'false'; ?>) {
                // Mode edit error
                openEditAccountModal(
                    '<?php echo $_GET["id"] ?? ""; ?>',
                    '<?php echo $_GET["code"] ?? ""; ?>',
                    '<?php echo $_GET["name"] ?? ""; ?>',
                    '<?php echo $_GET["category"] ?? ""; ?>',
                    '<?php echo $_GET["normal_balance"] ?? ""; ?>'
                );
            } else {
                openAddAccountModal();
            }
        }
    <?php endif; ?>
</script>

</body>
</html>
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
GET PROJECT ID
================================================== */
if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: dashboard.php");
    exit;
}
$project_id = (int) $_GET["id"];

/* ==================================================
HANDLE SORTING PARAMETER
================================================== */
$sort_order = isset($_GET["sort"]) && strtoupper($_GET["sort"]) === "DESC" ? "DESC" : "ASC";
$next_sort = $sort_order === "ASC" ? "DESC" : "ASC";
$sort_icon = $sort_order === "ASC" ? "↑" : "↓";

/* ==================================================
HANDLE DATE FILTER
================================================== */
$from_date = isset($_GET["from_date"]) ? $_GET["from_date"] : '';
$to_date = isset($_GET["to_date"]) ? $_GET["to_date"] : '';

/* ==================================================
FETCH PROJECT DATA (dari tb_projects)
================================================== */
$stmt = $conn->prepare("SELECT * FROM tb_projects WHERE id = ?");
$stmt->bind_param("i", $project_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows !== 1) {
    header("Location: dashboard.php");
    exit;
}
$project = $result->fetch_assoc();

/* ==================================================
GET PROJECT TRANSACTIONS (dari tb_project_transactions)
✅ DENGAN SORTING & DATE FILTER
================================================== */
$sql = "SELECT * FROM tb_project_transactions WHERE project_id = ?";
$params = [$project_id];
$types = "i";

if (!empty($from_date)) {
    $sql .= " AND transaction_date >= ?";
    $params[] = $from_date;
    $types .= "s";
}

if (!empty($to_date)) {
    $sql .= " AND transaction_date <= ?";
    $params[] = $to_date;
    $types .= "s";
}

$sql .= " ORDER BY transaction_date $sort_order, id $sort_order";

$transaction_stmt = $conn->prepare($sql);
$transaction_stmt->bind_param($types, ...$params);
$transaction_stmt->execute();
$transaction_result = $transaction_stmt->get_result();

/* ==================================================
CALCULATE RUNNING BALANCE
================================================== */
$running_balance = 0;
$transactions = [];
while ($transaction = $transaction_result->fetch_assoc()) {
    $t_type = $transaction["type"];
    $category = $transaction["category"];
    
    if ($t_type === "Income") {
        $running_balance += (float) $transaction["total_amount"];
    } elseif ($t_type === "Expense") {
        $running_balance -= (float) $transaction["total_amount"];
    } elseif ($t_type === "Additional Fund" && $category === "Additional Fund") {
        $running_balance += (float) $transaction["total_amount"];
    } elseif ($t_type === "Additional Fund" && $category === "Fund Repayment") {
        $running_balance -= (float) $transaction["total_amount"];
    }
    
    $transaction["balance"] = $running_balance;
    $transactions[] = $transaction;
}

/* ==================================================
GET PROJECT SUMMARY
================================================== */
$summary_stmt = $conn->prepare(
    "SELECT
        SUM(CASE WHEN type = 'Income' AND category = 'Customer Advance' THEN total_amount ELSE 0 END) AS customer_advance,
        SUM(CASE WHEN type = 'Expense' THEN total_amount ELSE 0 END) AS project_expense,
        SUM(CASE WHEN type = 'Additional Fund' AND category = 'Additional Fund' THEN total_amount ELSE 0 END) AS additional_fund,
        SUM(CASE WHEN type = 'Income' AND category = 'Final Payment' THEN total_amount ELSE 0 END) AS final_payment,
        SUM(CASE WHEN type = 'Additional Fund' AND category = 'Fund Repayment' THEN total_amount ELSE 0 END) AS fund_repayment
    FROM tb_project_transactions
    WHERE project_id = ?"
);
$summary_stmt->bind_param("i", $project_id);
$summary_stmt->execute();
$summary = $summary_stmt->get_result()->fetch_assoc();

/* ==================================================
CALCULATE SUMMARY VALUES
================================================== */
$customer_advance = $summary["customer_advance"] ?? 0;
$project_expense = $summary["project_expense"] ?? 0;
$additional_fund = $summary["additional_fund"] ?? 0;
$final_payment = $summary["final_payment"] ?? 0;
$fund_repayment = $summary["fund_repayment"] ?? 0;

$project_cash_after_fund = $customer_advance - $project_expense + $additional_fund;
$amount_available_for_sharing = $project_cash_after_fund + $final_payment - $fund_repayment;
$partner_share = $amount_available_for_sharing / 2;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Project Detail | MG Landscaping</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="admin-style.css">
    <style>
        .sort-link {
            text-decoration: none;
            color: inherit;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            transition: color 0.2s;
        }
        .sort-link:hover {
            color: #71845f;
        }
        .sort-icon {
            font-size: 12px;
            color: #71845f;
            font-weight: bold;
        }
        /* ✅ FILTER DI LUAR CARD - Style mirip Profit & Loss */
        .transaction-filter-bar {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        .filter-group {
            display: flex;
            align-items: flex-end;
            gap: 12px;
            flex-wrap: wrap;
        }
        .filter-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .filter-item label {
            font-size: 13px;
            font-weight: bold;
            color: #263326;
        }
        .filter-item input[type="date"] {
            padding: 10px 12px;
            border: 1px solid #d5d8d1;
            border-radius: 8px;
            font-size: 14px;
            outline: none;
            background-color: white;
            min-width: 150px;
        }
        .export-btn {
            padding: 12px 20px;
            background-color: #2980b9;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background-color 0.3s;
        }
        .export-btn:hover {
            background-color: #1f6391;
        }
    </style>
</head>
<body>

<div class="project-detail-container">
    <!-- =========================================
         PROJECT HEADER
    ========================================== -->
    <div class="project-detail-header">
        <div>
            <h1><?php echo htmlspecialchars($project["project_name"]); ?></h1>
            <p>Project Details</p>
        </div>
        <div>
            <a href="dashboard.php" class="back-button">← Back to Projects</a>
        </div>
    </div>

    <!-- =========================================
         PROJECT INFORMATION
    ========================================== -->
    <div class="project-information">
        <div class="information-header">
            <h2>Project Information</h2>
        </div>
        <div class="information-grid">
            <div class="information-item" style="grid-column: 1 / -1;">
                <span class="information-label">Project Name</span>
                <span class="information-value" style="font-size: 18px; font-weight: bold;"><?php echo htmlspecialchars($project["project_name"]); ?></span>
            </div>
            <div class="information-item">
                <span class="information-label">Client</span>
                <span class="information-value"><?php echo htmlspecialchars($project["client_name"]); ?></span>
            </div>
            <div class="information-item">
                <span class="information-label">Location</span>
                <span class="information-value"><?php echo htmlspecialchars($project["location"]); ?></span>
            </div>
            <div class="information-item">
                <span class="information-label">Project Value</span>
                <span class="information-value">Rp <?php echo number_format($project["project_value"], 0, ',', '.'); ?></span>
            </div>
            <div class="information-item">
                <span class="information-label">Start Date</span>
                <span class="information-value"><?php echo date("d M Y", strtotime($project["start_date"])); ?></span>
            </div>
            <div class="information-item">
                <span class="information-label">End Date</span>
                <span class="information-value"><?php echo $project["end_date"] ? date("d M Y", strtotime($project["end_date"])) : '-'; ?></span>
            </div>
            <div class="information-item">
                <span class="information-label">Status</span>
                <span class="information-value">
                    <?php if ($project["status"] === "Ongoing"): ?>
                        <span class="status status-ongoing">Ongoing</span>
                    <?php else: ?>
                        <span class="status status-completed">Completed</span>
                    <?php endif; ?>
                </span>
            </div>
        </div>
        <?php if (!empty($project["notes"])): ?>
        <div class="project-notes">
            <span class="information-label">Notes</span>
            <p><?php echo nl2br(htmlspecialchars($project["notes"])); ?></p>
        </div>
        <?php endif; ?>
    </div>

    <!-- =========================================
         PROJECT SUMMARY
    ========================================== -->
    <div class="project-summary">
        <div class="summary-header">
            <h2>Project Summary</h2>
            <p>Final financial summary based on project transactions.</p>
        </div>
        <div class="summary-vertical">
            <div class="summary-vertical-item">
                <span class="summary-vertical-label">Customer Advance</span>
                <span class="summary-vertical-value">Rp <?php echo number_format($customer_advance, 0, ',', '.'); ?></span>
            </div>
            <div class="summary-vertical-item">
                <span class="summary-vertical-label">Project Expense</span>
                <span class="summary-vertical-value text-negative">(Rp <?php echo number_format($project_expense, 0, ',', '.'); ?>)</span>
            </div>
            <div class="summary-vertical-item">
                <span class="summary-vertical-label">Additional Fund</span>
                <span class="summary-vertical-value">Rp <?php echo number_format($additional_fund, 0, ',', '.'); ?></span>
            </div>
            <div class="summary-vertical-item summary-vertical-highlight">
                <span class="summary-vertical-label">Project Cash After Fund</span>
                <span class="summary-vertical-value">Rp <?php echo number_format($project_cash_after_fund, 0, ',', '.'); ?></span>
            </div>
            <div class="summary-vertical-item">
                <span class="summary-vertical-label">Final Payment</span>
                <span class="summary-vertical-value">Rp <?php echo number_format($final_payment, 0, ',', '.'); ?></span>
            </div>
            <div class="summary-vertical-item">
                <span class="summary-vertical-label">Fund Repayment</span>
                <span class="summary-vertical-value text-negative">(Rp <?php echo number_format($fund_repayment, 0, ',', '.'); ?>)</span>
            </div>
            <div class="summary-vertical-item summary-vertical-highlight">
                <span class="summary-vertical-label">Amount Available for Sharing</span>
                <span class="summary-vertical-value">Rp <?php echo number_format($amount_available_for_sharing, 0, ',', '.'); ?></span>
            </div>
            <div class="summary-vertical-item summary-vertical-highlight">
                <span class="summary-vertical-label">Partner Share (50%)</span>
                <span class="summary-vertical-value">Rp <?php echo number_format($partner_share, 0, ',', '.'); ?></span>
            </div>
        </div>
    </div>

    <!-- =========================================
         ✅ FILTER & EXPORT (DI LUAR CARD, DI ATAS)
    ========================================== -->
    <div class="transaction-filter-bar">
        <!-- Grup Kiri: Filter Tanggal + Show Report -->
        <form method="GET" action="project-detail.php" class="filter-group">
            <input type="hidden" name="id" value="<?php echo $project_id; ?>">
            <input type="hidden" name="sort" value="<?php echo $sort_order; ?>">
            
            <div class="filter-item">
                <label for="from_date">From Date</label>
                <input type="date" name="from_date" id="from_date" value="<?php echo $from_date; ?>">
            </div>
            
            <div class="filter-item">
                <label for="to_date">To Date</label>
                <input type="date" name="to_date" id="to_date" value="<?php echo $to_date; ?>">
            </div>
            
            <button type="submit" class="filter-button">Show Transactions</button>
            
            <?php if (!empty($from_date) || !empty($to_date)): ?>
            <a href="project-detail.php?id=<?php echo $project_id; ?>" class="clear-filter">Clear</a>
            <?php endif; ?>
        </form>
        
        <!-- Grup Kanan: Export Report -->
        <button onclick="exportTransactions()" class="export-btn">
            <i class="fa-solid fa-print"></i> Export Report
        </button>
    </div>

    <!-- =========================================
         PROJECT TRANSACTIONS (CARD - TANPA FILTER)
    ========================================== -->
    <div class="project-transactions">
        <?php if (isset($_GET["deleted"])): ?>
        <div style="background-color: #e7eee2; color: #566747; padding: 12px 20px; border-radius: 8px; margin-bottom: 20px; font-weight: bold;">
            ✅ Transaction deleted successfully!
        </div>
        <?php endif; ?>
        
        <?php if (isset($_GET["updated"])): ?>
        <div style="background-color: #e7eee2; color: #566747; padding: 12px 20px; border-radius: 8px; margin-bottom: 20px; font-weight: bold;">
            ✅ Transaction updated successfully!
        </div>
        <?php endif; ?>

        <div class="transaction-header">
            <div>
                <h2>Project Transactions</h2>
                <p>Record income and expenses for this project.</p>
            </div>
            <div>
                <a href="add-transaction.php?project_id=<?php echo $project_id; ?>" class="add-transaction-button">+ Add Transaction</a>
            </div>
        </div>

        <div class="transaction-table-container">
            <table>
                <thead>
                    <tr>
                        <th>
                            <a href="?id=<?php echo $project_id; ?>&sort=<?php echo $next_sort; ?>&from_date=<?php echo $from_date; ?>&to_date=<?php echo $to_date; ?>" class="sort-link">
                                Date <span class="sort-icon"><?php echo $sort_icon; ?></span>
                            </a>
                        </th>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Category</th>
                        <th>Qty</th>
                        <th>Unit</th>
                        <th class="text-center">
                            <div class="th-header" style="align-items: center;">
                                <span>Unit Price</span>
                                <span class="th-currency">(Rp)</span>
                            </div>
                        </th>
                        <th class="text-center">
                            <div class="th-header" style="align-items: center;">
                                <span>Total</span>
                                <span class="th-currency">(Rp)</span>
                            </div>
                        </th>
                        <th class="text-center">
                            <div class="th-header" style="align-items: center;">
                                <span>Balance</span>
                                <span class="th-currency">(Rp)</span>
                            </div>
                        </th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($transactions) > 0): ?>
                        <?php foreach ($transactions as $t): ?>
                        <tr>
                            <td><?php echo date("d M Y", strtotime($t["transaction_date"])); ?></td>
                            <td><?php echo htmlspecialchars($t["type"]); ?></td>
                            <td><?php echo htmlspecialchars($t["description"]); ?></td>
                            <td><?php echo htmlspecialchars($t["category"]); ?></td>
                            <td><?php echo $t["quantity"] ? number_format($t["quantity"], 2) : '-'; ?></td>
                            <td><?php echo htmlspecialchars($t["unit"] ?? '-'); ?></td>
                            <td class="text-left"><?php echo $t["unit_price"] ? number_format($t["unit_price"], 0, ',', '.') : '-'; ?></td>
                            <td class="text-left"><?php echo number_format($t["total_amount"], 0, ',', '.'); ?></td>
                            <td class="text-left" style="<?php echo $t['balance'] < 0 ? 'color: #b94a48;' : ''; ?>">
                                <?php
                                if ($t['balance'] < 0) {
                                    echo '(' . number_format(abs($t['balance']), 0, ',', '.') . ')';
                                } else {
                                    echo number_format($t['balance'], 0, ',', '.');
                                }
                                ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="edit-transaction.php?id=<?php echo $t['id']; ?>&project_id=<?php echo $project_id; ?>"
                                       class="action-btn edit-btn"
                                       title="Edit Transaction">
                                        <i class="fa-regular fa-pen-to-square"></i>
                                    </a>
                                    <a href="delete-transaction.php?id=<?php echo $t['id']; ?>&project_id=<?php echo $project_id; ?>"
                                       class="action-btn delete-btn"
                                       title="Delete Transaction"
                                       onclick="return confirm('Are you sure you want to delete this transaction?');">
                                        <i class="fa-regular fa-trash-can"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" class="empty-transaction">No transactions found for the selected period.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="transaction.js"></script>
<script>
function exportTransactions() {
    const url = 'export-project-transactions.php?project_id=<?php echo $project_id; ?>&from_date=<?php echo $from_date; ?>&to_date=<?php echo $to_date; ?>';
    window.open(url, '_blank');
}
</script>

</body>
</html>
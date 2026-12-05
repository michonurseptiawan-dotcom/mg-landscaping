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
HANDLE FILTER (GET REQUEST)
================================================== */
$from_date = isset($_GET["from_date"]) ? $_GET["from_date"] : date("Y-m-01");
$to_date = isset($_GET["to_date"]) ? $_GET["to_date"] : date("Y-m-d");

/* ==================================================
FETCH DATA
================================================== */
// 1. Cari ID Akun Cash (Asumsi kode akun '1-1000')
$cash_acc = $conn->query("SELECT id FROM tb_chart_of_accounts WHERE account_code = '1-1000'")->fetch_assoc();
$cash_id = $cash_acc ? $cash_acc['id'] : 0;

// 2. Ambil semua akun untuk pemetaan nama
$acc_map = [];
$acc_res = $conn->query("SELECT id, account_name FROM tb_chart_of_accounts");
while ($row = $acc_res->fetch_assoc()) {
    $acc_map[$row['id']] = $row['account_name'];
}

// 3. Ambil semua jurnal yang sudah di-Posting dalam periode
$journals = $conn->query(
    "SELECT id, date, description 
     FROM tb_journal_headers 
     WHERE status = 'Posted' 
     AND date >= '$from_date' AND date <= '$to_date'
     ORDER BY date ASC"
);

$inflows = [];  // [Nama Akun => Total]
$outflows = []; // [Nama Akun => Total]
$total_in = 0;
$total_out = 0;

if ($cash_id > 0 && $journals->num_rows > 0) {
    while ($j = $journals->fetch_assoc()) {
        $jid = $j['id'];
        
        // Ambil baris-baris jurnal ini
        $lines = $conn->query("SELECT account_id, debit, credit FROM tb_journal_lines WHERE journal_header_id = $jid");
        $line_arr = $lines->fetch_all(MYSQLI_ASSOC);
        
        $is_cash_in = false;
        $is_cash_out = false;
        $counterparts = [];
        
        // Analisis baris
        foreach ($line_arr as $l) {
            if ($l['account_id'] == $cash_id) {
                if ($l['debit'] > 0) $is_cash_in = true;
                if ($l['credit'] > 0) $is_cash_out = true;
            } else {
                $counterparts[] = $l;
            }
        }
        
        // Jika Kas Masuk (Debit), maka pasangannya adalah Kredit (Sumber Dana)
        if ($is_cash_in) {
            foreach ($counterparts as $c) {
                if ($c['credit'] > 0) {
                    $name = $acc_map[$c['account_id']] ?? 'Unknown';
                    $inflows[$name] = ($inflows[$name] ?? 0) + $c['credit'];
                    $total_in += $c['credit'];
                }
            }
        }
        
        // Jika Kas Keluar (Kredit), maka pasangannya adalah Debit (Tujuan)
        if ($is_cash_out) {
            foreach ($counterparts as $c) {
                if ($c['debit'] > 0) {
                    $name = $acc_map[$c['account_id']] ?? 'Unknown';
                    $outflows[$name] = ($outflows[$name] ?? 0) + $c['debit'];
                    $total_out += $c['debit'];
                }
            }
        }
    }
}

$net_cash_flow = $total_in - $total_out;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cash Flow | MG Landscaping</title>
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
            <h1>Cash Flow</h1>
            <p>Statement of Cash Inflow and Outflow</p>
        </div>
        <nav class="horizontal-nav">
            <a href="dashboard.php" class="nav-link">Projects</a>
            <a href="general-journal.php" class="nav-link">General Journal</a>
            <a href="coa.php" class="nav-link">COA</a>
            <div class="nav-dropdown">
                <a href="#" class="nav-link active">Reports ▾</a>
                <div class="dropdown-content">
                    <a href="general-ledger.php">General Ledger</a>
                    <a href="trial-balance.php">Trial Balance</a>
                    <a href="profit-loss.php">Profit & Loss</a>
                    <a href="cash-flow.php" class="active-submenu">Cash Flow</a>
                </div>
            </div>
            <a href="logout.php" class="nav-link logout-link">Logout</a>
        </nav>
    </div>

    <!-- =========================================
         FILTER PERIODE (HORIZONTAL COMPACT)
    ========================================== -->
    <div class="project-tools" style="margin-bottom: 20px; justify-content: space-between; align-items: flex-end;">
        <!-- Grup Kiri: Tanggal + Show Report -->
        <form method="GET" action="cash-flow.php" style="display: flex; align-items: flex-end; gap: 10px; flex-wrap: wrap;">
            <div style="display: flex; flex-direction: column; gap: 5px;">
                <label for="from_date" style="font-size: 13px; font-weight: bold; color: #263326;">From Date</label>
                <input type="date" name="from_date" id="from_date" value="<?php echo $from_date; ?>" 
                    style="padding: 10px 12px; border: 1px solid #d5d8d1; border-radius: 8px; font-size: 14px; outline: none; background-color: white;">
            </div>
            <div style="display: flex; flex-direction: column; gap: 5px;">
                <label for="to_date" style="font-size: 13px; font-weight: bold; color: #263326;">To Date</label>
                <input type="date" name="to_date" id="to_date" value="<?php echo $to_date; ?>" 
                    style="padding: 10px 12px; border: 1px solid #d5d8d1; border-radius: 8px; font-size: 14px; outline: none; background-color: white;">
            </div>
            <button type="submit" class="filter-button">Show Report</button>
        </form>
        
        <!-- Grup Kanan: Export Report (mojok kanan) -->
        <button type="button" class="filter-button" onclick="exportCashFlow()" style="background-color: #2980b9;">
            <i class="fa-solid fa-print"></i> Export Report
        </button>
    </div>

    <!-- =========================================
         CASH FLOW REPORT
    ========================================== -->
    <div class="project-header" style="margin-top: 10px;">
        <h2>Cash Flow Statement</h2>
        <p style="color: #687068;">Period: <?php echo date("d M Y", strtotime($from_date)); ?> to <?php echo date("d M Y", strtotime($to_date)); ?></p>
    </div>

    <?php if (count($inflows) > 0 || count($outflows) > 0): ?>
        <div class="journal-table-container">
            <table>
                <thead>
                    <tr>
                        <th style="width: 60%;">Description / Account</th>
                        <th class="text-right" style="width: 20%;">Amount</th>
                        <th class="text-right" style="width: 20%;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- CASH INFLOW -->
                    <tr style="background-color: #f8f7f2;">
                        <td colspan="3" style="font-weight: bold; color: #566747; padding: 12px 16px;">
                            CASH INFLOW (Kas Masuk)
                        </td>
                    </tr>
                    <?php if (count($inflows) > 0): ?>
                        <?php foreach ($inflows as $name => $amt): ?>
                            <tr>
                                <td style="padding-left: 30px;"><?php echo htmlspecialchars($name); ?></td>
                                <td class="text-right">Rp <?php echo number_format($amt, 0, ',', '.'); ?></td>
                                <td></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr style="background-color: #e7eee2; font-weight: bold;">
                            <td style="text-align: right; padding-right: 20px;">Total Cash Inflow</td>
                            <td></td>
                            <td class="text-right">Rp <?php echo number_format($total_in, 0, ',', '.'); ?></td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" style="text-align: center; color: #687068; padding: 20px;">No cash inflow in this period.</td>
                        </tr>
                    <?php endif; ?>

                    <!-- CASH OUTFLOW -->
                    <tr style="background-color: #f8f7f2;">
                        <td colspan="3" style="font-weight: bold; color: #b94a48; padding: 12px 16px;">
                            CASH OUTFLOW (Kas Keluar)
                        </td>
                    </tr>
                    <?php if (count($outflows) > 0): ?>
                        <?php foreach ($outflows as $name => $amt): ?>
                            <tr>
                                <td style="padding-left: 30px;"><?php echo htmlspecialchars($name); ?></td>
                                <td class="text-right">Rp <?php echo number_format($amt, 0, ',', '.'); ?></td>
                                <td></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr style="background-color: #fff0f0; font-weight: bold;">
                            <td style="text-align: right; padding-right: 20px;">Total Cash Outflow</td>
                            <td></td>
                            <td class="text-right">Rp <?php echo number_format($total_out, 0, ',', '.'); ?></td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" style="text-align: center; color: #687068; padding: 20px;">No cash outflow in this period.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <!-- NET CASH FLOW -->
                    <tr class="total-row" style="background-color: <?php echo $net_cash_flow >= 0 ? '#e7eee2' : '#fff0f0'; ?>; font-size: 16px;">
                        <td style="text-align: right; padding-right: 20px;">
                            <strong>NET CASH FLOW</strong>
                        </td>
                        <td></td>
                        <td class="text-right">
                            <strong>
                                <?php 
                                if ($net_cash_flow < 0) {
                                    echo '<span class="text-negative">(Rp ' . number_format(abs($net_cash_flow), 0, ',', '.') . ')</span>';
                                } else {
                                    echo 'Rp ' . number_format($net_cash_flow, 0, ',', '.');
                                }
                                ?>
                            </strong>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Status Net Cash Flow -->
        <?php if ($net_cash_flow > 0): ?>
            <div class="balance-status balanced" style="margin-top: 20px; text-align: center; font-size: 16px;">
                ✅ NET CASH INFLOW: Rp <?php echo number_format($net_cash_flow, 0, ',', '.'); ?>
            </div>
        <?php elseif ($net_cash_flow < 0): ?>
            <div class="balance-status unbalanced" style="margin-top: 20px; text-align: center; font-size: 16px;">
                ❌ NET CASH OUTFLOW: Rp <?php echo number_format(abs($net_cash_flow), 0, ',', '.'); ?>
            </div>
        <?php else: ?>
            <div class="balance-status" style="margin-top: 20px; text-align: center; font-size: 16px; background-color: #f2f3ef; color: #687068;">
                ⚪ NO CASH TRANSACTIONS POSTED for the selected period
            </div>
        <?php endif; ?>

    <?php else: ?>
        <div class="alert alert-success" style="margin-top: 30px; text-align: center;">
            No posted transactions found for the selected period.
        </div>
    <?php endif; ?>

</div>

   <script>
   function exportCashFlow() {
       const fromDate = document.getElementById('from_date').value;
       const toDate = document.getElementById('to_date').value;
       
       let url = 'export-cash-flow.php?';
       if (fromDate) url += 'from_date=' + fromDate + '&';
       if (toDate) url += 'to_date=' + toDate;
       
       window.open(url, '_blank');
   }
   </script>

</body>
</html>
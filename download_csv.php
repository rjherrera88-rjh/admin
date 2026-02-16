<?php
session_start(); // ADDED: Para makuha ang username ng naka-login
include "db.php";

// ADDED: Security Check
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

$admin_user = $_SESSION['username'];
// Kunin ang type (SAVINGS, LOAN, o BILLS) mula sa URL
$type = isset($_GET['type']) ? $_GET['type'] : '';

/* ADDED: Branch Detection Logic */
$target_branch = "";
$prefix = substr($admin_user, 0, 3);
$branch_map = [
    'bt_' => 'Batangas', 'cl_' => 'Calamba', 'lr_' => 'Laurel', 'ln_' => 'Lian',
    'lp_' => 'Lipa', 'lb_' => 'Lobo', 'lc_' => 'Lucena', 'mv_' => 'Malvar',
    'mk_' => 'Mataas na Kahoy', 'pg_' => 'Padre Garcia', 'sj_' => 'San Jose',
    'sn_' => 'San Juan', 'st_' => 'Sta. Teresita', 'tg_' => 'Tagaytay',
    'tn_' => 'Tanauan', 'ty_' => 'Tanay', 'at_' => 'Atimonan', 'bl_' => 'Balayan',
    'gt_' => 'General Trias', 'ib_' => 'Ibaan', 'lm_' => 'Lemery', 'mb_' => 'Mabini',
    'ps_' => 'Pagsanjan', 'tl_' => 'Tingloy'
];

foreach ($branch_map as $p => $name) {
    if (strpos($admin_user, $p) === 0) {
        $target_branch = $name;
        break;
    }
}

// ADDED: Branch Filter variable
$branch_filter = "";
if ($target_branch != "") {
    $branch_filter = " AND branch = '$target_branch'";
}

if ($type != '') {
    // Pangalan ng file na mada-download (Dinagdag ang branch name sa filename)
    $filename = "MCRBI_" . ($target_branch ? $target_branch . "_" : "") . $type . "_Report_" . date('Y-m-d') . ".csv";
    
    // Headers para pilitin ang browser na i-download ang file bilang CSV
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);

    // I-open ang output stream
    $output = fopen('php://output', 'w');

    // Header ng columns sa loob ng Excel/CSV
    fputcsv($output, array('Fullname', 'Transaction Type', 'Amount', 'Account/Product No.', 'Status', 'Date Created'));

    // SQL Query: ADDED $branch_filter sa loob ng dalawang SELECT statement
    $sql = "SELECT Fullname, transaction_type, amount, 
            IF(account_number != '', account_number, product_number) as ref_num, 
            status, created_at 
            FROM (
                SELECT * FROM transaction WHERE transaction_type LIKE '%$type%' $branch_filter
                UNION ALL
                SELECT * FROM transaction_archive WHERE transaction_type LIKE '%$type%' $branch_filter
            ) as combined_data 
            ORDER BY created_at DESC";

    $result = $conn->query($sql);

    if($result) {
        while ($row = $result->fetch_assoc()) {
            fputcsv($output, $row);
        }
    }

    fclose($output);
    exit();
} else {
    echo "Error: No transaction type specified.";
}
?>
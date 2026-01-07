<?php
session_start();
// if not logged in or not user, redirect to login
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'user') {
    header("Location: dbaLogin.php");
    exit();
}

$servername = "localhost"; $username = "root"; $password = ""; $dbname = "payroll_db";
$conn = new mysqli($servername, $username, $password, $dbname);

if (isset($_POST['export_csv'])) {
    header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename="payroll_report.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, array('ID', 'Employee', 'Days', 'Net Pay', 'Status', 'Date'));
    $result = $conn->query("SELECT p.id, e.name, p.days_worked, p.net_pay, p.status, p.payroll_date FROM payroll p JOIN employees e ON p.employee_id = e.id");
    while ($row = $result->fetch_assoc()) fputcsv($output, $row);
    fclose($output); exit();
}

//
// Query the SQL View instead of calculating in PHP
$monthlyReportData = $conn->query("SELECT * FROM view_monthly_report ORDER BY sort_date DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Employee Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-secondary mb-4 shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold" href="#">👤 Employee Portal</a>
    <div class="d-flex align-items-center gap-3">
        <span class="text-white small">Logged in as User</span>
        <a href="dbaLogin.php" class="btn btn-danger btn-sm fw-bold">Sign Out</a>
    </div>
  </div>
</nav>

<div class="container pb-5">
    <div class="row">
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm h-100"> 
                <div class="card-header bg-success text-white"><h5 class="mb-0">Employee Directory</h5></div>
                <div class="card-body">
                    <p class="text-muted small">Active department members.</p>
                    <table class="table table-bordered table-striped table-sm">
                        <thead class="table-light"><tr><th>Name</th><th>Dept</th></tr></thead>
                        <tbody>
                            <?php $res=$conn->query("SELECT * FROM employees"); while($row=$res->fetch_assoc()){ echo "<tr><td>{$row['name']}</td><td>{$row['department']}</td></tr>"; } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm h-100"> 
                <div class="card-header bg-dark text-white"><h5 class="mb-0">My Payroll History</h5></div>
                <div class="card-body">
                    <div class="d-flex justify-content-end mb-2 gap-2">
                         <button type="button" class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#monthlyReportModal">Summary</button>
                        <form method="POST" class="m-0"><button name="export_csv" class="btn btn-sm btn-outline-dark">Download CSV</button></form>
                    </div>
                    <table class="table table-hover table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>Name</th>
                                <th>Net Pay</th>
                                <th>Work Time</th> <th>Absent</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            //
                            // Get the ID we saved during login
                            $myID = isset($_SESSION['employee_id']) ? $_SESSION['employee_id'] : 0;

                            // Filter: WHERE p.employee_id = $myID
                            $pay = $conn->query("SELECT p.*, e.name 
                                                FROM payroll p 
                                                JOIN employees e ON p.employee_id = e.id 
                                                WHERE p.employee_id = '$myID' 
                                                ORDER BY p.id DESC LIMIT 10"); 
                            while($row=$pay->fetch_assoc()){ 
                                echo "<tr>
                                        <td>{$row['name']}</td>
                                        <td class='fw-bold text-success'>{$row['net_pay']}</td>
                                        <td>{$row['days_worked']} Days + {$row['hours_worked']} Hrs</td>
                                        <td class='text-danger'>{$row['days_absent']}</td>
                                        <td>{$row['payroll_date']}</td>
                                    </tr>"; 
                            } 
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div> 
</div>

<div class="modal fade" id="monthlyReportModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Monthly Report</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><table class="table table-bordered"><tr><th>Month</th><th>Total</th></tr><?php while($m=$monthlyReportData->fetch_assoc()){ echo "<tr><td>{$m['month_year']}</td><td>{$m['total_payout']}</td></tr>"; } ?></table></div></div></div></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
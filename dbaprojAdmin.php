<?php
session_start();
// if not logged in OR not an admin, redirect to dbaLogin.php
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['role'] !== 'admin') {
    header("Location: dbaLogin.php");
    exit();
}

$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "payroll_db";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

// Handle form submissions
if (isset($_POST['add_employee'])) {
    $name = $_POST['name'];
    $dept = $_POST['department'];
    $rate = $_POST['rate'];

    // 1. Add to Employees Table
    $conn->query("INSERT INTO employees (name, department, daily_rate) VALUES ('$name', '$dept', '$rate')");

    // 2. auto create user account (pass = name)
    $pass = password_hash($name, PASSWORD_DEFAULT);
    // Check if username exists to prevent errors
    $check = $conn->query("SELECT id FROM users WHERE username='$name'");
    if($check->num_rows == 0) {
        $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'user')");
        $stmt->bind_param("ss", $name, $pass);
        $stmt->execute();
    }

    header("Location: dbaprojAdmin.php"); exit();
}

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    //get the employee name to delete the user account
    $res = $conn->query("SELECT name FROM employees WHERE id='$id'");
    if ($row = $res->fetch_assoc()) {
        $nameToDelete = $row['name'];

        //Delete the User account
        $conn->query("DELETE FROM users WHERE username='$nameToDelete'");
    }

    //Delete the employee
    $conn->query("DELETE FROM employees WHERE id='$id'");

    header("Location: dbaprojAdmin.php"); exit();
}
if (isset($_POST['update_employee'])) {
    $conn->query("UPDATE employees SET department='{$_POST['update_dept']}', daily_rate='{$_POST['update_rate']}' WHERE id='{$_POST['update_id']}'");
    header("Location: dbaprojAdmin.php"); exit();
}
if (isset($_POST['calc_payroll'])) {
    //Log to Attendance
    $emp_id = $_POST['emp_id'];
    $conn->query("INSERT INTO attendance (employee_id, status) VALUES ('$emp_id', 'Payroll Run')");

    //Call Procedure with HOURS
    $hours = $_POST['hours_worked'] ? $_POST['hours_worked'] : 0;
    $conn->query("CALL GenerateSalary({$_POST['emp_id']}, {$_POST['days_worked']}, $hours, {$_POST['days_absent']}, {$_POST['deductions']})");
    
    header("Location: dbaprojAdmin.php"); exit();
}
if (isset($_POST['export_csv'])) {
    header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename="payroll_report.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, array('ID', 'Employee', 'Days', 'Net Pay', 'Status', 'Date'));
    $result = $conn->query("SELECT p.id, e.name, p.days_worked, p.net_pay, p.status, p.payroll_date FROM payroll p JOIN employees e ON p.employee_id = e.id");
    while ($row = $result->fetch_assoc()) fputcsv($output, $row);
    fclose($output); exit();
}
if (isset($_POST['import_csv'])) {
    $file = fopen($_FILES["file"]["tmp_name"], "r"); fgetcsv($file);
    while (($col = fgetcsv($file, 10000, ",")) !== FALSE) {
        $empId = $conn->query("SELECT id FROM employees WHERE name = '{$col[1]}' LIMIT 1")->fetch_assoc()['id'];
        if($empId) $conn->query("INSERT INTO payroll (employee_id, days_worked, net_pay, status, payroll_date) VALUES ('$empId', '{$col[2]}', '{$col[3]}', '{$col[4]}', '{$col[5]}')");
    }
    fclose($file); header("Location: dbaprojAdmin.php"); exit();
}
if (isset($_POST['backup_db'])) {
    // for backup
    $backupDir = "backups/"; if (!file_exists($backupDir)) { mkdir($backupDir, 0777, true); }
    $date = date("Y-m-d_H-i-s"); $filename = $backupDir . "backup_" . $date . ".sql"; $handle = fopen($filename, 'w+');
    $tables = array(); $result = $conn->query("SHOW TABLES"); while($row = $result->fetch_row()) { $tables[] = $row[0]; }
    foreach($tables as $table) {
        $result = $conn->query("SHOW CREATE TABLE $table"); $row = $result->fetch_row(); fwrite($handle, "\n\nDROP TABLE IF EXISTS `$table`;\n" . $row[1] . ";\n\n");
        $result = $conn->query("SELECT * FROM $table"); while($row = $result->fetch_assoc()) {
            $sql = "INSERT INTO `$table` VALUES("; $values = array(); foreach($row as $value) { $values[] = "'" . $conn->real_escape_string($value) . "'"; }
            $sql .= implode(', ', $values) . ");\n"; fwrite($handle, $sql);
        }
    }
    fclose($handle); echo "<script>alert('Backup Success!'); window.location.href='dbaprojAdmin.php';</script>";
}

// Query for SQL View 
$monthlyReportData = $conn->query("SELECT * FROM view_monthly_report ORDER BY sort_date DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold" href="#">⚡ Payroll Admin</a>
    <div class="d-flex align-items-center gap-3">
        <span class="text-white small">Logged in as Admin</span>
        <a href="dbaLogin.php" class="btn btn-danger btn-sm fw-bold">Sign Out</a>
    </div>
  </div>
</nav>

<div class="container pb-5">
    <div class="row">
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm h-100"> 
                <div class="card-header bg-primary text-white"><h5 class="mb-0">Manage Employees</h5></div>
                <div class="card-body">
                    <form method="POST">
                        <label class="fw-bold text-success">Add Employee</label>
                        <div class="input-group mb-3"><input type="text" name="name" class="form-control" placeholder="Name" required>
                            <select name="department" class="form-select" required>
                            <option value="" disabled selected>Select Dept</option>
                            <?php 
                            $dept_res = $conn->query("SELECT dept_name FROM departments");
                            while($d = $dept_res->fetch_assoc()){ 
                                echo "<option value='{$d['dept_name']}'>{$d['dept_name']}</option>"; 
                            } 
                            ?>
                            </select>
                        <input type="number" name="rate" class="form-control" placeholder="Rate" required><button type="submit" name="add_employee" class="btn btn-success">+</button></div>
                    </form>
                    <form method="POST">
                        <label class="fw-bold text-warning">Update Employee</label>
                        <div class="input-group"><input type="number" name="update_id" class="form-control" placeholder="ID" required><input type="text" name="update_dept" class="form-control" placeholder="New Dept" required><input type="number" name="update_rate" class="form-control" placeholder="New Rate" required><button type="submit" name="update_employee" class="btn btn-warning">Update</button></div>
                    </form>
                    <hr>
                    <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                        <table class="table table-sm table-bordered">
                            <thead class="table-light"><tr><th>ID</th><th>Name</th><th>Dept</th><th>Rate</th><th>Del</th></tr></thead>
                            <tbody>
                                <?php $res = $conn->query("SELECT * FROM employees"); while($row=$res->fetch_assoc()){ echo "<tr><td>{$row['id']}</td><td>{$row['name']}</td><td>{$row['department']}</td><td>{$row['daily_rate']}</td><td><a href='dbaprojAdmin.php?delete={$row['id']}' class='btn btn-danger btn-sm py-0' onclick='return confirm(\"Sure?\")'>x</a></td></tr>"; } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm h-100"> 
                <div class="card-header bg-secondary text-white"><h5 class="mb-0">Payroll & Reports</h5></div>
                <div class="card-body">
                    <form method="POST" class="mb-3">
                        <label class="fw-bold">Calculate Salary</label>
                        <select name="emp_id" class="form-select mb-2" required>
                            <option value="" disabled selected>Select Employee</option>
                            <?php $emps=$conn->query("SELECT * FROM employees"); while($r=$emps->fetch_assoc()) echo "<option value='{$r['id']}'>{$r['name']}</option>"; ?>
                        </select>
                        
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <div class="input-group">
                                    <span class="input-group-text">Days</span>
                                    <input type="number" name="days_worked" class="form-control" placeholder="Full Days" required>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="input-group">
                                    <span class="input-group-text">Hours</span>
                                    <input type="number" step="0.01" name="hours_worked" class="form-control" placeholder="Partial" value="0">
                                </div>
                            </div>
                        </div>

                        <div class="input-group mb-2">
                            <span class="input-group-text">Days Absent</span>
                            <input type="number" name="days_absent" class="form-control" value="0" required>
                        </div>
                        <div class="input-group mb-2">
                            <span class="input-group-text">Deductions</span>
                            <input type="number" name="deductions" class="form-control" value="0" required>
                        </div>
                        
                        <button name="calc_payroll" class="btn btn-dark w-100">Run Payroll</button>
                    </form>
                    <div class="d-flex gap-1 mb-2">
                        <form method="POST" class="m-0"><button name="export_csv" class="btn btn-sm btn-outline-dark">Export CSV</button></form>
                        <form method="POST" class="m-0"><button name="backup_db" class="btn btn-sm btn-danger">Backup DB</button></form>
                        <button class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#monthlyReportModal">View Report</button>
                        <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#importModal">Import CSV</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped table-sm">
                            <thead class="table-light"><tr><th>Name</th><th>Net</th><th>Status</th><th>Date</th></tr></thead>
                            <tbody>
                                <?php $pay=$conn->query("SELECT p.*, e.name FROM payroll p JOIN employees e ON p.employee_id=e.id ORDER BY p.id DESC LIMIT 5"); while($row=$pay->fetch_assoc()){ echo "<tr><td>{$row['name']}</td><td>{$row['net_pay']}</td><td>{$row['status']}</td><td>{$row['payroll_date']}</td></tr>"; } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="monthlyReportModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Monthly Report</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><table class="table table-bordered"><tr><th>Month</th><th>Total</th></tr><?php while($m=$monthlyReportData->fetch_assoc()){ echo "<tr><td>{$m['month_year']}</td><td>{$m['total_payout']}</td></tr>"; } ?></table></div></div></div></div>
<div class="modal fade" id="importModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><div class="modal-body"><form method="POST" enctype="multipart/form-data"><input type="file" name="file" class="form-control mb-2"><button name="import_csv" class="btn btn-success w-100">Upload</button></form></div></div></div></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
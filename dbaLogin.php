<?php
session_start();

$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "payroll_db";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

if (isset($_POST['login'])) {
    $inputUser = $_POST['username'];
    $inputPass = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $inputUser);
    $stmt->execute();
    $stmt->store_result();

    // check if user exist
    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id, $hashed_password, $role);
        $stmt->fetch();

        // check password
        if (password_verify($inputPass, $hashed_password)) {
            $_SESSION['loggedin'] = true;
            $_SESSION['user_id'] = $id;
            $_SESSION['role'] = $role;
            $_SESSION['username'] = $inputUser; 

            // NEW: If it's a User, find their Employee ID ---
            if ($role === 'user') {
                // check employees table for matching name
                $empCheck = $conn->prepare("SELECT id FROM employees WHERE name = ?");
                $empCheck->bind_param("s", $inputUser);
                $empCheck->execute();
                $res = $empCheck->get_result();
                
                if ($row = $res->fetch_assoc()) {
                    $_SESSION['employee_id'] = $row['id']; // Store this for the User Page
                } else {
                    // Fallback if name doesn't match exactly
                    $_SESSION['employee_id'] = 0; 
                }
            }

            // user or admin
            if ($role === 'admin') {
                header("Location: dbaprojAdmin.php");
            } else {
                header("Location: dbaprojUser.php");
            }
            exit();
        } else {
            $error = "Incorrect Password!";
        }
    } else {
        $error = "Username not found!";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Payroll System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-card { width: 100%; max-width: 400px; }
    </style>
</head>
<body>

<div class="card login-card shadow-lg border-0">
    <div class="card-header bg-dark text-white text-center py-3">
        <h4 class="mb-0">🔐 System Login</h4>
    </div>
    <div class="card-body p-4">
        <?php if(isset($error)): ?>
            <div class="alert alert-danger text-center p-2"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" name="login" class="btn btn-primary w-100">Sign In</button>
        </form>
    </div>
    <div class="card-footer text-center text-muted small">
        Enter your database credentials.
    </div>
</div>

</body>
</html>
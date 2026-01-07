<?php
$servername = "localhost";
$username = "root";
$password = ""; 
$dbname = "payroll_db";

$conn = new mysqli($servername, $username, $password, $dbname);

// if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

// // 1. Create Admin User (Pass: admin)
// $adminUser = "admin";
// $adminPass = password_hash("admin", PASSWORD_DEFAULT); // Encrypts the password
// $adminRole = "admin";

// // 2. Create Regular User (Pass: user)
// $regUser = "user";
// $regPass = password_hash("user", PASSWORD_DEFAULT); // Encrypts the password
// $regRole = "user";

// // SQL to insert (using prepared statements for security)
// $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");

// // Insert Admin
// $stmt->bind_param("sss", $adminUser, $adminPass, $adminRole);
// if($stmt->execute()) { echo "Admin created successfully.<br>"; } 
// else { echo "Error creating Admin (might already exist).<br>"; }

// // Insert User
// $stmt->bind_param("sss", $regUser, $regPass, $regRole);
// if($stmt->execute()) { echo "User created successfully.<br>"; } 
// else { echo "Error creating User (might already exist).<br>"; }

// echo "<br><a href='dbaLogin.php'>Go to Login Page</a>";



// 1. Get all employees
$result = $conn->query("SELECT name FROM employees");

echo "<h3>Generating User Accounts...</h3>";

while ($row = $result->fetch_assoc()) {
    $name = $row['name'];
    $pass = $name; // Password is same as Name (as requested)
    $hashed_pass = password_hash($pass, PASSWORD_DEFAULT); // Encrypt it
    
    // 2. Check if user already exists
    $check = $conn->query("SELECT id FROM users WHERE username = '$name'");
    if ($check->num_rows == 0) {
        // 3. Insert into users table
        $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'user')");
        $stmt->bind_param("ss", $name, $hashed_pass);
        $stmt->execute();
        echo "Created account for: <b>$name</b> (Pass: $name)<br>";
    } else {
        echo "Account already exists for: $name<br>";
    }
}
echo "<br><a href='dbaLogin.php'>Go to Login</a>";

?>
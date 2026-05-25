<?php
require 'db.php'; // Connect to your database

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    // 1. Hash the password for security
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // 2. Prepare the SQL statement to prevent SQL injection
    $stmt = $conn->prepare("INSERT INTO users (email, password) VALUES (?, ?)");
    $stmt->bind_param("ss", $email, $password);

    // 3. Execute and check for success
    try {
        if ($stmt->execute()) {
            $message = "<p style='color:green;'>Registration successful! <a href='login.php'>Login here</a></p>";
        }
    } catch (mysqli_sql_exception $e) {
        $message = "<p style='color:red;'>Error: Email already exists.</p>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Library Registration</title>
    <style>
        h2 { color: #1c1e21; margin-bottom: 1.5rem; }
        input { width: 100%; padding: 12px; margin: 8px 0; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .reg-box { background: white; padding: 2rem; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 100%; max-width: 350px; text-align: center; }
        input { width: 100%; padding: 8px; margin: 10px 0; box-sizing: border-box; }
        .btn { width: 100%; padding: 12px; background-color: #007bff; color: white; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; margin-top: 10px; }
        .btn:hover { background-color: #0056b3; }
        .login-link { margin-top: 20px; border-top: 1px solid #eee; padding-top: 15px; font-size: 0.9rem; color: #606770; }
        .login-link a { color: #28a745; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
    <div class="reg-box">
        <h2>Join the Library</h2>
        <?php echo $message; ?>
        <form method="POST">
            <input type="email" name="email" placeholder="Enter Email" required>
            <input type="password" name="password" placeholder="Create Password" required>
            <button type="submit" class="btn">Create Account</button>
        </form>
        <div class="login-link">
            Already have an account? <a href="login.php">Login</a> 
        </div>
    </div>
</body>
</html>

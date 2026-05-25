<?php
// In a real app, you'd check if a session variable exists
$isLoggedIn = false; 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Library Management System</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 50px; }
        .hero { background: #f4f4f4; padding: 30px; border-radius: 10px; }
        .btn { background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; }
    </style>
</head>
<body>

    <h1>Welcome to the Digital Library</h1>

    <?php if (!$isLoggedIn): ?>
        <!-- WHAT THE UNLOGGED USER SEES -->
        <div class="hero">
            <h2>Discover Your Next Great Read</h2>
            <p>Please log in to browse our collection, reserve books, or check your due dates.</p>
            <br>
            <a href="login.php" class="btn">Login to Your Account</a>
            <p>Don't have an account? <a href="register.php">Sign up here</a>.</p>
        </div>
    <?php else: ?>
        <!-- WHAT THE LOGGED IN USER SEES -->
        <div class="hero">
            <h2>Welcome Back, Member!</h2>
            <p>You can now view your dashboard and borrowed books.</p>
            <a href="dashboard.php" class="btn">Go to Dashboard</a>
        </div>
    <?php endif; ?>

</body>
</html>
<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";

// --- 1. FETCH USER ROLE & DATA ---
$user_stmt = $conn->prepare("SELECT email, role, created_at FROM users WHERE id = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_data = $user_stmt->get_result()->fetch_assoc();
$is_admin = ($user_data['role'] == 'admin');

// --- 2. HANDLE USER ACTIONS ---

// Borrow Request (User)
if (isset($_POST['request_borrow'])) {
    $book_id = $_POST['book_id'];
    $stmt = $conn->prepare("INSERT INTO Loans (BookID, MemberID, LoanDate, status) VALUES (?, ?, CURDATE(), 'pending_borrow')");
    $stmt->bind_param("ii", $book_id, $user_id);
    if ($stmt->execute()) {
        $message = "<p style='color:orange; background:#fff3cd; padding:10px; border-radius:5px;'>Request sent! Admin must approve your borrow.</p>";
    }
}

// Return Request (User)
if (isset($_POST['request_return'])) {
    $loan_id = $_POST['loan_id'];
    $stmt = $conn->prepare("UPDATE Loans SET status = 'pending_return' WHERE LoanID = ? AND MemberID = ?");
    $stmt->bind_param("ii", $loan_id, $user_id);
    $stmt->execute();
    $message = "<p style='color:orange; background:#fff3cd; padding:10px; border-radius:5px;'>Return request sent! Waiting for admin to confirm receipt.</p>";
}

// --- 3. HANDLE ADMIN ACTIONS ---

if ($is_admin && isset($_POST['admin_action'])) {
    $loan_id = $_POST['loan_id'];
    $action = $_POST['action_type']; 
    $book_id = $_POST['book_id'];

    if ($action == 'approve_borrow') {
        $due_date = date('Y-m-d', strtotime('+14 days'));
        $conn->query("UPDATE Loans SET status = 'active', DueDate = '$due_date' WHERE LoanID = $loan_id");
        $conn->query("UPDATE Books SET AvailableCopies = AvailableCopies - 1 WHERE BookID = $book_id");
        $message = "<p style='color:green; background:#d4edda; padding:10px; border-radius:5px;'>Approved: Book issued to user.</p>";
    } 
    elseif ($action == 'approve_return') {
        $conn->query("UPDATE Loans SET status = 'returned' WHERE LoanID = $loan_id");
        $conn->query("UPDATE Books SET AvailableCopies = AvailableCopies + 1 WHERE BookID = $book_id");
        $message = "<p style='color:green; background:#d4edda; padding:10px; border-radius:5px;'>Approved: Book returned to stock.</p>";
    }
}

$view = $_GET['view'] ?? 'books';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Library Management System</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; margin: 0; display: flex; background: #f4f7f6; }
        .sidebar { width: 240px; height: 100vh; background: #2c3e50; color: white; padding: 20px; position: fixed; }
        .main-content { margin-left: 280px; padding: 40px; width: calc(100% - 280px); }
        .sidebar h3 { border-bottom: 1px solid #555; padding-bottom: 10px; }
        .sidebar a { color: #bdc3c7; text-decoration: none; display: block; padding: 12px; margin: 5px 0; border-radius: 4px; }
        .sidebar a:hover, .sidebar a.active { background: #3498db; color: white; }
        .card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); max-width: 600px;}
        table { width: 100%; border-collapse: collapse; background: white; margin-top: 20px; border-radius: 8px; overflow: hidden; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; }
        .btn { padding: 8px 15px; border: none; border-radius: 4px; cursor: pointer; color: white; font-weight: bold; }
        .btn-blue { background: #3498db; }
        .btn-orange { background: #f39c12; }
        .btn-green { background: #27ae60; }
        .logout { color: #e74c3c !important; margin-top: 50px !important; border: 1px solid #e74c3c; text-align: center; }
    </style>
</head>
<body>

<div class="sidebar">
    <h3>Library Pro</h3>
    <a href="?view=books" class="<?= $view=='books'?'active':'' ?>">📚 Book Catalog</a>
    <a href="?view=my_loans" class="<?= $view=='my_loans'?'active':'' ?>">📖 My Loans</a>
    <a href="?view=profile" class="<?= $view=='profile'?'active':'' ?>">👤 My Profile</a>
    
    <?php if($is_admin): ?>
        <hr style="border: 0.5px solid #444; margin: 20px 0;">
        <p style="font-size: 0.8em; color: #95a5a6; padding-left: 10px;">ADMIN TOOLS</p>
        <a href="admin.php" class="<?= $view=='panel'?'active':'' ?>">🎫 Admin Portal</a>
        <a href="?view=admin" class="<?= $view=='admin'?'active':'' ?>">🛠 Approval Queue</a>
    <?php endif; ?>
    
    <a href="logout.php" class="logout">Logout</a>
</div>

<div class="main-content">
    <?= $message ?>

    <?php if($view == 'profile'): ?>
        <h1>My Profile</h1>
        <div class="card">
            <p><strong>User ID:</strong> <?= $user_id ?></p>
            <p><strong>Email Address:</strong> <?= htmlspecialchars($user_data['email']) ?></p>
            <p><strong>Account Role:</strong> <span style="text-transform: uppercase; color: #3498db;"><?= htmlspecialchars($user_data['role']) ?></span></p>
            <p><strong>Member Since:</strong> <?= date("F j, Y", strtotime($user_data['created_at'])) ?></p>
        </div>

    <?php elseif($view == 'admin' && $is_admin): ?>
        <h1>Admin Approval Queue</h1>
        <table>
            <tr><th>User</th><th>Book Title</th><th>Request Type</th><th>Action</th></tr>
            <?php
            $approvals = $conn->query("SELECT l.*, b.Title FROM Loans l JOIN Books b ON l.BookID = b.BookID WHERE l.status IN ('pending_borrow', 'pending_return')");
            while($row = $approvals->fetch_assoc()):
            ?>
            <tr>
                <td>ID: <?= $row['MemberID'] ?></td>
                <td><?= htmlspecialchars($row['Title']) ?></td>
                <td><span style="color: #f39c12;"><?= str_replace('_', ' ', $row['status']) ?></span></td>
                <td>
                    <form method="POST">
                        <input type="hidden" name="loan_id" value="<?= $row['LoanID'] ?>">
                        <input type="hidden" name="book_id" value="<?= $row['BookID'] ?>">
                        <input type="hidden" name="action_type" value="<?= ($row['status']=='pending_borrow') ? 'approve_borrow' : 'approve_return' ?>">
                        <button type="submit" name="admin_action" class="btn btn-green">Approve</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>

    <?php elseif($view == 'my_loans'): ?>
        <h1>My Borrowed Books</h1>
        <table>
            <tr><th>Book Title</th><th>Due Date</th><th>Status</th><th>Action</th></tr>
            <?php
            $my_loans = $conn->query("SELECT l.*, b.Title FROM Loans l JOIN Books b ON l.BookID = b.BookID WHERE MemberID = $user_id AND status != 'returned'");
            if($my_loans->num_rows > 0):
                while($row = $my_loans->fetch_assoc()):
            ?>
            <tr>
                <td><strong><?= htmlspecialchars($row['Title']) ?></strong></td>
                <td><?= $row['DueDate'] ?? '<i style="color:#aaa;">Pending Approval</i>' ?></td>
                <td><span style="font-style: italic;"><?= $row['status'] ?></span></td>
                <td>
                    <?php if($row['status'] == 'active'): ?>
                        <form method="POST">
                            <input type="hidden" name="loan_id" value="<?= $row['LoanID'] ?>">
                            <button type="submit" name="request_return" class="btn btn-orange">Return Book</button>
                        </form>
                    <?php else: ?>
                        <small style="color:#999;">Waiting for admin...</small>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; else: ?>
                <tr><td colspan="4">You have no active loans.</td></tr>
            <?php endif; ?>
        </table>

    <?php else: ?>
        <h1>Library Catalog</h1>
        <table>
            <tr><th>Title</th><th>Author</th><th>Stock</th><th>Action</th></tr>
            <?php
            $books = $conn->query("SELECT * FROM Books");
            while($row = $books->fetch_assoc()):
            ?>
            <tr>
                <td><strong><?= htmlspecialchars($row['Title']) ?></strong></td>
                <td><?= htmlspecialchars($row['Author']) ?></td>
                <td><?= $row['AvailableCopies'] ?> left</td>
                <td>
                    <form method="POST">
                        <input type="hidden" name="book_id" value="<?= $row['BookID'] ?>">
                        <button type="submit" name="request_borrow" class="btn btn-blue" <?= $row['AvailableCopies'] <= 0 ? 'disabled' : '' ?>>
                            <?= $row['AvailableCopies'] <= 0 ? 'Out of Stock' : 'Request Borrow' ?>
                        </button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>
</div>

</body>
</html>

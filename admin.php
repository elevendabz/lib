<?php
session_start();
require 'db.php';

// 1. SECURITY CHECK
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$user_id = $_SESSION['user_id'];
$user_check = $conn->query("SELECT role FROM users WHERE id = $user_id")->fetch_assoc();
if ($user_check['role'] !== 'admin') { die("Access Denied."); }

// 2. HANDLE ACTIONS
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // ACTION: Respond to User Borrow/Return Requests
    if (isset($_POST['admin_action'])) {
        $loan_id = $_POST['loan_id'];
        $book_id = $_POST['book_id'];
        $action = $_POST['action_type'];

        if ($action == 'approve_borrow') {
            $due_date = date('Y-m-d', strtotime('+14 days'));
            $conn->query("UPDATE Loans SET status = 'active', DueDate = '$due_date' WHERE LoanID = $loan_id");
            $conn->query("UPDATE Books SET AvailableCopies = AvailableCopies - 1 WHERE BookID = $book_id");
        } 
        elseif ($action == 'approve_return') {
            $conn->query("UPDATE Loans SET status = 'returned' WHERE LoanID = $loan_id");
            $conn->query("UPDATE Books SET AvailableCopies = AvailableCopies + 1 WHERE BookID = $book_id");
        }
    }

    // ACTION: Add New Book
    if (isset($_POST['add_book'])) {
        $stmt = $conn->prepare("INSERT INTO Books (Title, Author, ISBN, PublishedYear, Genre, AvailableCopies) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssisi", $_POST['title'], $_POST['author'], $_POST['isbn'], $_POST['year'], $_POST['genre'], $_POST['copies']);
        $stmt->execute();
    }
    
    // ACTION: Manual Loan Creation
    if (isset($_POST['add_loan'])) {
        $b_id = $_POST['book_id'];
        $m_id = $_POST['member_id'];
        $l_date = date('Y-m-d');
        $d_date = date('Y-m-d', strtotime('+14 days'));
        $stmt = $conn->prepare("INSERT INTO Loans (BookID, MemberID, LoanDate, DueDate, status) VALUES (?, ?, ?, ?, 'active')");
        $stmt->bind_param("iiss", $b_id, $m_id, $l_date, $d_date);
        $stmt->execute();
        $conn->query("UPDATE Books SET AvailableCopies = AvailableCopies - 1 WHERE BookID = $b_id");
    }

    // ACTION: Update User Role
    if (isset($_POST['update_role'])) {
        $target_id = $_POST['user_id'];
        $new_role = $_POST['new_role'];
        $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->bind_param("si", $new_role, $target_id);
        $stmt->execute();
    }

    // ACTION: Delete User
    if (isset($_POST['delete_user'])) {
        $target_id = $_POST['user_id'];
        if ($target_id != $_SESSION['user_id']) {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $target_id);
            $stmt->execute();
        }
    }
}

// 3. GET ACTIVE VIEW
$view = isset($_GET['view']) ? $_GET['view'] : 'books';

// 4. FETCH DATA
if ($view == 'requests') {
    $data = $conn->query("SELECT l.*, b.Title, u.email FROM Loans l JOIN Books b ON l.BookID = b.BookID JOIN users u ON l.MemberID = u.id WHERE l.status IN ('pending_borrow', 'pending_return')");
} elseif ($view == 'loans') {
    $data = $conn->query("SELECT * FROM Loans");
} elseif ($view == 'users') {
    $data = $conn->query("SELECT id, email, created_at, role FROM users");
} else {
    $data = $conn->query("SELECT * FROM Books");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Portal</title>
    <style>
        body { font-family: sans-serif; background: #f4f4f4; margin: 0; display: flex; }
        .sidebar { width: 220px; background: #333; color: white; height: 100vh; padding: 20px; position: fixed; }
        .sidebar a { color: #ccc; text-decoration: none; display: block; padding: 10px; margin-bottom: 5px; border-radius: 4px; }
        .sidebar a:hover, .sidebar a.active { background: #444; color: white; }
        .main { margin-left: 260px; padding: 30px; width: calc(100% - 260px); }
        .container { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 20px; background: #f9f9f9; padding: 15px; border-radius: 5px; }
        input, select { padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .btn { background: #28a745; color: white; border: none; padding: 10px; cursor: pointer; border-radius: 4px; }
        .btn-update { background: #007bff; padding: 5px 10px; }
        .btn-delete { background: #dc3545; padding: 5px 10px; }
        .btn-approve { background: #28a745; color: white; border: none; padding: 5px 10px; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        .badge { padding: 3px 8px; border-radius: 10px; font-size: 0.8em; font-weight: bold; }
        .badge-warn { background: #fff3cd; color: #856404; }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>Admin Menu</h2>
    <a href="admin.php?view=requests" class="<?= $view == 'requests' ? 'active' : '' ?>">🔔 Approvals</a>
    <a href="admin.php?view=books" class="<?= $view == 'books' ? 'active' : '' ?>">📚 Manage Books</a>
    <a href="admin.php?view=loans" class="<?= $view == 'loans' ? 'active' : '' ?>">🤝 Loan Records</a>
    <a href="admin.php?view=users" class="<?= $view == 'users' ? 'active' : '' ?>">👥 Manage Users</a>
    <hr>
    <a href="dashboard.php">← User Dashboard</a>
    <a href="logout.php" style="color: #ff6b6b;">Logout</a>
</div>

<div class="main">
    <div class="container">
        
        <?php if ($view == 'requests'): ?>
            <h1>Pending User Requests</h1>
            <table>
                <tr><th>User Email</th><th>Book Title</th><th>Status</th><th>Action</th></tr>
                <?php while($row = $data->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['email'] ?></td>
                    <td><?= $row['Title'] ?></td>
                    <td><span class="badge badge-warn"><?= str_replace('_', ' ', $row['status']) ?></span></td>
                    <td>
                        <form method="POST">
                            <input type="hidden" name="loan_id" value="<?= $row['LoanID'] ?>">
                            <input type="hidden" name="book_id" value="<?= $row['BookID'] ?>">
                            <input type="hidden" name="action_type" value="<?= ($row['status']=='pending_borrow') ? 'approve_borrow' : 'approve_return' ?>">
                            <button type="submit" name="admin_action" class="btn btn-approve">Approve</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>

        <?php elseif ($view == 'books'): ?>
            <h1>Book Management</h1>
            <form method="POST" class="form-grid">
                <input type="text" name="title" placeholder="Title" required>
                <input type="text" name="author" placeholder="Author" required>
                <input type="text" name="isbn" placeholder="ISBN" required>
                <input type="number" name="year" placeholder="Year" required>
                <input type="text" name="genre" placeholder="Genre" required>
                <input type="number" name="copies" placeholder="Copies" required>
                <button type="submit" name="add_book" class="btn" style="grid-column: span 2;">Add New Book</button>
            </form>
            <table>
                <tr><th>ID</th><th>Title</th><th>Author</th><th>ISBN</th><th>Copies</th></tr>
                <?php while($row = $data->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['BookID'] ?></td>
                    <td><?= $row['Title'] ?></td>
                    <td><?= $row['Author'] ?></td>
                    <td><?= $row['ISBN'] ?></td>
                    <td><?= $row['AvailableCopies'] ?></td>
                </tr>
                <?php endwhile; ?>
            </table>

        <?php elseif ($view == 'loans'): ?>
            <h1>Loan Records</h1>
            <form method="POST" style="background:#f9f9f9; padding:15px; margin-bottom:20px; border-radius:5px;">
                <h3>Issue New Manual Loan</h3>
                <input type="number" name="book_id" placeholder="Book ID" required>
                <input type="number" name="member_id" placeholder="User ID" required>
                <button type="submit" name="add_loan" class="btn btn-update">Create Loan</button>
            </form>
            <table>
                <tr><th>Loan ID</th><th>Book ID</th><th>User ID</th><th>Date</th><th>Due Date</th><th>Status</th></tr>
                <?php while($row = $data->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['LoanID'] ?></td>
                    <td><?= $row['BookID'] ?></td>
                    <td><?= $row['MemberID'] ?></td>
                    <td><?= $row['LoanDate'] ?></td>
                    <td><?= $row['DueDate'] ?></td>
                    <td><?= $row['status'] ?></td>
                </tr>
                <?php endwhile; ?>
            </table>

        <?php elseif ($view == 'users'): ?>
            <h1>Registered Users</h1>
            <table>
                <tr><th>Email</th><th>Update Role</th><th>Delete</th></tr>
                <?php while($row = $data->fetch_assoc()): ?>
                <tr>
                    
                    <td><?= $row['email'] ?></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
                            <select name="new_role">
                                <option value="user" <?= $row['role'] == 'user' ? 'selected' : '' ?>>User</option>
                                <option value="admin" <?= $row['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                            </select>
                            <button type="submit" name="update_role" class="btn btn-update">Save</button>
                        </form>
                    </td>
                    <td>
                        <?php if($row['id'] != $_SESSION['user_id']): ?>
                        <form method="POST" onsubmit="return confirm('Delete user?');">
                            <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
                            <button type="submit" name="delete_user" class="btn btn-delete">Delete</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        <?php endif; ?>
    </div>
</div>
</body>
</html>

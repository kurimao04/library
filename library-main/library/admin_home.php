<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user'] != 'admin') {
    header("Location: login.php?type=admin");
    exit;
}
$username = $_SESSION['username'] ?? 'Admin';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>
    <style>
        body {
            font-family: Arial;
            background-image: url('image/admin_bg.png'); /* admin dashboard background */
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            height: 100vh;
            margin: 0;
            color: white;
        }
        .overlay {
            background-color: rgba(0,0,0,0.6);
            height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        h1 {
            font-size: 40px;
            margin-bottom: 40px;
            text-shadow: 2px 2px 5px black;
        }
        .dashboard-buttons {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .dashboard-buttons a {
            display: inline-block;
            margin: 10px;
            padding: 15px 25px;
            background-color: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 18px;
            transition: 0.3s;
            width: 250px;
            text-align: center;
        }
        .dashboard-buttons a:hover {
            background-color: #2980b9;
            transform: scale(1.05);
        }
    </style>
</head>
<body>
    <div class="overlay">
        <h1>👋 Welcome, <?php echo htmlspecialchars($username); ?>!</h1>

        <div class="dashboard-buttons">
            <a href="manage_books.php">📚 Manage Books</a>
            <a href="admin_borrow_requests.php">📬 Borrow Requests</a>
            <a href="logout.php">🚪 Logout</a>
        </div>
    </div>
</body>
</html>

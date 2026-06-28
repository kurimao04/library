<?php
session_start();

$type = $_GET['type'] ?? 'student';
$message = '';

if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Admin login
    if ($type == 'admin' && $username == 'admin' && $password == 'admin123') {
        $_SESSION['user'] = 'admin';
        $_SESSION['username'] = $username;  // optional for admin
        header("Location: admin_home.php");
        exit;
    } 
    // Student login
    elseif ($type == 'student') {
        $found = false;
        if (file_exists("students.txt")) {
            $file = fopen("students.txt", "r");
            while (($line = fgets($file)) !== false) {
                list($storedUser, $storedPass) = explode(":", trim($line));
                if ($storedUser == $username && $storedPass == $password) {
                    $found = true;
                    break;
                }
            }
            fclose($file);
        }

        if ($found) {
            $_SESSION['user'] = 'student';
            $_SESSION['username'] = $username;  // ✅ Important: set username session
            header("Location: student_home.php");
            exit;
        } else {
            $message = "❌ Invalid student account!";
        }
    }
}

// Select background image
$bgImage = ($type == 'admin') ? 'image/admin_bg.png' : 'image/admin_bg.png';
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo ucfirst($type); ?> Login</title>
    <style>
        body {
            font-family: Arial;
            text-align: center;
            background-image: url('<?php echo $bgImage; ?>');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            height: 100vh;
            margin: 0;
            color: white;
        }
        .overlay {
            background-color: rgba(0, 0, 0, 0.6);
            height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        form {
            background-color: rgba(255, 255, 255, 0.15);
            padding: 30px;
            border-radius: 10px;
            backdrop-filter: blur(8px);
        }
        input {
            padding: 10px;
            margin: 8px;
            width: 250px;
            border: none;
            border-radius: 5px;
        }
        input[type="text"], input[type="password"] {
            background-color: rgba(255, 255, 255, 0.9);
            color: #000;
        }
        button {
            padding: 10px 20px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: 0.3s;
        }
        button:hover {
            background-color: #45a049;
            transform: scale(1.05);
        }
        .msg {
            color: #ff8080;
            margin-top: 10px;
            font-weight: bold;
        }
        a {
            text-decoration: none;
            color: #fff;
            margin-top: 20px;
            display: inline-block;
        }
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="overlay">
        <h1><?php echo ucfirst($type); ?> Login</h1>

        <form method="post">
            <input type="text" name="username" placeholder="Enter Username" required><br>
            <input type="password" name="password" placeholder="Enter Password" required><br>
            <button name="login">Login</button>
        </form>

        <p class="msg"><?php echo $message; ?></p>
        <a href="index.html">⬅ Back to Home</a>
        <a href="register.php">Create Student Account</a>
    </div>
</body>
</html>

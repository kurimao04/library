<?php
$message = "";

if (isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if ($username == "" || $password == "") {
        $message = "⚠️ Please fill in all fields!";
    } else {
        $file = fopen("students.txt", "a+");
        $exists = false;

        // Check if username already exists
        while (($line = fgets($file)) !== false) {
            list($existingUser,) = explode(":", trim($line));
            if ($existingUser == $username) {
                $exists = true;
                break;
            }
        }

        if ($exists) {
            $message = "❌ Username already exists. Try another.";
        } else {
            fwrite($file, "$username:$password\n");
            $message = "✅ Account created successfully! You can now log in.";
        }

        fclose($file);
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Student Registration</title>
    <style>
        body {
            font-family: Arial;
            text-align: center;
            background-image: url('image/admin_bg.png'); /* background image */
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
            margin: 8px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            background-color: #4CAF50;
            color: white;
            transition: 0.3s;
        }
        button:hover {
            background-color: #45a049;
            transform: scale(1.05);
        }
        .msg {
            color: #ffcccc;
            margin-top: 10px;
            font-weight: bold;
        }
        .buttons {
            margin-top: 20px;
        }
        .buttons a {
            text-decoration: none;
            color: white;
            padding: 10px 20px;
            background-color: #3498db;
            border-radius: 5px;
            transition: 0.3s;
            margin: 5px;
            display: inline-block;
        }
        .buttons a:hover {
            background-color: #2980b9;
            transform: scale(1.05);
        }
    </style>
</head>
<body>
    <div class="overlay">
        <h1>🎓 Student Registration</h1>

        <form method="post">
            <input type="text" name="username" placeholder="Enter Username" required><br>
            <input type="password" name="password" placeholder="Enter Password" required><br>
            <button name="register">Create Account</button>
        </form>

        <p class="msg"><?php echo $message; ?></p>

        <div class="buttons">
            <a href="login.php?type=student">🔑 Back to Login</a>
        </div>
    </div>
</body>
</html>

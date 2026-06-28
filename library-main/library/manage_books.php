<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user'] != 'admin') {
    header("Location: login.php?type=admin");
    exit;
}

$file = "books.txt";
$message = "";

// Load & clean books
$books = [];
if (file_exists($file)) {
    $raw = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($raw as $line) {
        $line = trim($line);
        if ($line === '') continue;
        $parts = explode("|", $line);
        // Expect at least 7 parts: BookNo|Title|Author|Year|Genre|DateAdded|Copies
        if (count($parts) >= 7) {
            $books[] = $line;
        }
    }
    // rewrite cleaned (keep consistent)
    file_put_contents($file, implode("\n", $books) . (count($books) ? "\n" : ""));
}

// compute next BookNo
$maxBookNo = 0;
foreach ($books as $b) {
    $p = explode("|", $b);
    $no = intval($p[0] ?? 0);
    if ($no > $maxBookNo) $maxBookNo = $no;
}

// Add book (admin inputs copies)
if (isset($_POST['add'])) {
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $year = trim($_POST['year'] ?? '');
    $genre = trim($_POST['genre'] ?? '');
    $copies = trim($_POST['copies'] ?? '');

    if ($title && $author && $year && $genre && is_numeric($copies) && intval($copies) >= 0) {
        $bookNo = $maxBookNo + 1;
        $dateAdded = date("Y-m-d");
        $line = implode("|", [$bookNo, $title, $author, $year, $genre, $dateAdded, intval($copies)]);
        file_put_contents($file, $line . "\n", FILE_APPEND);
        $message = "✅ Book added (No. $bookNo).";
        $books[] = $line;
        $maxBookNo = $bookNo;
    } else {
        $message = "⚠️ Please fill in all fields with valid values.";
    }
}

// Remove book by BookNo
if (isset($_POST['remove'])) {
    $bookNoToRemove = trim($_POST['book_no'] ?? '');
    if ($bookNoToRemove !== '') {
        $updated = [];
        $found = false;
        foreach ($books as $b) {
            $p = explode("|", $b);
            if (strval($p[0]) !== strval($bookNoToRemove)) {
                $updated[] = $b;
            } else {
                $found = true;
            }
        }
        file_put_contents($file, implode("\n", $updated) . (count($updated) ? "\n" : ""));
        $books = $updated;
        $message = $found ? "🗑️ Book No. $bookNoToRemove removed." : "⚠️ Book No. $bookNoToRemove not found.";
    } else {
        $message = "⚠️ Enter a Book Number to remove.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Books</title>
    <style>
        body { font-family: Arial, sans-serif; background-image: url('image/admin_bg.png'); background-size: cover; color: white; margin:0; min-height:100vh; }
        .overlay { background: rgba(0,0,0,0.7); min-height:100vh; padding:40px 20px; display:flex; flex-direction:column; align-items:center; }
        h1 { font-size:36px; text-shadow:2px 2px 5px black; margin-bottom:20px; }
        form.card { background: rgba(255,255,255,0.12); padding:20px; border-radius:10px; backdrop-filter: blur(6px); display:flex; flex-direction:column; align-items:center; width:520px; margin-bottom:12px;}
        input, select { padding:10px; margin:8px 0; width:80%; border-radius:6px; border:none; }
        button { padding:10px 20px; margin:8px; border-radius:6px; border:none; cursor:pointer; }
        button.add { background:#4CAF50; color:white; }
        button.remove { background:#e74c3c; color:white; }
        .msg { color:#ffdede; margin:10px 0; font-weight:bold; }
        .book-list { background: rgba(0,0,0,0.5); padding:15px; border-radius:10px; width:760px; max-height:420px; overflow:auto; margin-top:12px; }
        .book-item { padding:6px 0; border-bottom:1px solid rgba(255,255,255,0.08); }
        .small-form { display:flex; gap:8px; align-items:center; justify-content:center; margin-top:8px; }
        a.back { margin-top:16px; padding:10px 18px; background:#3498db; color:#fff; text-decoration:none; border-radius:6px; }
    </style>
</head>
<body>
    <div class="overlay">
        <h1>📚 Manage Books</h1>

        <!-- Add book -->
        <form method="post" class="card">
            <input type="text" name="title" placeholder="Book Title" required>
            <input type="text" name="author" placeholder="Author" required>
            <input type="number" name="year" placeholder="Year" required>
            <select name="genre" required>
                <option value="">-- Select Genre --</option>
                <option>Fiction</option><option>Non-Fiction</option><option>Mystery</option>
                <option>Science Fiction</option><option>Fantasy</option><option>Biography</option>
                <option>History</option><option>Romance</option><option>Children</option>
            </select>
            <input type="number" name="copies" placeholder="Available Copies" min="0" required>
            <button type="submit" name="add" class="add">Add Book</button>
        </form>

        <!-- Remove book -->
        <form method="post" class="small-form" style="width:520px;">
            <input type="number" name="book_no" placeholder="Book Number to Remove" required>
            <button type="submit" name="remove" class="remove">Remove Book</button>
        </form>

        <p class="msg"><?php echo htmlspecialchars($message); ?></p>

        <div class="book-list">
            <h3>📖 Current Books</h3>
            <?php if (count($books)): ?>
                <?php foreach ($books as $b):
                    $p = explode("|", $b);
                    $no = $p[0] ?? '';
                    $title = $p[1] ?? '';
                    $author = $p[2] ?? '';
                    $year = $p[3] ?? '';
                    $genre = $p[4] ?? '';
                    $date = $p[5] ?? '';
                    $copies = $p[6] ?? '';
                ?>
                <div class="book-item">
                    • <b>No.:</b> <?php echo $no ?> |
                    <b>Title:</b> <?php echo htmlspecialchars($title) ?> |
                    <b>Author:</b> <?php echo htmlspecialchars($author) ?> |
                    <b>Year:</b> <?php echo htmlspecialchars($year) ?> |
                    <b>Genre:</b> <?php echo htmlspecialchars($genre) ?> |
                    <b>Date:</b> <?php echo htmlspecialchars($date) ?> |
                    <b>Copies:</b> <?php echo htmlspecialchars($copies) ?>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No books available.</p>
            <?php endif; ?>
        </div>

        <a class="back" href="admin_home.php">⬅ Back to Dashboard</a>
    </div>
</body>
</html>

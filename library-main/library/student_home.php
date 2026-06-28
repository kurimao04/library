<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user'] != 'student') {
    header("Location: login.php?type=student");
    exit;
}

$booksFile = "books.txt";
$borrowFile = "borrow_requests.txt";
$message = "";

// Load & clean books (as arrays of parts)
$books = [];
if (file_exists($booksFile)) {
    $raw = file($booksFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($raw as $line) {
        $line = trim($line);
        if ($line === '') continue;
        $parts = explode("|", $line);
        // Expect BookNo|Title|Author|Year|Genre|DateAdded|Copies
        if (count($parts) >= 7) $books[] = $parts;
    }
}

// Handle borrow request (store Student|BookNo|BookTitle|RequestDate|Pending)
if (isset($_POST['borrow'])) {
    $bookNo = trim($_POST['book'] ?? '');
    $studentName = $_SESSION['username'] ?? 'Unknown';
    if ($bookNo !== '') {
        // find book by number and ensure copies > 0
        $bookTitle = '';
        $copies = 0;
        foreach ($books as $b) {
            if (strval($b[0]) === strval($bookNo)) {
                $bookTitle = $b[1];
                $copies = intval($b[6] ?? 0);
                break;
            }
        }
        if ($bookTitle === '') {
            $message = "⚠️ Book not found.";
        } elseif ($copies <= 0) {
            $message = "⚠️ No copies available for this book.";
        } else {
            $reqDate = date("Y-m-d");
            $line = implode("|", [$studentName, $bookNo, $bookTitle, $reqDate, 'Pending']);
            file_put_contents($borrowFile, $line . "\n", FILE_APPEND);
            $message = "✅ Borrow request sent for '$bookTitle'.";
        }
    } else {
        $message = "⚠️ Please select a book.";
    }
}

// Student's requests
$studentRequests = [];
if (file_exists($borrowFile)) {
    $rawReq = file($borrowFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($rawReq as $r) {
        $p = explode("|", $r);
        if (($p[0] ?? '') === ($_SESSION['username'] ?? '')) {
            $studentRequests[] = ['bookNo'=>$p[1] ?? '', 'book'=>$p[2] ?? '', 'date'=>$p[3] ?? '', 'status'=>$p[4] ?? 'Pending'];
        }
    }
}

// Genre filter
$genreFilter = $_GET['genre_filter'] ?? '';
$filteredBooks = [];
foreach ($books as $b) {
    $bookGenre = $b[4] ?? '';
    if ($genreFilter === '' || strcasecmp($bookGenre, $genreFilter) === 0) {
        $filteredBooks[] = $b;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Student Dashboard</title>
    <style>
        body { font-family: Arial, sans-serif; background-image:url('image/admin_bg.png'); background-size:cover; color:white; margin:0; min-height:100vh; }
        .overlay { background:rgba(0,0,0,0.6); padding:30px; min-height:100vh; }
        h1 { text-align:center; font-size:36px; text-shadow:2px 2px 5px black; margin-bottom:20px; }
        .container { display:flex; gap:20px; justify-content:center; flex-wrap:wrap; }
        .panel { background:rgba(0,0,0,0.5); padding:18px; border-radius:10px; width:46%; min-width:300px; }
        .panel h3 { margin-top:0; }
        .book-list, .borrow-status { max-height:420px; overflow:auto; }
        .book-item { padding:6px 0; border-bottom:1px solid rgba(255,255,255,0.08); }
        select, button, input { padding:10px; width:100%; margin-top:8px; border-radius:6px; border:none; }
        button { background:#4CAF50; color:#fff; cursor:pointer; }
        .msg { text-align:center; color:#ffdede; margin:10px 0; }
        .status { padding:6px 0; border-bottom:1px solid rgba(255,255,255,0.08); }
    </style>
</head>
<body>
    <div class="overlay">
        <h1>🎓 Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Student'); ?>!</h1>

        <div class="container">
            <!-- Left: Filter + Books -->
            <div class="panel">
                <h3>🔍 Filter</h3>
                <form method="get">
                    <select name="genre_filter">
                        <option value="">-- All Genres --</option>
                        <?php
                        $genres = ["Fiction","Non-Fiction","Mystery","Science Fiction","Fantasy","Biography","History","Romance","Children"];
                        foreach ($genres as $g) {
                            $sel = ($genreFilter === $g) ? 'selected' : '';
                            echo "<option value=\"{$g}\" {$sel}>{$g}</option>";
                        }
                        ?>
                    </select>
                    <button type="submit">Search</button>
                </form>

                <h3 style="margin-top:18px;">📖 Available Books</h3>
                <div class="book-list">
                    <?php if (count($filteredBooks)):
                        foreach ($filteredBooks as $b):
                            $no = $b[0]; $title = $b[1]; $author = $b[2]; $year = $b[3]; $genre = $b[4]; $date = $b[5]; $copies = intval($b[6] ?? 0);
                            if ($copies <= 0) continue; // skip unavailable
                    ?>
                        <div class="book-item">
                            <b>No.<?php echo $no?></b> • <b><?php echo htmlspecialchars($title)?></b>
                            <div style="font-size:0.9em; color:#ddd;">
                                Author: <?php echo htmlspecialchars($author)?> |
                                Year: <?php echo htmlspecialchars($year)?> |
                                Genre: <?php echo htmlspecialchars($genre)?> |
                                Copies: <?php echo $copies?> |
                                Date: <?php echo htmlspecialchars($date)?>
                            </div>
                        </div>
                    <?php endforeach; else: ?>
                        <p>No books found.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right: Borrow form + Status -->
            <div class="panel">
                <h3>📬 Borrow Request</h3>
                <form method="post">
                    <select name="book" required>
                        <option value="">-- Select a book --</option>
                        <?php foreach ($filteredBooks as $b):
                            $no = $b[0]; $title = $b[1]; $copies = intval($b[6] ?? 0); $genre = $b[4] ?? ''; $date = $b[5] ?? '';
                            if ($copies <= 0) continue;
                            $label = "{$no} - {$title} ({$copies})";
                            echo "<option value=\"{$no}\">" . htmlspecialchars($label) . "</option>";
                        endforeach; ?>
                    </select>
                    <button type="submit" name="borrow">Request to Borrow</button>
                </form>
                <p class="msg"><?php echo htmlspecialchars($message); ?></p>

                <h3 style="margin-top:18px;">📑 Borrow Status</h3>
                <div class="borrow-status">
                    <?php if (count($studentRequests)): foreach ($studentRequests as $s): ?>
                        <div class="status">
                            <b><?php echo htmlspecialchars($s['book'])?></b> — <b>Status:</b> <?php echo htmlspecialchars($s['status'])?> (Requested: <?php echo htmlspecialchars($s['date'])?>)
                        </div>
                    <?php endforeach; else: ?>
                        <p>No borrow requests yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div style="text-align:center; margin-top:18px;">
            <a href="logout.php" style="padding:10px 18px; background:#3498db; color:white; text-decoration:none; border-radius:6px;">🚪 Logout</a>
        </div>
    </div>
</body>
</html>

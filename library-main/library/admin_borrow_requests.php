<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user'] != 'admin') {
    header("Location: login.php?type=admin");
    exit;
}

$borrowFile = "borrow_requests.txt";
$booksFile = "books.txt";
$message = "";

// Load requests
$requests = file_exists($borrowFile) ? file($borrowFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];

// Load books
$books = file_exists($booksFile) ? file($booksFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];

// Helper: save books array back
function save_books($booksArr, $booksFile) {
    file_put_contents($booksFile, implode("\n", $booksArr) . (count($booksArr) ? "\n" : ""));
}

// Approve or Reject actions (GET used for simplicity)
if (isset($_GET['action']) && isset($_GET['index'])) {
    $index = intval($_GET['index']);
    $action = $_GET['action']; // approve or reject

    if (isset($requests[$index])) {
        // Request format: Student|BookNo|BookTitle|RequestDate|Status
        $parts = explode("|", $requests[$index]);
        $student = $parts[0] ?? '';
        $bookNo = $parts[1] ?? '';
        $bookTitle = $parts[2] ?? '';
        $newStatus = ($action === 'approve') ? 'Approved' : 'Rejected';

        // update status position (index 4)
        if (count($parts) >= 5) {
            $parts[4] = $newStatus;
        } else {
            // normalize to 5 fields: Student|BookNo|BookTitle|RequestDate|Status
            $requestDate = $parts[3] ?? date("Y-m-d");
            $parts = [$student, $bookNo, $bookTitle, $requestDate, $newStatus];
        }
        $requests[$index] = implode("|", $parts);
        // Save requests
        file_put_contents($borrowFile, implode("\n", $requests) . (count($requests) ? "\n" : ""));

        // If approved, decrement copies for bookNo
        if ($action === 'approve') {
            $updatedBooks = [];
            $found = false;
            foreach ($books as $b) {
                $bp = explode("|", $b);
                $bNo = $bp[0] ?? '';
                if (strval($bNo) === strval($bookNo)) {
                    $found = true;
                    $copies = intval($bp[6] ?? 0);
                    $copies--;
                    if ($copies > 0) {
                        $bp[6] = $copies;
                        $updatedBooks[] = implode("|", $bp);
                    } else {
                        // copies reached 0 -> remove book (do not include)
                        // You could also keep with copies=0 if preferred
                    }
                } else {
                    $updatedBooks[] = $b;
                }
            }
            if ($found) {
                save_books($updatedBooks, $booksFile);
                $books = $updatedBooks;
            }
        }

        $message = "✅ Request #".($index+1)." marked as $newStatus.";
        // reload requests
        $requests = file_exists($borrowFile) ? file($borrowFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Borrow Requests</title>
    <style>
        body { font-family: Arial, sans-serif; background-image:url('image/admin_bg.png'); background-size:cover; color:white; margin:0; min-height:100vh; }
        .overlay { background:rgba(0,0,0,0.7); padding:20px; min-height:100vh; }
        h1 { text-align:center; text-shadow:2px 2px 5px black; }
        table { width:90%; margin:12px auto; border-collapse:collapse; background:rgba(0,0,0,0.6); }
        th, td { border:1px solid rgba(255,255,255,0.08); padding:10px; text-align:center; }
        a.btn { padding:6px 10px; color:#fff; border-radius:6px; text-decoration:none; margin:2px; }
        a.approve { background:#4CAF50; } a.reject { background:#e74c3c; }
        a.back { display:block; width:200px; margin:14px auto; text-align:center; padding:10px; background:#3498db; color:#fff; border-radius:6px; text-decoration:none; }
        .msg { text-align:center; color:#ffdede; font-weight:bold; margin:8px 0; }
    </style>
</head>
<body>
    <div class="overlay">
        <h1>📬 Borrow Requests</h1>
        <p class="msg"><?php echo htmlspecialchars($message); ?></p>

        <?php if (count($requests)): ?>
            <table>
                <tr><th>#</th><th>Student</th><th>BookNo</th><th>Book</th><th>Requested On</th><th>Status</th><th>Actions</th></tr>
                <?php foreach ($requests as $i => $r):
                    $p = explode("|", $r);
                    $student = $p[0] ?? '';
                    $bookNo = $p[1] ?? '';
                    $bookTitle = $p[2] ?? '';
                    $reqDate = $p[3] ?? '';
                    $status = $p[4] ?? 'Pending';
                ?>
                <tr>
                    <td><?php echo $i+1 ?></td>
                    <td><?php echo htmlspecialchars($student) ?></td>
                    <td><?php echo htmlspecialchars($bookNo) ?></td>
                    <td><?php echo htmlspecialchars($bookTitle) ?></td>
                    <td><?php echo htmlspecialchars($reqDate) ?></td>
                    <td><?php echo htmlspecialchars($status) ?></td>
                    <td>
                        <?php if ($status === 'Pending'): ?>
                            <a class="btn approve" href="?action=approve&index=<?php echo $i ?>">Approve</a>
                            <a class="btn reject" href="?action=reject&index=<?php echo $i ?>">Reject</a>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        <?php else: ?>
            <p style="text-align:center;">No borrow requests yet.</p>
        <?php endif; ?>

        <a class="back" href="admin_home.php">⬅ Back to Dashboard</a>
    </div>
</body>
</html>

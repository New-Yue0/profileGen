<?php
// ============================================================
//  profiles.php  –  List All Profiles
// ============================================================

require_once 'db.php';

// ---- Delete handler ----------------------------------------
if (isset($_GET['delete']) && filter_input(INPUT_GET, 'delete', FILTER_VALIDATE_INT)) {
    $deleteId = (int) $_GET['delete'];
    try {
        $pdo  = getDBConnection();
        $stmt = $pdo->prepare("DELETE FROM profiles WHERE id = :id");
        $stmt->execute([':id' => $deleteId]);
    } catch (PDOException $e) {
        error_log('Delete error: ' . $e->getMessage());
    }
    header('Location: profiles.php?deleted=1');
    exit;
}

// ---- Fetch all profiles ------------------------------------
$profiles = [];
$dbError  = false;

try {
    $pdo      = getDBConnection();
    $stmt     = $pdo->query("SELECT * FROM profiles.userprof ORDER BY created_at DESC");
    $profiles = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Fetch all error: ' . $e->getMessage());
    $dbError = true;
}

// ---- Background media path ---------------------------------
$bgMediaPath = ''; // e.g. 'assets/bg.jpg' or 'assets/bg.mp4'
$bgIsVideo   = !empty($bgMediaPath) && in_array(
    strtolower(pathinfo($bgMediaPath, PATHINFO_EXTENSION)),
    ['mp4', 'webm', 'ogg']
);

$activePage = 'profiles';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Profiles – <?= APP_NAME ?></title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <!-- ===== Background Media ===== -->
    <?php if (!empty($bgMediaPath)): ?>
        <?php if ($bgIsVideo): ?>
            <video id="bg-media" autoplay muted loop playsinline>
                <source src="<?= htmlspecialchars($bgMediaPath) ?>"
                    type="video/<?= strtolower(pathinfo($bgMediaPath, PATHINFO_EXTENSION)) ?>">
            </video>
        <?php else: ?>
            <img id="bg-media" src="<?= htmlspecialchars($bgMediaPath) ?>" alt="">
        <?php endif; ?>
    <?php endif; ?>

    <div class="page-wrapper">

        <!-- ===== Header ===== -->
        <header class="page-header">
            <h1>🎓 <?= APP_NAME ?></h1>
            <p>All registered student profiles</p>
        </header>

        <!-- ===== Navigation ===== -->
        <nav class="nav-bar" aria-label="Main navigation">
            <a href="index.php" class="nav-link">➕ Create Profile</a>
            <a href="profiles.php" class="nav-link active">📋 All Profiles</a>
        </nav>

        <!-- ===== Profiles List ===== -->
        <main class="glass-card profiles-table-wrapper" role="main"
            style="max-width:900px; padding: 36px 32px;">

            <h2 class="card-title">
                <span class="icon">📋</span>
                Student Profiles
                <span class="badge" style="margin-left:8px;"><?= count($profiles) ?></span>
            </h2>

            <!-- Flash messages -->
            <?php if (isset($_GET['deleted'])): ?>
                <div class="alert alert-success" role="alert">✅ Profile deleted successfully.</div>
            <?php endif; ?>
            <?php if (isset($_GET['error']) && $_GET['error'] === 'not_found'): ?>
                <div class="alert alert-error" role="alert">⚠️ Profile not found.</div>
            <?php endif; ?>
            <?php if ($dbError): ?>
                <div class="alert alert-error" role="alert">
                    ⚠️ Could not load profiles. Please check your database connection.
                </div>
            <?php endif; ?>

            <?php if (empty($profiles) && !$dbError): ?>
                <p class="text-center" style="padding: 32px 0; color: rgba(255,255,255,0.6);">
                    No profiles yet. <a href="index.php" style="color:#90caf9;">Create the first one →</a>
                </p>
            <?php else: ?>
                <div style="overflow-x:auto;">
                    <table class="profiles-table" aria-label="Student profiles list">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Full Name</th>
                                <th>Age</th>
                                <th>Course</th>
                                <th>Language</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($profiles as $p): ?>
                                <tr>
                                    <td><?= (int) $p['id'] ?></td>
                                    <td><?= htmlspecialchars($p['full_name']) ?></td>
                                    <td><?= (int) $p['age'] ?></td>
                                    <td><?= htmlspecialchars($p['course']) ?></td>
                                    <td><span class="badge"><?= htmlspecialchars($p['fav_language']) ?></span></td>
                                    <td><?= date('M d, Y', strtotime($p['created_at'])) ?></td>
                                    <td>
                                        <a href="profile.php?id=<?= (int) $p['id'] ?>"
                                            style="color:#90caf9; text-decoration:none; margin-right:10px;"
                                            title="View profile">👁 View</a>
                                        <a href="profiles.php?delete=<?= (int) $p['id'] ?>"
                                            style="color:#ff8a80; text-decoration:none;"
                                            title="Delete profile"
                                            onclick="return confirm('Delete this profile? This cannot be undone.');">
                                            🗑 Delete
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

        </main>

        <footer class="page-footer">
            <p><?= APP_NAME ?> &copy; <?= date('Y') ?> &nbsp;|&nbsp; Powered by PHP &amp; PostgreSQL</p>
        </footer>

    </div><!-- /.page-wrapper -->

</body>

</html>
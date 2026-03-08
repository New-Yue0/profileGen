<?php
require_once 'db.php';

// Validate the ID parameter
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: profiles.php');
    exit;
}

// Fetch profile from database
try {
    $pdo  = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM profiles WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $profile = $stmt->fetch();
} catch (PDOException $e) {
    error_log('Fetch error: ' . $e->getMessage());
    $profile = null;
}

if (!$profile) {
    header('Location: profiles.php?error=not_found');
    exit;
}

// ---- Background media path ---------------------------------
$bgMediaPath = ''; // e.g. 'assets/bg.jpg' or 'assets/bg.mp4'
$bgIsVideo   = !empty($bgMediaPath) && in_array(
    strtolower(pathinfo($bgMediaPath, PATHINFO_EXTENSION)),
    ['mp4', 'webm', 'ogg']
);

// Helper: get initials
function getInitials(string $name): string
{
    $words    = explode(' ', trim($name));
    $initials = '';
    foreach (array_slice($words, 0, 2) as $word) {
        $initials .= mb_strtoupper(mb_substr($word, 0, 1));
    }
    return $initials ?: '?';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($profile['full_name']) ?> – <?= APP_NAME ?></title>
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
            <p>Student Profile</p>
        </header>

        <!-- ===== Navigation ===== -->
        <nav class="nav-bar" aria-label="Main navigation">
            <a href="index.php" class="nav-link">➕ Create Profile</a>
            <a href="profiles.php" class="nav-link">📋 All Profiles</a>
        </nav>

        <!-- ===== Profile Card ===== -->
        <main class="glass-card profile-card" role="main">

            <!-- Avatar -->
            <?php if (!empty($profile['profile_photo']) && file_exists($profile['profile_photo'])): ?>
                <img
                    src="<?= htmlspecialchars($profile['profile_photo']) ?>"
                    alt="Profile photo of <?= htmlspecialchars($profile['full_name']) ?>"
                    class="profile-avatar">
            <?php else: ?>
                <div class="profile-avatar-placeholder" role="img"
                    aria-label="Avatar for <?= htmlspecialchars($profile['full_name']) ?>">
                    <?= getInitials($profile['full_name']) ?>
                </div>
            <?php endif; ?>

            <!-- Name & Course -->
            <h2 class="profile-name"><?= htmlspecialchars($profile['full_name']) ?></h2>
            <p class="profile-course"><?= htmlspecialchars($profile['course']) ?></p>

            <hr class="profile-divider">

            <!-- Detail Grid -->
            <div class="profile-details">
                <div class="detail-item">
                    <div class="detail-label">🎂 Age</div>
                    <div class="detail-value"><?= (int) $profile['age'] ?> years old</div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">💻 Favorite Language</div>
                    <div class="detail-value">
                        <span class="badge"><?= htmlspecialchars($profile['fav_language']) ?></span>
                    </div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">📅 Profile Created</div>
                    <div class="detail-value">
                        <?= date('F j, Y', strtotime($profile['created_at'])) ?>
                    </div>
                </div>
                <div class="detail-item">
                    <div class="detail-label">🆔 Profile ID</div>
                    <div class="detail-value">#<?= (int) $profile['id'] ?></div>
                </div>
            </div>

            <!-- Bio -->
            <div class="bio-section">
                <div class="detail-label">📝 Short Bio</div>
                <p><?= nl2br(htmlspecialchars($profile['short_bio'])) ?></p>
            </div>

            <!-- Actions -->
            <div class="profile-actions">
                <a href="profiles.php" class="btn-secondary">← Back to All Profiles</a>
                <a href="index.php" class="btn-secondary">➕ Create New Profile</a>
            </div>

        </main>

        <footer class="page-footer">
            <p><?= APP_NAME ?> &copy; <?= date('Y') ?> &nbsp;|&nbsp; Powered by PHP &amp; PostgreSQL</p>
        </footer>

    </div><!-- /.page-wrapper -->

</body>

</html>
<?php
// ============================================================
//  index.php  –  Profile Creation Form
// ============================================================

require_once 'db.php';

// ---- Handle POST submission --------------------------------
$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Sanitize & validate inputs
    $fullName  = trim(htmlspecialchars($_POST['full_name']   ?? '', ENT_QUOTES, 'UTF-8'));
    $age       = filter_input(
        INPUT_POST,
        'age',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 120]]
    );
    $course    = trim(htmlspecialchars($_POST['course']      ?? '', ENT_QUOTES, 'UTF-8'));
    $favLang   = trim(htmlspecialchars($_POST['fav_language'] ?? '', ENT_QUOTES, 'UTF-8'));
    $shortBio  = trim(htmlspecialchars($_POST['short_bio']   ?? '', ENT_QUOTES, 'UTF-8'));

    if (empty($fullName))   $errors[] = 'Full name is required.';
    if (!$age)              $errors[] = 'Please enter a valid age (1–120).';
    if (empty($course))     $errors[] = 'Course / program is required.';
    if (empty($favLang))    $errors[] = 'Favorite programming language is required.';
    if (strlen($shortBio) < 20)  $errors[] = 'Short bio must be at least 20 characters.';
    if (strlen($shortBio) > 500) $errors[] = 'Short bio must not exceed 500 characters.';

    // 2. Save to database if valid
    if (empty($errors)) {
        try {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("
                INSERT INTO profiles.userprof (full_name, age, course, fav_language, short_bio)
                VALUES (:full_name, :age, :course, :fav_language, :short_bio)
                RETURNING id
            ");
            $stmt->execute([
                ':full_name'    => $fullName,
                ':age'          => $age,
                ':course'       => $course,
                ':fav_language' => $favLang,
                ':short_bio'    => $shortBio,
            ]);

            $newId   = $stmt->fetchColumn();
            $success = "Profile created successfully! <a href=\"profile.php?id={$newId}\">View Profile →</a>";

            // Clear fields after success
            $fullName = $age = $course = $favLang = $shortBio = '';
        } catch (PDOException $e) {
            error_log('Insert error: ' . $e->getMessage());
            $errors[] = 'A database error occurred. Please try again later.';
        }
    }
}

// ---- Background media path ---------------------------------
// Change this path to any image (.jpg/.png/.gif) or video (.mp4/.webm).
// Leave empty ('') to use the pure CSS gradient fallback.
$bgMediaPath = ''; // e.g. 'assets/bg.jpg' or 'assets/bg.mp4' or 'assets/bg.gif'
$bgIsVideo   = !empty($bgMediaPath) && in_array(
    strtolower(pathinfo($bgMediaPath, PATHINFO_EXTENSION)),
    ['mp4', 'webm', 'ogg']
);

// Determine current page
$activePage = 'index';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Profile – <?= APP_NAME ?></title>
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
            <p>Fill in the form below to generate your student profile</p>
        </header>

        <!-- ===== Navigation ===== -->
        <nav class="nav-bar" aria-label="Main navigation">
            <a href="index.php" class="nav-link <?= $activePage === 'index'    ? 'active' : '' ?>">➕ Create Profile</a>
            <a href="profiles.php" class="nav-link <?= $activePage === 'profiles' ? 'active' : '' ?>">📋 All Profiles</a>
        </nav>

        <!-- ===== Form Card ===== -->
        <main class="glass-card" role="main">

            <h2 class="card-title">
                <span class="icon">👤</span> New Profile
            </h2>

            <!-- Flash messages -->
            <?php if (!empty($success)): ?>
                <div class="alert alert-success" role="alert">✅ <?= $success ?></div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error" role="alert">
                    <strong>⚠️ Please fix the following:</strong>
                    <ul style="margin-top:8px;padding-left:18px;">
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Profile Form -->
            <form id="profile-form" method="POST" action="index.php">

                <!-- Full Name + Age -->
                <div class="form-row">
                    <div class="form-group">
                        <label for="full_name">Full Name <span class="required">*</span></label>
                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            class="form-control"
                            placeholder="e.g. Juan Dela Cruz"
                            value="<?= htmlspecialchars($fullName ?? '') ?>"
                            maxlength="150"
                            required
                            autocomplete="name">
                    </div>
                    <div class="form-group">
                        <label for="age">Age <span class="required">*</span></label>
                        <input
                            type="number"
                            id="age"
                            name="age"
                            class="form-control"
                            placeholder="e.g. 21"
                            value="<?= htmlspecialchars($age ?? '') ?>"
                            min="1"
                            max="120"
                            required>
                    </div>
                </div>

                <!-- Course -->
                <div class="form-group">
                    <label for="course">Course / Program <span class="required">*</span></label>
                    <input
                        type="text"
                        id="course"
                        name="course"
                        class="form-control"
                        placeholder="e.g. BS Computer Science"
                        value="<?= htmlspecialchars($course ?? '') ?>"
                        maxlength="200"
                        required>
                </div>

                <!-- Favorite Programming Language -->
                <div class="form-group">
                    <label for="fav_language">Favorite Programming Language <span class="required">*</span></label>
                    <select id="fav_language" name="fav_language" class="form-control" required>
                        <option value="" disabled <?= empty($favLang) ? 'selected' : '' ?>>— Select a language —</option>
                        <?php
                        $languages = [
                            'Python',
                            'JavaScript',
                            'TypeScript',
                            'PHP',
                            'Java',
                            'C',
                            'C++',
                            'C#',
                        ];
                        foreach ($languages as $lang):
                            $selected = (isset($favLang) && $favLang === $lang) ? 'selected' : '';
                        ?>
                            <option value="<?= $lang ?>" <?= $selected ?>><?= $lang ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Short Bio -->
                <div class="form-group">
                    <label for="short_bio">Short Bio <span class="required">*</span></label>
                    <textarea
                        id="short_bio"
                        name="short_bio"
                        class="form-control"
                        placeholder="Write a brief introduction about yourself (20–500 characters)..."
                        maxlength="500"
                        required><?= htmlspecialchars($shortBio ?? '') ?></textarea>
                    <div class="char-counter"><span id="bio-count">0</span> / 500</div>
                </div>

                <!-- Submit -->
                <button type="submit" class="btn-primary">
                    🚀 Generate Profile
                </button>

            </form>

        </main>

        <footer class="page-footer">
            <p><?= APP_NAME ?> &copy; <?= date('Y') ?> &nbsp;|&nbsp; Powered by PHP &amp; PostgreSQL</p>
        </footer>

    </div><!-- /.page-wrapper -->

    <script>
        // Character counter for bio
        (function() {
            const bioTextarea = document.getElementById('short_bio');
            const bioCount = document.getElementById('bio-count');
            if (bioTextarea && bioCount) {
                function updateCount() {
                    const len = bioTextarea.value.length;
                    bioCount.textContent = len;
                    bioCount.style.color = len > 450 ? '#ff8a80' : '';
                }
                bioTextarea.addEventListener('input', updateCount);
                updateCount();
            }
        })();
    </script>

</body>

</html>
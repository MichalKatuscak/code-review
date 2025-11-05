<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'AutoReview AI' ?></title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <?php if (isset($currentUser)): ?>
    <nav class="navbar">
        <div class="container">
            <a href="/dashboard" class="logo">AutoReview AI</a>
            <ul class="nav-menu">
                <li><a href="/dashboard">Dashboard</a></li>
                <li><a href="/repositories">Repositories</a></li>
                <li><a href="/reviews">Reviews</a></li>
                <li class="user-menu">
                    <img src="<?= htmlspecialchars($currentUser->avatar_url ?? '') ?>" alt="Avatar" class="avatar">
                    <span><?= htmlspecialchars($currentUser->username) ?></span>
                    <a href="/logout" class="btn-link">Logout</a>
                </li>
            </ul>
        </div>
    </nav>
    <?php endif; ?>

    <main class="main-content">
        <?php echo $content ?? '' ?>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2025 AutoReview AI. Powered by Claude Code.</p>
        </div>
    </footer>

    <script src="/js/app.js"></script>
</body>
</html>

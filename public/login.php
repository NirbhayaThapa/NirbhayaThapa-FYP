<?php
require_once __DIR__.'/../includes/bootstrap.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = strtolower(trim($_POST['email'] ?? ''));
    $pw = $_POST['password'] ?? '';

    $q = $pdo->prepare(
        'SELECT id, name, password_hash
         FROM users
         WHERE email=?'
    );

    $q->execute([$email]);
    $u = $q->fetch();

    if ($u && password_verify($pw, $u['password_hash'])) {

        session_regenerate_id(true);

        $_SESSION['user_id'] = (int)$u['id'];
        $_SESSION['user_name'] = $u['name'];

        header('Location: dashboard.php');
        exit;

    }

    $error = 'Email or password is incorrect.';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sign in - PaperSync</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="docs-login-page">

<header class="docs-header">

    <a href="index.php" class="docs-brand">
        <span class="docs-brand-icon">P</span>
        PaperSync
    </a>

    <a href="index.php" class="docs-back-home">
        Back to home
    </a>

</header>

<main class="docs-login-main">

    <div class="docs-login-card">

        <div class="docs-login-logo">
            <span>P</span>
        </div>

        <a class="brand" href="index.php">PaperSync</a><h1>Welcome back</h1>

        <p class="docs-login-description">
            Sign in to continue to your PaperSync workspace.
        </p>

        <?php if ($error): ?>

            <div class="notice error">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="login.php">

            <label for="email">Email address</label>

            <input
                id="email"
                type="email"
                name="email"
                placeholder="Enter your email"
                value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                autocomplete="email"
                required
            >

            <label for="password">Password</label>

            <input
                id="password"
                type="password"
                name="password"
                placeholder="Enter your password"
                autocomplete="current-password"
                required
            >

            <button type="submit" class="docs-login-submit">
                Sign in
            </button>

        </form>

        <div class="docs-login-divider">
            <span></span>
            <small>OR</small>
            <span></span>
        </div>

        <p class="docs-register-link">
            Don't have an account?
            <a href="register.php">Create an account</a>
        </p>

    </div>

    <p class="docs-login-footer">
        A simple workspace for your documents.
    </p>

</main>

</body>
</html>
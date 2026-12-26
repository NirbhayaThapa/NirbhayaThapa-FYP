<?php
require_once __DIR__.'/../includes/bootstrap.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pw = $_POST['password'] ?? '';

    if (
        $name === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($pw) < 8
    ) {
        $error = 'Enter a name, valid email and password of at least 8 characters.';
    } else {
        try {

            $q = $pdo->prepare(
                'INSERT INTO users(name, email, password_hash)
                 VALUES(?, ?, ?)'
            );

            $q->execute([
                $name,
                $email,
                password_hash($pw, PASSWORD_DEFAULT)
            ]);

            session_regenerate_id(true);

            $_SESSION['user_id'] = (int)$pdo->lastInsertId();
            $_SESSION['user_name'] = $name;

            header('Location: dashboard.php');
            exit;

        } catch (PDOException $e) {
            $error = 'That email may already be registered.';
        }
    }
}
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Create account - PaperSync</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="auth-page">

<a class="auth-brand" href="index.php">
    <span class="brand-mark">P</span> PaperSync
</a>

<form class="auth-card" method="post">

    <h1>Create account</h1>

    <p>Start writing and collaborating.</p>

    <?php if ($error): ?>
        <div class="notice error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <label>
        Name
        <input name="name" required maxlength="100">
    </label>

    <label>
        Email
        <input name="email" type="email" required>
    </label>

    <label>
        Password
        <input name="password" type="password" minlength="8" required>
    </label>

    <button class="primary" type="submit">
        Create account
    </button>

    <p>
        Already registered?
        <a href="login.php">Sign in</a>
    </p>

</form>

</body>
</html>
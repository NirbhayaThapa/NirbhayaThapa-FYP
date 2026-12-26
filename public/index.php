<?php
require_once __DIR__.'/../includes/bootstrap.php';
if (!empty($_SESSION['user_id'])) { header('Location: dashboard.php'); exit; }
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>PaperSync - Write together in real time</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="home">
    <header class="topbar">
        <a class="brand" href="index.php">PaperSync</a>
        <a href="register.php">Create an account</a>
    </header>

    <main class="hero">
        <section class="hero-text">
            <h1>Write and edit documents together</h1>
            <p>Work with others in real time, keep writing offline, and sync when you're back.</p>
            <a class="primary hero-login" href="login.php">Log in</a>
        </section>

        <div class="hero-image">
            <img src="assets/img/editor.png" alt="Two people editing the same document">
        </div>
    </main>
</body>
</html>
<?php
require_once __DIR__.'/../includes/bootstrap.php';
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 $email=strtolower(trim($_POST['email']??'')); $pw=$_POST['password']??'';
 $q=$pdo->prepare('SELECT id,name,password_hash FROM users WHERE email=?'); $q->execute([$email]); $u=$q->fetch();
 if($u && password_verify($pw,$u['password_hash'])) {
  session_regenerate_id(true); $_SESSION['user_id']=(int)$u['id']; $_SESSION['user_name']=$u['name'];
  header('Location: dashboard.php'); exit;
 } $error='Email or password is incorrect.';
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sign in</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="auth-page"><form class="auth-card" method="post"><h1>Welcome back</h1><p>Sign in to your workspace.</p>
<?php if($error):?><div class="notice error"><?=htmlspecialchars($error)?></div><?php endif;?>
<label>Email<input name="email" type="email" required autocomplete="email"></label>
<label>Password<input name="password" type="password" required autocomplete="current-password"></label>
<button class="primary">Sign in</button><p>New here? <a href="register.php">Create an account</a></p></form></body></html>

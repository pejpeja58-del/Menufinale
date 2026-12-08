<?php
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect('index.php');
}

$error    = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = str_in($_POST, 'username');
    $password = str_in($_POST, 'password', false);   // fjalëkalimin nuk e presim (trim)

    if (attempt_login($username, $password)) {
        redirect('index.php');
    }
    $error = 'Emri i përdoruesit ose fjalëkalimi nuk është i saktë.';
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Hyrje - Admin - <?= e(SITE_NAME) ?></title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3E%F0%9F%8D%BD%EF%B8%8F%3C/text%3E%3C/svg%3E">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin login-page">

<form class="login-card" method="post" action="login.php">
    <h1>Paneli i adminit</h1>
    <p class="sub"><?= e(SITE_NAME) ?></p>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <?= csrf_field() ?>

    <div class="field">
        <label for="username">Emri i përdoruesit</label>
        <input type="text" id="username" name="username" value="<?= e($username) ?>"
               required autofocus autocomplete="username">
    </div>

    <div class="field">
        <label for="password">Fjalëkalimi</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
    </div>

    <button class="btn btn-primary btn-block" type="submit">Kyçu</button>

    <p class="back"><a href="../index.php">← Kthehu te menuja</a></p>
</form>

</body>
</html>

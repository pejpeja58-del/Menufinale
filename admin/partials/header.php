<?php
/**
 * Koka e përbashkët e faqeve të adminit.
 * Para se ta përfshish, vendos:
 *   $pageTitle  - titulli i faqes
 *   $active     - çelësi i faqes aktive në meny (dashboard, categories, items, password)
 */
if (!function_exists('require_login')) {   // nuk hapet drejtpërdrejt nga shfletuesi
    http_response_code(403);
    exit;
}

$pageTitle = $pageTitle ?? 'Admin';
$active    = $active ?? '';
$navItems  = [
    'dashboard'  => ['index.php',      'Paneli'],
    'categories' => ['categories.php', 'Kategoritë'],
    'items'      => ['items.php',      'Artikujt'],
    'password'   => ['password.php',   'Fjalëkalimi'],
];
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?> - Admin - <?= e(SITE_NAME) ?></title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3E%F0%9F%8D%BD%EF%B8%8F%3C/text%3E%3C/svg%3E">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin">

<header class="topbar">
    <a class="brand" href="index.php"><?= e(SITE_NAME) ?> <small>Admin</small></a>

    <nav>
        <?php foreach ($navItems as $key => [$href, $label]): ?>
            <a href="<?= e($href) ?>"<?= $active === $key ? ' class="active"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
        <a href="../index.php" target="_blank" rel="noopener">Shiko menunë ↗</a>
    </nav>

    <form class="logout" method="post" action="logout.php">
        <?= csrf_field() ?>
        <button type="submit">Dil (<?= e($_SESSION['admin_username'] ?? '') ?>)</button>
    </form>
</header>

<main class="wrap">
    <?php foreach (get_flashes() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
    <?php endforeach; ?>

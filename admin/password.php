<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo    = db();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $current = str_in($_POST, 'current', false);
    $new     = str_in($_POST, 'new', false);
    $confirm = str_in($_POST, 'confirm', false);

    $stmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = :id');
    $stmt->execute([':id' => $_SESSION['admin_id']]);
    $hash = $stmt->fetchColumn();

    if (!$hash || !password_verify($current, $hash)) {
        $errors['current'] = 'Fjalëkalimi aktual nuk është i saktë.';
    }

    if (mb_strlen($new) < 8) {
        $errors['new'] = 'Fjalëkalimi i ri duhet të ketë të paktën 8 karaktere.';
    } elseif ($new === $current) {
        $errors['new'] = 'Fjalëkalimi i ri duhet të ndryshojë nga ai aktual.';
    } elseif ($new !== $confirm) {
        $errors['confirm'] = 'Fjalëkalimet nuk përputhen.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('UPDATE admins SET password_hash = :h WHERE id = :id');
        $stmt->execute([':h' => password_hash($new, PASSWORD_DEFAULT), ':id' => $_SESSION['admin_id']]);

        session_regenerate_id(true);
        flash('success', 'Fjalëkalimi u ndryshua.');
        redirect('password.php');
    }
}

$pageTitle = 'Ndrysho fjalëkalimin';
$active    = 'password';
require __DIR__ . '/partials/header.php';
?>

<div class="page-head">
    <h1>Ndrysho fjalëkalimin</h1>
</div>

<form class="panel form-narrow" method="post" action="password.php" novalidate>
    <?= csrf_field() ?>

    <div class="field<?= isset($errors['current']) ? ' has-error' : '' ?>">
        <label for="current">Fjalëkalimi aktual</label>
        <input type="password" id="current" name="current" required autocomplete="current-password">
        <?php if (isset($errors['current'])): ?><p class="error-text"><?= e($errors['current']) ?></p><?php endif; ?>
    </div>

    <div class="field<?= isset($errors['new']) ? ' has-error' : '' ?>">
        <label for="new">Fjalëkalimi i ri</label>
        <input type="password" id="new" name="new" minlength="8" required autocomplete="new-password">
        <p class="hint">Të paktën 8 karaktere.</p>
        <?php if (isset($errors['new'])): ?><p class="error-text"><?= e($errors['new']) ?></p><?php endif; ?>
    </div>

    <div class="field<?= isset($errors['confirm']) ? ' has-error' : '' ?>">
        <label for="confirm">Përsërite fjalëkalimin e ri</label>
        <input type="password" id="confirm" name="confirm" required autocomplete="new-password">
        <?php if (isset($errors['confirm'])): ?><p class="error-text"><?= e($errors['confirm']) ?></p><?php endif; ?>
    </div>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Ruaj fjalëkalimin</button>
    </div>
</form>

<?php require __DIR__ . '/partials/footer.php'; ?>

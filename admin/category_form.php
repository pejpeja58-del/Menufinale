<?php
/**
 * Shto kategori:    category_form.php
 * Edito kategori:   category_form.php?id=3
 */
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo = db();
$id  = (int)str_in($_GET, 'id');
$cat = null;

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $cat = $stmt->fetch();

    if (!$cat) {
        flash('error', 'Kategoria nuk u gjet.');
        redirect('categories.php');
    }
}

$nextOrder = (int)$pdo->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM categories')->fetchColumn();

$values = [
    'name'       => $cat['name'] ?? '',
    'sort_order' => (string)($cat ? (int)$cat['sort_order'] : $nextOrder),
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $values['name']       = str_in($_POST, 'name');
    $values['sort_order'] = str_in($_POST, 'sort_order');

    // Validimi
    if ($values['name'] === '') {
        $errors['name'] = 'Emri është i detyrueshëm.';
    } elseif (mb_strlen($values['name']) > 100) {
        $errors['name'] = 'Emri mund të ketë maksimumi 100 shkronja.';
    }

    $order = filter_var($values['sort_order'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 9999]]);
    if ($order === false) {
        $errors['sort_order'] = 'Shkruaj një numër nga 0 deri në 9999.';
    }

    // Ruajtja
    if (!$errors) {
        if ($cat) {
            $stmt = $pdo->prepare('UPDATE categories SET name = :n, sort_order = :o WHERE id = :id');
            $stmt->execute([':n' => $values['name'], ':o' => $order, ':id' => $cat['id']]);
            flash('success', 'Kategoria u ruajt.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO categories (name, sort_order) VALUES (:n, :o)');
            $stmt->execute([':n' => $values['name'], ':o' => $order]);
            flash('success', 'Kategoria u shtua.');
        }
        redirect('categories.php');
    }
}

$pageTitle = $cat ? 'Edito kategorinë' : 'Kategori e re';
$active    = 'categories';
require __DIR__ . '/partials/header.php';
?>

<div class="page-head">
    <h1><?= e($pageTitle) ?></h1>
    <div class="head-actions">
        <a class="btn btn-ghost" href="categories.php">← Kthehu</a>
    </div>
</div>

<form class="panel form-narrow" method="post" action="category_form.php<?= $cat ? '?id=' . (int)$cat['id'] : '' ?>" novalidate>
    <?= csrf_field() ?>

    <div class="field<?= isset($errors['name']) ? ' has-error' : '' ?>">
        <label for="name">Emri i kategorisë</label>
        <input type="text" id="name" name="name" maxlength="100" value="<?= e($values['name']) ?>" required autofocus>
        <?php if (isset($errors['name'])): ?><p class="error-text"><?= e($errors['name']) ?></p><?php endif; ?>
    </div>

    <div class="field<?= isset($errors['sort_order']) ? ' has-error' : '' ?>">
        <label for="sort_order">Renditja</label>
        <input type="number" id="sort_order" name="sort_order" min="0" max="9999" value="<?= e($values['sort_order']) ?>">
        <p class="hint">Numri më i vogël shfaqet i pari në menu.</p>
        <?php if (isset($errors['sort_order'])): ?><p class="error-text"><?= e($errors['sort_order']) ?></p><?php endif; ?>
    </div>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Ruaj</button>
        <a class="btn btn-ghost" href="categories.php">Anulo</a>
    </div>
</form>

<?php require __DIR__ . '/partials/footer.php'; ?>

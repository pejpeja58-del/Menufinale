<?php
/**
 * Shto artikull:    item_form.php   (ose item_form.php?kategoria=2 për ta parazgjedhur kategorinë)
 * Edito artikull:   item_form.php?id=7
 */
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo  = db();
$id   = (int)str_in($_GET, 'id');
$item = null;

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM menu_items WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $item = $stmt->fetch();

    if (!$item) {
        flash('error', 'Artikulli nuk u gjet.');
        redirect('items.php');
    }
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY sort_order, name')->fetchAll();
if (!$categories) {
    flash('error', 'Krijo fillimisht të paktën një kategori.');
    redirect('category_form.php');
}

// Vlerat fillestare të formularit
$values = [
    'name'         => $item['name'] ?? '',
    'category_id'  => (int)($item['category_id'] ?? str_in($_GET, 'kategoria')),
    'price'        => $item ? number_format((float)$item['price'], 2, '.', '') : '',
    'description'  => $item['description'] ?? '',
    'is_available' => $item ? (int)$item['is_available'] : 1,
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $values['name']         = str_in($_POST, 'name');
    $values['category_id']  = (int)str_in($_POST, 'category_id');
    $values['price']        = str_in($_POST, 'price');
    $values['description']  = str_in($_POST, 'description');
    $values['is_available'] = isset($_POST['is_available']) ? 1 : 0;

    // --- Validimi ---
    if ($values['name'] === '') {
        $errors['name'] = 'Emri është i detyrueshëm.';
    } elseif (mb_strlen($values['name']) > 150) {
        $errors['name'] = 'Emri mund të ketë maksimumi 150 shkronja.';
    }

    $categoryOk = false;
    foreach ($categories as $c) {
        if ((int)$c['id'] === $values['category_id']) {
            $categoryOk = true;
        }
    }
    if (!$categoryOk) {
        $errors['category_id'] = 'Zgjidh një kategori.';
    }

    $price = parse_price($values['price']);
    if ($price === null) {
        $errors['price'] = 'Çmimi nuk është i vlefshëm (p.sh. 6.50).';
    }

    if (mb_strlen($values['description']) > 1000) {
        $errors['description'] = 'Përshkrimi mund të ketë maksimumi 1000 shkronja.';
    }

    // --- Fotoja ---
    $newImage = null;
    if (!$errors) {
        try {
            $newImage = save_uploaded_image($_FILES['image'] ?? []);
        } catch (RuntimeException $ex) {
            $errors['image'] = $ex->getMessage();
        }
    }

    // --- Ruajtja ---
    if (!$errors) {
        $description = $values['description'] !== '' ? $values['description'] : null;

        try {
            if ($item) {
                $image    = $item['image'];
                $oldImage = null;                      // foto e vjetër që duhet fshirë pas ruajtjes

                if ($newImage !== null) {              // u ngarkua foto e re
                    $oldImage = $item['image'];
                    $image    = $newImage;
                } elseif (!empty($_POST['remove_image'])) {   // u kërkua heqja e fotos
                    $oldImage = $item['image'];
                    $image    = null;
                }

                $stmt = $pdo->prepare(
                    'UPDATE menu_items
                     SET category_id = :c, name = :n, description = :d, price = :p, image = :i, is_available = :a
                     WHERE id = :id'
                );
                $stmt->execute([
                    ':c' => $values['category_id'], ':n' => $values['name'], ':d' => $description,
                    ':p' => $price, ':i' => $image, ':a' => $values['is_available'], ':id' => $item['id'],
                ]);
                delete_image($oldImage);
                flash('success', 'Artikulli u ruajt.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO menu_items (category_id, name, description, price, image, is_available)
                     VALUES (:c, :n, :d, :p, :i, :a)'
                );
                $stmt->execute([
                    ':c' => $values['category_id'], ':n' => $values['name'], ':d' => $description,
                    ':p' => $price, ':i' => $newImage, ':a' => $values['is_available'],
                ]);
                flash('success', 'Artikulli u shtua.');
            }
        } catch (PDOException $ex) {
            delete_image($newImage);                   // mos lër foto të humbur nëse DB dështoi
            throw $ex;
        }

        redirect('items.php');
    }
}

$pageTitle = $item ? 'Edito artikullin' : 'Artikull i ri';
$active    = 'items';
require __DIR__ . '/partials/header.php';

$hasImage = $item && $item['image'];
?>

<div class="page-head">
    <h1><?= e($pageTitle) ?></h1>
    <div class="head-actions">
        <a class="btn btn-ghost" href="items.php">← Kthehu</a>
    </div>
</div>

<form class="panel form-narrow" method="post" enctype="multipart/form-data"
      action="item_form.php<?= $item ? '?id=' . (int)$item['id'] : '' ?>" novalidate>
    <?= csrf_field() ?>

    <div class="field<?= isset($errors['name']) ? ' has-error' : '' ?>">
        <label for="name">Emri</label>
        <input type="text" id="name" name="name" maxlength="150" value="<?= e($values['name']) ?>" required autofocus>
        <?php if (isset($errors['name'])): ?><p class="error-text"><?= e($errors['name']) ?></p><?php endif; ?>
    </div>

    <div class="row-2">
        <div class="field<?= isset($errors['category_id']) ? ' has-error' : '' ?>">
            <label for="category_id">Kategoria</label>
            <select id="category_id" name="category_id" required>
                <option value="">Zgjidh…</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>"<?= $values['category_id'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['category_id'])): ?><p class="error-text"><?= e($errors['category_id']) ?></p><?php endif; ?>
        </div>

        <div class="field<?= isset($errors['price']) ? ' has-error' : '' ?>">
            <label for="price">Çmimi (<?= e(CURRENCY) ?>)</label>
            <input type="text" id="price" name="price" inputmode="decimal" placeholder="6.50" value="<?= e($values['price']) ?>" required>
            <?php if (isset($errors['price'])): ?><p class="error-text"><?= e($errors['price']) ?></p><?php endif; ?>
        </div>
    </div>

    <div class="field<?= isset($errors['description']) ? ' has-error' : '' ?>">
        <label for="description">Përshkrimi <span class="muted">(opsional)</span></label>
        <textarea id="description" name="description" maxlength="1000"><?= e($values['description']) ?></textarea>
        <?php if (isset($errors['description'])): ?><p class="error-text"><?= e($errors['description']) ?></p><?php endif; ?>
    </div>

    <div class="field<?= isset($errors['image']) ? ' has-error' : '' ?>">
        <label for="image">Foto <span class="muted">(opsionale)</span></label>
        <div class="image-field">
            <div id="image-preview" class="image-preview"><?php if ($hasImage): ?><img src="<?= e(image_url($item['image'], '../')) ?>" alt=""><?php endif; ?></div>
            <div>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                <p class="hint">JPG, PNG, WEBP ose GIF, maksimumi <?= (int)(UPLOAD_MAX_SIZE / 1024 / 1024) ?> MB.</p>
                <?php if ($hasImage): ?>
                    <label class="check"><input type="checkbox" name="remove_image" value="1"> Hiq foton aktuale</label>
                <?php endif; ?>
            </div>
        </div>
        <?php if (isset($errors['image'])): ?><p class="error-text"><?= e($errors['image']) ?></p><?php endif; ?>
    </div>

    <div class="field">
        <label class="check">
            <input type="checkbox" name="is_available" value="1"<?= $values['is_available'] ? ' checked' : '' ?>>
            Në dispozicion
        </label>
    </div>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Ruaj</button>
        <a class="btn btn-ghost" href="items.php">Anulo</a>
    </div>
</form>

<?php require __DIR__ . '/partials/footer.php'; ?>

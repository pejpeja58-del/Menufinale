<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo = db();

// Filtri aktual sipas kategorisë (vjen nga URL ose nga formulari POST)
$filterCat = (int)(str_in($_GET, 'kategoria') !== '' ? str_in($_GET, 'kategoria') : str_in($_POST, 'kategoria'));
$backUrl   = 'items.php' . ($filterCat > 0 ? '?kategoria=' . $filterCat : '');

// --- Veprimet POST: ndrysho disponueshmërinë / fshij -----------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = str_in($_POST, 'action');
    $id     = (int)str_in($_POST, 'id');

    if ($action === 'toggle' && $id > 0) {
        $pdo->prepare('UPDATE menu_items SET is_available = 1 - is_available WHERE id = :id')
            ->execute([':id' => $id]);
        flash('success', 'Disponueshmëria u ndryshua.');

    } elseif ($action === 'delete' && $id > 0) {
        $stmt = $pdo->prepare('SELECT image FROM menu_items WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if ($row) {
            $pdo->prepare('DELETE FROM menu_items WHERE id = :id')->execute([':id' => $id]);
            delete_image($row['image']);
            flash('success', 'Artikulli u fshi.');
        }
    }
    redirect($backUrl);
}

// --- Lista ---------------------------------------------------------------
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY sort_order, name')->fetchAll();

$sql = 'SELECT m.id, m.name, m.description, m.price, m.image, m.is_available, c.name AS category_name
        FROM menu_items m
        JOIN categories c ON c.id = m.category_id';
$params = [];
if ($filterCat > 0) {
    $sql .= ' WHERE m.category_id = :cat';
    $params[':cat'] = $filterCat;
}
$sql .= ' ORDER BY c.sort_order, c.name, m.id';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$pageTitle = 'Artikujt';
$active    = 'items';
require __DIR__ . '/partials/header.php';
?>

<div class="page-head">
    <h1>Artikujt</h1>
    <div class="head-actions">
        <a class="btn btn-primary" href="item_form.php<?= $filterCat > 0 ? '?kategoria=' . $filterCat : '' ?>">+ Shto artikull</a>
    </div>
</div>

<form class="filter" method="get" action="items.php">
    <label for="kategoria">Kategoria:</label>
    <select id="kategoria" name="kategoria" data-autosubmit>
        <option value="0">Të gjitha</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c['id'] ?>"<?= $filterCat === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <noscript><button class="btn btn-ghost btn-sm" type="submit">Filtro</button></noscript>
</form>

<section class="panel flush">
    <?php if (!$items): ?>
        <p class="empty-note">Nuk ka artikuj<?= $filterCat > 0 ? ' në këtë kategori' : '' ?>. <a href="item_form.php">Shto një artikull</a>.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="items-table">
                <thead>
                    <tr>
                        <th></th>
                        <th>Artikulli</th>
                        <th>Kategoria</th>
                        <th class="num">Çmimi</th>
                        <th>Statusi</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $row): ?>
                    <tr>
                        <td class="col-thumb">
                            <?php if ($row['image']): ?>
                                <img class="mini" src="<?= e(image_url($row['image'], '../')) ?>" alt="">
                            <?php else: ?>
                                <span class="mini mini-empty"></span>
                            <?php endif; ?>
                        </td>
                        <td class="col-name">
                            <strong><?= e($row['name']) ?></strong>
                            <?php if ($row['description']): ?>
                                <div class="muted small"><?= e(mb_strimwidth($row['description'], 0, 70, '…', 'UTF-8')) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="col-cat"><?= e($row['category_name']) ?></td>
                        <td class="num col-price"><?= e(price($row['price'])) ?></td>
                        <td class="col-status">
                            <form method="post" action="items.php">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                <input type="hidden" name="kategoria" value="<?= $filterCat ?>">
                                <button class="chip <?= $row['is_available'] ? 'chip-on' : 'chip-off' ?>" type="submit"
                                        title="Kliko për ta ndryshuar">
                                    <?= $row['is_available'] ? 'Në dispozicion' : 'Jo në dispozicion' ?>
                                </button>
                            </form>
                        </td>
                        <td class="col-actions">
                            <div class="actions">
                                <a class="btn btn-ghost btn-sm" href="item_form.php?id=<?= (int)$row['id'] ?>">Edito</a>
                                <form method="post" action="items.php"
                                      data-confirm="Të fshihet artikulli “<?= e($row['name']) ?>”?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                    <input type="hidden" name="kategoria" value="<?= $filterCat ?>">
                                    <button class="btn btn-danger btn-sm" type="submit">Fshij</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>

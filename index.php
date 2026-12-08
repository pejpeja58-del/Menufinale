<?php
/**
 * Faqja publike e menusë.
 *   index.php                 -> gjithë menuja
 *   index.php?kategoria=3     -> vetëm një kategori
 *   index.php?q=pica          -> kërkim
 */
require_once __DIR__ . '/includes/functions.php';

$pdo   = db();
$catId = (int)str_in($_GET, 'kategoria');
$q     = str_in($_GET, 'q');

// 1) Kategoritë (për butonat e filtrit)
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY sort_order, name')->fetchAll();

// 2) Artikujt (me filtër opsional sipas kategorisë dhe kërkimit)
$sql = 'SELECT m.id, m.name, m.description, m.price, m.image, m.is_available,
               c.id AS category_id, c.name AS category_name
        FROM menu_items m
        JOIN categories c ON c.id = m.category_id
        WHERE 1 = 1';
$params = [];

if ($catId > 0) {
    $sql .= ' AND m.category_id = :cat';
    $params[':cat'] = $catId;
}
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';    // escape për simbolet speciale të LIKE
    $sql .= ' AND (m.name LIKE :q1 OR m.description LIKE :q2)';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
}
$sql .= ' ORDER BY c.sort_order, c.name, m.id';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

// 3) Grupo artikujt sipas kategorisë
$groups = [];
foreach ($stmt as $item) {
    $cid = (int)$item['category_id'];
    $groups[$cid]['name']    = $item['category_name'];
    $groups[$cid]['items'][] = $item;
}

// Ndihmës për lidhjet e filtrit (ruan fjalën e kërkimit)
function menu_link(int $catId, string $q): string
{
    $query = [];
    if ($catId > 0) {
        $query['kategoria'] = $catId;
    }
    if ($q !== '') {
        $query['q'] = $q;
    }
    return 'index.php' . ($query ? '?' . http_build_query($query) : '');
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Menu - <?= e(SITE_NAME) ?></title>
    <meta name="description" content="Menuja e <?= e(SITE_NAME) ?>: pjata, pica, ëmbëlsira dhe pije me çmime.">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3E%F0%9F%8D%BD%EF%B8%8F%3C/text%3E%3C/svg%3E">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header class="hero">
    <p class="eyebrow">Menu</p>
    <h1><?= e(SITE_NAME) ?></h1>
    <p class="tagline"><?= e(SITE_TAGLINE) ?></p>
</header>

<div class="toolbar">
    <div class="toolbar-inner">
        <form class="search" method="get" action="index.php" role="search">
            <?php if ($catId > 0): ?>
                <input type="hidden" name="kategoria" value="<?= $catId ?>">
            <?php endif; ?>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Kërko në menu…" aria-label="Kërko në menu">
            <button type="submit">Kërko</button>
        </form>

        <nav class="pills" aria-label="Kategoritë">
            <a class="pill<?= $catId === 0 ? ' active' : '' ?>" href="<?= e(menu_link(0, $q)) ?>">Të gjitha</a>
            <?php foreach ($categories as $c): ?>
                <a class="pill<?= $catId === (int)$c['id'] ? ' active' : '' ?>"
                   href="<?= e(menu_link((int)$c['id'], $q)) ?>"><?= e($c['name']) ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
</div>

<main class="container">
    <?php if (!$groups): ?>
        <p class="empty">
            <?= $q !== '' ? 'Asnjë artikull nuk përputhet me kërkimin “' . e($q) . '”.' : 'Menuja është e zbrazët.' ?>
            <?php if ($q !== '' || $catId > 0): ?>
                <a href="index.php">Shfaq gjithë menunë</a>
            <?php endif; ?>
        </p>
    <?php endif; ?>

    <?php foreach ($groups as $cid => $group): ?>
        <section class="category" id="kategoria-<?= $cid ?>">
            <h2><?= e($group['name']) ?></h2>

            <div class="dishes">
                <?php foreach ($group['items'] as $item): ?>
                    <article class="dish<?= $item['is_available'] ? '' : ' is-off' ?>">
                        <?php if ($item['image']): ?>
                            <img class="thumb" src="<?= e(image_url($item['image'])) ?>"
                                 alt="<?= e($item['name']) ?>" loading="lazy">
                        <?php endif; ?>

                        <div class="dish-body">
                            <div class="dish-head">
                                <h3><?= e($item['name']) ?></h3>
                                <span class="leader" aria-hidden="true"></span>
                                <span class="price"><?= e(price($item['price'])) ?></span>
                            </div>
                            <?php if ($item['description']): ?>
                                <p class="desc"><?= e($item['description']) ?></p>
                            <?php endif; ?>
                            <?php if (!$item['is_available']): ?>
                                <span class="badge">Nuk është i disponueshëm tani</span>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
</main>

<footer class="site-footer">
    <div class="footer-inner">
        <div>
            <h4>Adresa</h4>
            <p><?= e(SITE_ADDRESS) ?></p>
        </div>
        <div>
            <h4>Telefon</h4>
            <p><?= e(SITE_PHONE) ?></p>
        </div>
        <div>
            <h4>Orari</h4>
            <p><?= e(SITE_HOURS) ?></p>
        </div>
    </div>
    <div class="footer-bottom">
        <span>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?></span>
        <a href="admin/">Paneli i adminit</a>
    </div>
</footer>

</body>
</html>

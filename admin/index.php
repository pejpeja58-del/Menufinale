<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo = db();

$stats = $pdo->query(
    'SELECT (SELECT COUNT(*) FROM categories) AS categories,
            (SELECT COUNT(*) FROM menu_items) AS items,
            (SELECT COUNT(*) FROM menu_items WHERE is_available = 1) AS available'
)->fetch();

$recent = $pdo->query(
    'SELECT m.id, m.name, m.price, m.is_available, m.updated_at, c.name AS category_name
     FROM menu_items m
     JOIN categories c ON c.id = m.category_id
     ORDER BY m.updated_at DESC, m.id DESC
     LIMIT 5'
)->fetchAll();

$pageTitle = 'Paneli';
$active    = 'dashboard';
require __DIR__ . '/partials/header.php';
?>

<div class="page-head">
    <h1>Mirë se vjen, <?= e($_SESSION['admin_username']) ?></h1>
    <div class="head-actions">
        <a class="btn btn-primary" href="item_form.php">+ Shto artikull</a>
        <a class="btn btn-ghost" href="category_form.php">+ Shto kategori</a>
    </div>
</div>

<div class="stats">
    <div class="stat">
        <div class="num"><?= (int)$stats['categories'] ?></div>
        <div class="label">Kategori</div>
    </div>
    <div class="stat">
        <div class="num"><?= (int)$stats['items'] ?></div>
        <div class="label">Artikuj gjithsej</div>
    </div>
    <div class="stat">
        <div class="num ok"><?= (int)$stats['available'] ?></div>
        <div class="label">Në dispozicion</div>
    </div>
    <div class="stat">
        <div class="num"><?= (int)$stats['items'] - (int)$stats['available'] ?></div>
        <div class="label">Jo në dispozicion</div>
    </div>
</div>

<section class="panel flush">
    <div class="panel-head">
        <h2>Ndryshimet e fundit</h2>
        <a href="items.php">Shiko të gjithë →</a>
    </div>

    <?php if (!$recent): ?>
        <p class="empty-note">Ende nuk ka artikuj. <a href="item_form.php">Shto të parin</a>.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Artikulli</th>
                        <th class="hide-sm">Kategoria</th>
                        <th class="num">Çmimi</th>
                        <th>Statusi</th>
                        <th class="num hide-sm">Ndryshuar</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($recent as $row): ?>
                    <tr>
                        <td><a href="item_form.php?id=<?= (int)$row['id'] ?>"><strong><?= e($row['name']) ?></strong></a></td>
                        <td class="hide-sm"><?= e($row['category_name']) ?></td>
                        <td class="num"><?= e(price($row['price'])) ?></td>
                        <td>
                            <span class="chip <?= $row['is_available'] ? 'chip-on' : 'chip-off' ?>">
                                <?= $row['is_available'] ? 'Në dispozicion' : 'Jo në dispozicion' ?>
                            </span>
                        </td>
                        <td class="num muted hide-sm"><?= e(date('d.m.Y H:i', strtotime($row['updated_at']))) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>

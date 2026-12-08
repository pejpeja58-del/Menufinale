<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo = db();

// --- Fshirja e kategorisë (POST) ----------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)str_in($_POST, 'id');

    if (str_in($_POST, 'action') === 'delete' && $id > 0) {
        $count = $pdo->prepare('SELECT COUNT(*) FROM menu_items WHERE category_id = :id');
        $count->execute([':id' => $id]);
        $total = (int)$count->fetchColumn();

        if ($total > 0) {
            flash('error', "Kategoria nuk mund të fshihet sepse ka artikuj brenda ($total). Fshiji ose zhvendosi artikujt fillimisht.");
        } else {
            $pdo->prepare('DELETE FROM categories WHERE id = :id')->execute([':id' => $id]);
            flash('success', 'Kategoria u fshi.');
        }
    }
    redirect('categories.php');
}

// --- Lista ---------------------------------------------------------------
$categories = $pdo->query(
    'SELECT c.id, c.name, c.sort_order,
            (SELECT COUNT(*) FROM menu_items m WHERE m.category_id = c.id) AS total
     FROM categories c
     ORDER BY c.sort_order, c.name'
)->fetchAll();

$pageTitle = 'Kategoritë';
$active    = 'categories';
require __DIR__ . '/partials/header.php';
?>

<div class="page-head">
    <h1>Kategoritë</h1>
    <div class="head-actions">
        <a class="btn btn-primary" href="category_form.php">+ Shto kategori</a>
    </div>
</div>

<section class="panel flush">
    <?php if (!$categories): ?>
        <p class="empty-note">Ende nuk ka kategori. <a href="category_form.php">Shto të parën</a>.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th class="num hide-sm">Renditja</th>
                        <th>Emri</th>
                        <th class="num">Artikuj</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($categories as $c): ?>
                    <tr>
                        <td class="num hide-sm"><?= (int)$c['sort_order'] ?></td>
                        <td><strong><?= e($c['name']) ?></strong></td>
                        <td class="num"><a href="items.php?kategoria=<?= (int)$c['id'] ?>"><?= (int)$c['total'] ?></a></td>
                        <td>
                            <div class="actions">
                                <a class="btn btn-ghost btn-sm" href="category_form.php?id=<?= (int)$c['id'] ?>">Edito</a>
                                <form method="post" action="categories.php"
                                      data-confirm="Të fshihet kategoria “<?= e($c['name']) ?>”?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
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

<p class="hint">Kategoritë shfaqen në menu sipas numrit të renditjes (nga më i vogli te më i madhi).</p>

<?php require __DIR__ . '/partials/footer.php'; ?>

<?php
/**
 * Instalimi i parë: krijon tabelat dhe adminin.
 * Hape një herë në shfletues:  https://faqja-jote/install.php
 * Pasi të ketë një admin, kjo faqe bllokohet vetë (nuk bën asgjë tjetër).
 */

define('INSTALLING', true);
require_once __DIR__ . '/includes/functions.php';

/** Lidhet me MySQL; nëse baza nuk ekziston (p.sh. XAMPP) provon ta krijojë. */
function install_connect(): PDO
{
    if (!extension_loaded('pdo_mysql')) {
        db_fail('Ky server PHP nuk ka zgjerimin pdo_mysql, i nevojshëm për MySQL.');
    }
    try {
        return new PDO(db_dsn(), DB_USER, DB_PASS, db_options());
    } catch (PDOException $e) {
        // 1049 = baza nuk ekziston
        if ((int)($e->errorInfo[1] ?? 0) === 1049 && preg_match('/^[A-Za-z0-9_]+$/', DB_NAME)) {
            try {
                $pdo = new PDO(db_dsn(false), DB_USER, DB_PASS, db_options());
                $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                return new PDO(db_dsn(), DB_USER, DB_PASS, db_options());
            } catch (PDOException $e2) {
                db_fail('Baza "' . DB_NAME . '" nuk ekziston dhe nuk u krijua dot. Krijoje në phpMyAdmin.', $e2);
            }
        }
        db_fail('Nuk u lidh dot me bazën e të dhënave.', $e);
    }
    return new PDO('sqlite::memory:');   // nuk arrihet kurrë (db_fail bën exit)
}

/** Ekzekuton një skedar .sql (pa rreshta komenti, një komandë për ";"). */
function run_sql_file(PDO $pdo, string $path): void
{
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException('Nuk u lexua dot ' . basename($path));
    }
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }
}

$pdo = install_connect();

// Tashmë i instaluar?
try {
    $installed = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0;
} catch (PDOException $e) {
    $installed = false;      // tabela admins nuk ekziston ende
}

$errors   = [];
$done     = false;
$username = 'admin';
$sample   = true;

if (!$installed && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = str_in($_POST, 'username');
    $password = str_in($_POST, 'password', false);
    $confirm  = str_in($_POST, 'password2', false);
    $sample   = !empty($_POST['sample']);

    if (INSTALL_TOKEN !== '' && !hash_equals(INSTALL_TOKEN, str_in($_POST, 'token', false))) {
        $errors[] = 'Kodi i instalimit (INSTALL_TOKEN) nuk është i saktë.';
    }
    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
        $errors[] = 'Emri i adminit: 3-50 shkronja/shifra (pa hapësira).';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Fjalëkalimi duhet të ketë të paktën 8 karaktere.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Dy fjalëkalimet nuk përputhen.';
    }

    if (!$errors) {
        try {
            run_sql_file($pdo, __DIR__ . '/database/schema.sql');

            if ($sample && (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn() === 0) {
                run_sql_file($pdo, __DIR__ . '/database/sample.sql');
            }

            $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (:u, :h)');
            $stmt->execute([':u' => $username, ':h' => password_hash($password, PASSWORD_DEFAULT)]);
            $done = true;
        } catch (Throwable $e) {
            error_log((string)$e);
            $errors[] = 'Instalimi dështoi.' . (DEBUG ? ' ' . $e->getMessage() : '');
        }
    }
}

if ($installed) {
    http_response_code(403);
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Instalimi - <?= e(SITE_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body class="admin login-page">

<?php if ($done): ?>
    <div class="login-card">
        <h1>U instalua ✔</h1>
        <p class="sub">Tabelat u krijuan dhe admini «<?= e($username) ?>» u shtua.</p>
        <a class="btn btn-primary btn-block" href="admin/login.php">Hyr në panelin e adminit</a>
        <p class="back"><a href="index.php">Shiko menunë →</a></p>
    </div>

<?php elseif ($installed): ?>
    <div class="login-card">
        <h1>Tashmë i instaluar</h1>
        <p class="sub">Kjo faqe është e bllokuar sepse ekziston një admin.</p>
        <a class="btn btn-primary btn-block" href="admin/login.php">Hyrje admini</a>
        <p class="back"><a href="index.php">← Kthehu te menuja</a></p>
    </div>

<?php else: ?>
    <form class="login-card" method="post" action="install.php">
        <h1>Instalimi</h1>
        <p class="sub">Krijo adminin e parë dhe tabelat.</p>

        <?php foreach ($errors as $err): ?>
            <div class="alert alert-error" role="alert"><?= e($err) ?></div>
        <?php endforeach; ?>

        <?= csrf_field() ?>

        <?php if (INSTALL_TOKEN !== ''): ?>
            <div class="field">
                <label for="token">Kodi i instalimit</label>
                <input type="password" id="token" name="token" required autocomplete="off">
            </div>
        <?php endif; ?>

        <div class="field">
            <label for="username">Emri i adminit</label>
            <input type="text" id="username" name="username" value="<?= e($username) ?>" required maxlength="50" autocomplete="username">
        </div>
        <div class="field">
            <label for="password">Fjalëkalimi <span class="muted">(min. 8 karaktere)</span></label>
            <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
        </div>
        <div class="field">
            <label for="password2">Përsërite fjalëkalimin</label>
            <input type="password" id="password2" name="password2" required minlength="8" autocomplete="new-password">
        </div>
        <div class="field">
            <label class="check"><input type="checkbox" name="sample" value="1"<?= $sample ? ' checked' : '' ?>> Shto të dhëna shembull (25 artikuj)</label>
        </div>

        <button class="btn btn-primary btn-block" type="submit">Instalo</button>
    </form>
<?php endif; ?>

</body>
</html>

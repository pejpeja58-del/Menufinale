<?php
/**
 * Hyrja / dalja e adminit.
 * Fjalëkalimet ruhen vetëm si hash (password_hash) - kurrë si tekst i hapur.
 */

require_once __DIR__ . '/functions.php';

function is_logged_in(): bool
{
    ensure_session();
    return !empty($_SESSION['admin_id']);
}

/** Vendose në krye të çdo faqeje të adminit. */
function require_login(): void
{
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

function attempt_login(string $username, string $password): bool
{
    $stmt = db()->prepare('SELECT id, username, password_hash FROM admins WHERE username = :u LIMIT 1');
    $stmt->execute([':u' => $username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        ensure_session();
        session_regenerate_id(true);             // ID e re e sesionit pas hyrjes
        $_SESSION['admin_id']       = (int)$admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        return true;
    }

    usleep(400000);                              // ngadalëso provat e shumta të gabuara
    return false;
}

function logout(): void
{
    ensure_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

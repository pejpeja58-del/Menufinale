<?php
/**
 * Funksione ndihmëse të përbashkëta (ngarkohet nga të gjitha faqet).
 * Përmban: sesionin, mbrojtjen CSRF, mesazhet flash, validimin dhe ngarkimin e fotove.
 * Kërkon PHP 7.4 ose më të ri.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/db.php';

ini_set('display_errors', DEBUG ? '1' : '0');
error_reporting(E_ALL);

// --- Sesioni ---------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_name('menu_sid');                 // emër i veçantë, që të mos përplaset me projekte të tjera në localhost
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// --- Dalja në HTML ---------------------------------------------------------

/** Escape për HTML (mbron nga XSS). Përdore për çdo vlerë që printohet. */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** 6.5  ->  "6,50 €" */
function price($amount): string
{
    return number_format((float)$amount, 2, ',', '.') . ' ' . CURRENCY;
}

/** Lexon një fushë tekstuale nga $_GET / $_POST (gjithmonë string). */
function str_in(array $source, string $key, bool $trim = true): string
{
    $value = $source[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    return $trim ? trim($value) : $value;
}

/** "6,50" ose "6.50"  ->  6.5 ;  vlerë e pavlefshme  ->  null */
function parse_price(string $raw): ?float
{
    $raw = str_replace([' ', ','], ['', '.'], trim($raw));
    if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $raw)) {
        return null;
    }
    return (float)$raw;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// --- Mesazhet flash (shfaqen një herë, pas ridrejtimit) --------------------

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// --- CSRF (mbrojtje nga formularë të rremë) ------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Vendose brenda çdo formulari POST:  <?= csrf_field() ?> */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Thirre në fillim të çdo përpunimi POST. */
function csrf_check(): void
{
    $expected = $_SESSION['csrf'] ?? '';
    $sent     = $_POST['csrf'] ?? '';

    if ($expected === '' || !is_string($sent) || !hash_equals($expected, $sent)) {
        http_response_code(419);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Kërkesa nuk është e vlefshme (CSRF). Kthehu mbrapa, rifresko faqen dhe provo përsëri.');
    }
}

// --- Fotot ---------------------------------------------------------------

/**
 * Ruan foton e ngarkuar në dosjen uploads/ dhe kthen emrin e ri të skedarit.
 * Kthen null nëse nuk është zgjedhur asnjë foto.
 * Hedh RuntimeException (me mesazh për përdoruesin) nëse skedari nuk është i pranueshëm.
 */
function save_uploaded_image(array $file): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (is_array($file['error'])) {
        throw new RuntimeException('Ngarkimi i fotos dështoi.');
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('Fotoja është shumë e madhe (maksimumi ' . (UPLOAD_MAX_SIZE / 1024 / 1024) . ' MB).');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Ngarkimi i fotos dështoi (kodi ' . (int)$file['error'] . ').');
    }
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        throw new RuntimeException('Fotoja është shumë e madhe (maksimumi ' . (UPLOAD_MAX_SIZE / 1024 / 1024) . ' MB).');
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Skedari i ngarkuar nuk është i vlefshëm.');
    }

    // Kontrollo përmbajtjen e vërtetë të skedarit (jo vetëm prapashtesën)
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Lejohen vetëm foto JPG, PNG, WEBP ose GIF.');
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
        throw new RuntimeException('Dosja uploads/ nuk ekziston dhe nuk u krijua dot.');
    }

    // Emri i ri i rastësishëm - nuk përdorim kurrë emrin që dërgon përdoruesi
    $name = bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        throw new RuntimeException('Fotoja nuk u ruajt. Kontrollo lejet e shkrimit të dosjes uploads/.');
    }

    return $name;
}

/** Fshin foton nga disku (vetëm skedarë me emrin që krijon save_uploaded_image). */
function delete_image(?string $name): void
{
    if ($name && preg_match('/^[a-f0-9]{16}\.(jpg|png|webp|gif)$/', $name)) {
        $path = UPLOAD_DIR . $name;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

/** URL e fotos. $prefix = '' nga faqet publike, '../' nga paneli i adminit. */
function image_url(?string $name, string $prefix = ''): string
{
    return $name ? $prefix . 'uploads/' . rawurlencode($name) : '';
}

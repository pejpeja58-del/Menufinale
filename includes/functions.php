<?php
/**
 * Funksione ndihmëse të përbashkëta (ngarkohet nga të gjitha faqet).
 * Përmban: sesionin (skedar ose MySQL), mbrojtjen CSRF, mesazhet flash, validimin dhe ngarkimin e fotove.
 * Kërkon PHP 7.4 ose më të ri.
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/db.php';

ini_set('display_errors', DEBUG ? '1' : '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// --- Sesioni ---------------------------------------------------------------

/**
 * Sesione në MySQL (kur STORAGE_DRIVER = 'db'). Në Wasmer disku është i përkohshëm
 * dhe aplikacioni mund të ketë disa instanca, prandaj sesionet nuk mund të jenë skedarë.
 * Tabela "sessions" krijohet vetë herën e parë.
 */
class DbSessionHandler implements SessionHandlerInterface
{
    #[\ReturnTypeWillChange]
    public function open($path, $name)
    {
        db()->exec(
            'CREATE TABLE IF NOT EXISTS sessions (
               id         VARCHAR(128) NOT NULL,
               data       MEDIUMBLOB   NOT NULL,
               updated_at INT UNSIGNED NOT NULL,
               PRIMARY KEY (id),
               KEY idx_sessions_updated (updated_at)
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
        return true;
    }

    #[\ReturnTypeWillChange]
    public function close()
    {
        return true;
    }

    #[\ReturnTypeWillChange]
    public function read($id)
    {
        $stmt = db()->prepare('SELECT data FROM sessions WHERE id = :id AND updated_at > :min');
        $stmt->execute([':id' => $id, ':min' => time() - (int)ini_get('session.gc_maxlifetime')]);
        $data = $stmt->fetchColumn();
        return $data === false ? '' : (string)$data;
    }

    #[\ReturnTypeWillChange]
    public function write($id, $data)
    {
        $stmt = db()->prepare(
            'INSERT INTO sessions (id, data, updated_at) VALUES (:id, :d, :t)
             ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)'
        );
        $stmt->execute([':id' => $id, ':d' => $data, ':t' => time()]);
        return true;
    }

    #[\ReturnTypeWillChange]
    public function destroy($id)
    {
        db()->prepare('DELETE FROM sessions WHERE id = :id')->execute([':id' => $id]);
        return true;
    }

    #[\ReturnTypeWillChange]
    public function gc($max_lifetime)
    {
        $stmt = db()->prepare('DELETE FROM sessions WHERE updated_at < :min');
        $stmt->execute([':min' => time() - (int)$max_lifetime]);
        return $stmt->rowCount();
    }
}

/**
 * Hap sesionin vetëm kur nevojitet (faqja publike nuk e hap fare).
 * Thirret automatikisht nga flash(), csrf_*() dhe funksionet e hyrjes.
 */
function ensure_session(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
          || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');   // pas proxy-t të hostingut

    if (STORAGE_DRIVER === 'db') {
        session_set_save_handler(new DbSessionHandler(), true);
    }

    session_name('menu_sid');                 // emër i veçantë, që të mos përplaset me projekte të tjera në localhost
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Nëse tabelat nuk ekzistojnë ende, dërgo vizitorin te faqja e instalimit.
set_exception_handler(function (Throwable $e) {
    $missingTable = $e instanceof PDOException && $e->getCode() === '42S02';

    if ($missingTable) {
        redirect_to_install();
    }

    error_log((string)$e);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
    }
    echo DEBUG ? "Gabim: " . $e->getMessage() . "\n" . $e->getTraceAsString()
               : 'Ndodhi një gabim. Provo përsëri pak më vonë.';
});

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
    ensure_session();
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    ensure_session();
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// --- CSRF (mbrojtje nga formularë të rremë) ------------------------------

function csrf_token(): string
{
    ensure_session();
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
    ensure_session();
    $expected = $_SESSION['csrf'] ?? '';
    $sent     = $_POST['csrf'] ?? '';

    if ($expected === '' || !is_string($sent) || !hash_equals($expected, $sent)) {
        http_response_code(419);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Kërkesa nuk është e vlefshme (CSRF). Kthehu mbrapa, rifresko faqen dhe provo përsëri.');
    }
}

// --- Fotot ---------------------------------------------------------------
// STORAGE_DRIVER = 'local' -> skedarë në uploads/ ;  'db' -> tabela "images" në MySQL.

const IMAGE_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
];

const IMAGE_NAME_REGEX = '/^[a-f0-9]{16}\.(jpg|png|webp|gif)$/';

/** Kontrollon nënshkrimin (bajtet e para) të skedarit: getimagesize() vetë është shumë tolerant. */
function image_signature_ok(string $path, string $mime): bool
{
    $head = (string)@file_get_contents($path, false, null, 0, 12);
    switch ($mime) {
        case 'image/jpeg': return strncmp($head, "\xFF\xD8\xFF", 3) === 0;
        case 'image/png':  return strncmp($head, "\x89PNG\r\n\x1A\n", 8) === 0;
        case 'image/gif':  return strncmp($head, 'GIF87a', 6) === 0 || strncmp($head, 'GIF89a', 6) === 0;
        case 'image/webp': return strncmp($head, 'RIFF', 4) === 0 && substr($head, 8, 4) === 'WEBP';
    }
    return false;
}

/**
 * Ruan foton e ngarkuar dhe kthen emrin e ri të skedarit.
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

    // Kontrollo përmbajtjen e vërtetë të skedarit (jo vetëm prapashtesën).
    // getimagesize() lexon vetë titullin e fotos, pa nevojën e zgjerimit "fileinfo".
    $info = @getimagesize($file['tmp_name']);
    $mime = is_array($info) ? ($info['mime'] ?? '') : '';
    if (!isset(IMAGE_TYPES[$mime]) || !image_signature_ok($file['tmp_name'], $mime)) {
        throw new RuntimeException('Lejohen vetëm foto JPG, PNG, WEBP ose GIF.');
    }

    // Emri i ri i rastësishëm - nuk përdorim kurrë emrin që dërgon përdoruesi
    $name = bin2hex(random_bytes(8)) . '.' . IMAGE_TYPES[$mime];

    if (STORAGE_DRIVER === 'db') {
        $data = file_get_contents($file['tmp_name']);
        if ($data === false) {
            throw new RuntimeException('Fotoja nuk u lexua dot.');
        }
        try {
            $stmt = db()->prepare('INSERT INTO images (name, mime, data) VALUES (:n, :m, :d)');
            $stmt->bindValue(':n', $name);
            $stmt->bindValue(':m', $mime);
            $stmt->bindValue(':d', $data, PDO::PARAM_LOB);
            $stmt->execute();
        } catch (PDOException $ex) {
            error_log((string)$ex);
            throw new RuntimeException('Fotoja nuk u ruajt në bazën e të dhënave.');
        }
        return $name;
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
        throw new RuntimeException('Dosja uploads/ nuk ekziston dhe nuk u krijua dot.');
    }
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        throw new RuntimeException('Fotoja nuk u ruajt. Kontrollo lejet e shkrimit të dosjes uploads/.');
    }

    return $name;
}

/** Fshin foton (vetëm emra që krijon save_uploaded_image). */
function delete_image(?string $name): void
{
    if (!$name || !preg_match(IMAGE_NAME_REGEX, $name)) {
        return;
    }
    if (STORAGE_DRIVER === 'db') {
        db()->prepare('DELETE FROM images WHERE name = :n')->execute([':n' => $name]);
        return;
    }
    $path = UPLOAD_DIR . $name;
    if (is_file($path)) {
        @unlink($path);
    }
}

/** URL e fotos. $prefix = '' nga faqet publike, '../' nga paneli i adminit. */
function image_url(?string $name, string $prefix = ''): string
{
    if (!$name) {
        return '';
    }
    return STORAGE_DRIVER === 'db'
        ? $prefix . 'image.php?f=' . rawurlencode($name)
        : $prefix . 'uploads/' . rawurlencode($name);
}

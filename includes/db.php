<?php
/**
 * Lidhja me MySQL përmes PDO.
 * Përdorim:  $pdo = db();
 *
 * Të gjitha pyetjet me të dhëna nga përdoruesi përdorin "prepared statements"
 * (:parametra), kështu që aplikacioni është i mbrojtur nga SQL injection.
 */

require_once __DIR__ . '/../config.php';

/** Opsionet e PDO (përbashkët për lidhjen normale dhe për instalimin). */
function db_options(): array
{
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    if (DB_SSL) {
        // Wasmer përdor certifikatë private, prandaj lidhja është e koduar (TLS),
        // por certifikata nuk verifikohet kundër autoritetit të jashtëm.
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        $options[PDO::MYSQL_ATTR_SSL_CIPHER]             = 'DEFAULT';   // e aktivizon TLS-në
    }

    return $options;
}

function db_dsn(bool $withDatabase = true): string
{
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT;
    if ($withDatabase) {
        $dsn .= ';dbname=' . DB_NAME;
    }
    return $dsn . ';charset=' . DB_CHARSET;
}

/** Dërgon vizitorin te install.php (nga çdo thellësi dosjesh). Kthen vetëm nëse nuk mund të ridrejtojë. */
function redirect_to_install(): void
{
    if (defined('INSTALLING') || headers_sent()) {
        return;
    }
    $root  = realpath(__DIR__ . '/..');
    $self  = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '';
    $depth = $self !== '' ? substr_count(substr($self, strlen($root) + 1), DIRECTORY_SEPARATOR) : 0;
    header('Location: ' . str_repeat('../', $depth) . 'install.php');
    exit;
}

function db_fail(string $message, ?Throwable $e = null): void
{
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    if (DEBUG && $e) {
        $message .= "\n\n" . $e->getMessage()
                  . "\n\nKontrollo: 1) MySQL është ndezur,  2) config.php (ose variablat DB_*) kanë të dhënat e sakta,"
                  . "  3) ke hapur /install.php për të krijuar tabelat.";
    }
    exit($message);
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        if (!extension_loaded('pdo_mysql')) {
            db_fail('Ky server PHP nuk ka zgjerimin pdo_mysql, i nevojshëm për MySQL.');
        }
        try {
            $pdo = new PDO(db_dsn(), DB_USER, DB_PASS, db_options());
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1049) {      // baza nuk ekziston ende (p.sh. XAMPP i ri)
                redirect_to_install();
            }
            db_fail('Nuk u lidh dot me bazën e të dhënave.', $e);
        }
    }

    return $pdo;
}

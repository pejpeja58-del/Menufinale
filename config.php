<?php
/**
 * KONFIGURIMI
 *
 * Çdo vlerë mund të vendoset në dy mënyra:
 *   1) direkt këtu (p.sh. me XAMPP lëre si është: root pa fjalëkalim), ose
 *   2) si "environment variable" në hosting (Wasmer, etj.) - kjo ka përparësi.
 *
 * Në Wasmer Edge baza MySQL i jep vetë këto variabla: DB_HOST, DB_PORT,
 * DB_NAME, DB_USERNAME, DB_PASSWORD - pra nuk duhet ndryshuar asgjë këtu.
 */

/** Lexon një environment variable; nëse nuk ekziston kthen vlerën e dhënë. */
function env_value(string $key, $default = null)
{
    $v = getenv($key);
    if ($v === false && isset($_SERVER[$key]) && is_string($_SERVER[$key])) {
        $v = $_SERVER[$key];
    }
    return ($v === false || $v === '') ? $default : $v;
}

// A po punon aplikacioni në një hosting me bazë të menaxhuar (Wasmer jep DB_HOST)?
$managed = env_value('DB_HOST') !== null;

// --- Baza e të dhënave --------------------------------------------------
define('DB_HOST',    env_value('DB_HOST', 'localhost'));
define('DB_PORT',    (int)env_value('DB_PORT', 3306));
define('DB_NAME',    env_value('DB_NAME', 'menu_db'));
define('DB_USER',    env_value('DB_USERNAME', env_value('DB_USER', 'root')));
define('DB_PASS',    env_value('DB_PASSWORD', env_value('DB_PASS', '')));
define('DB_CHARSET', 'utf8mb4');
// Lidhje e koduar (TLS). Wasmer e kërkon; me XAMPP lëre të fikur.
define('DB_SSL', filter_var(env_value('DB_SSL', $managed ? '1' : '0'), FILTER_VALIDATE_BOOLEAN));

// --- Të dhënat e restorantit (shfaqen në faqen publike) -----------------
define('SITE_NAME',    env_value('SITE_NAME',    'Restorant Bella'));
define('SITE_TAGLINE', env_value('SITE_TAGLINE', 'Shije autentike, çdo ditë'));
define('SITE_ADDRESS', env_value('SITE_ADDRESS', 'Rruga Shembull 1, Prishtinë'));
define('SITE_PHONE',   env_value('SITE_PHONE',   '+383 44 123 456'));
define('SITE_HOURS',   env_value('SITE_HOURS',   'E hënë - E diel: 08:00 - 23:00'));
define('CURRENCY',     env_value('CURRENCY',     '€'));

// --- Ruajtja e fotove dhe e sesioneve -----------------------------------
// 'local' = foto në dosjen uploads/, sesione në skedarë (XAMPP, hosting klasik)
// 'db'    = foto dhe sesione në MySQL. E DETYRUESHME në Wasmer, ku disku
//           është i përkohshëm dhe humbet me çdo rifillim / deploy.
define('STORAGE_DRIVER', env_value('STORAGE_DRIVER', $managed ? 'db' : 'local') === 'db' ? 'db' : 'local');

define('UPLOAD_DIR',      __DIR__ . '/uploads/');
define('UPLOAD_MAX_SIZE', 2 * 1024 * 1024);   // 2 MB

// --- Zhvillim ---------------------------------------------------------------
// true  = shfaq gabimet (për zhvillim në localhost)
// false = fshihi gabimet (në internet). Në Wasmer fiket vetë.
define('DEBUG', filter_var(env_value('DEBUG', $managed ? '0' : '1'), FILTER_VALIDATE_BOOLEAN));

// Opsionale: nëse e vendos, faqja /install.php kërkon këtë kod (mbron instalimin e parë).
define('INSTALL_TOKEN', (string)env_value('INSTALL_TOKEN', ''));

unset($managed);
